<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Services\AutoScreeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicLowonganController extends Controller
{
    public function home(): View
    {
        $publishedQuery = Lowongan::query()
            ->where('status', 'Terpublikasi')
            ->whereDate('batas_waktu', '>=', now()->toDateString());

        $lowonganTerbaru = (clone $publishedQuery)
            ->with(['perusahaan', 'kriteria'])
            ->latest()
            ->take(6)
            ->get();

        $popularSkills = $lowonganTerbaru
            ->flatMap(fn (Lowongan $l) => (array) ($l->kriteria?->skill_wajib ?? []))
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn (string $s) => $s !== '')
            ->unique(fn (string $s) => mb_strtolower($s))
            ->take(8)
            ->values();

        if ($popularSkills->isEmpty()) {
            $popularSkills = collect(['Go', 'Laravel', 'PostgreSQL', 'REST API', 'React', 'Docker']);
        }

        return view('welcome', [
            'lowonganTerbaru' => $lowonganTerbaru,
            'popularSkills' => $popularSkills,
            'platformStats' => [
                'lowongan_aktif' => (clone $publishedQuery)->count(),
                'perusahaan_terverifikasi' => Perusahaan::query()->where('status_verifikasi', 'Terverifikasi')->count(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse|View
    {
        $query = Lowongan::query()
            ->with(['perusahaan', 'kriteria'])
            ->where('status', 'Terpublikasi')
            ->whereDate('batas_waktu', '>=', now()->toDateString());

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('lokasi_kerja', 'like', "%{$search}%")
                    ->orWhereHas('perusahaan', fn ($p) => $p->where('nama_perusahaan', 'like', "%{$search}%"));
            });
        }

        if ($lokasi = trim((string) $request->query('lokasi', ''))) {
            $lokasiKeywords = match ($lokasi) {
                'Kota Parepare' => ['Parepare'],
                'Kab. Pinrang' => ['Pinrang'],
                'Kab. Sidenreng Rappang' => ['Sidenreng Rappang', 'Sidrap'],
                'Kab. Barru' => ['Barru'],
                'Kab. Soppeng', 'Kabupaten Soppeng' => ['Soppeng'],
                'Kab. Enrekang', 'Kabupaten Enrekang' => ['Enrekang'],
                default => [$lokasi],
            };

            $query->where(function ($sub) use ($lokasiKeywords): void {
                foreach ($lokasiKeywords as $keyword) {
                    $sub->orWhere('lokasi_kerja', 'like', "%{$keyword}%");
                }
            });
        }

        if ($minPendidikan = trim((string) $request->query('min_pendidikan', ''))) {
            $eduLevels = AutoScreeningService::EDUCATION_LEVELS;
            $selectedLevel = $eduLevels[$minPendidikan] ?? null;

            if ($selectedLevel !== null) {
                $allowedEducations = array_keys(array_filter(
                    $eduLevels,
                    fn (int $level): bool => $level <= $selectedLevel,
                ));
                $query->whereHas('kriteria', fn ($k) => $k->whereIn('min_pendidikan', $allowedEducations));
            } else {
                $query->whereHas('kriteria', fn ($k) => $k->where('min_pendidikan', $minPendidikan));
            }
        }

        if ($sistemKerja = trim((string) $request->query('sistem_kerja', ''))) {
            if (in_array($sistemKerja, Lowongan::SISTEM_KERJA_OPTIONS, true)) {
                $query->where('sistem_kerja', $sistemKerja);
            }
        }

        if ($jenisKerja = trim((string) $request->query('jenis_kerja', ''))) {
            if (in_array($jenisKerja, Lowongan::JENIS_KERJA_OPTIONS, true)) {
                $query->where('jenis_kerja', $jenisKerja);
            }
        }

        $lowongans = $query->latest()->paginate(15);

        if ($request->expectsJson()) {
            return response()->json($lowongans);
        }

        $matchPreviews = [];
        $user = $request->user();
        if ($user !== null && $user->isPencariKerja()) {
            $pelamar = $user->pencariKerja()->first();
            if ($pelamar !== null) {
                foreach ($lowongans as $lowongan) {
                    $detail = self::estimateMatchDetail($lowongan, $pelamar);
                    if ($detail !== null) {
                        $matchPreviews[$lowongan->id] = $detail['score'];
                    }
                }
            }
        }

        return view('lowongan.index', [
            'lowongans' => $lowongans,
            'matchPreviews' => $matchPreviews,
        ]);
    }

    public function show(Request $request, Lowongan $lowongan): JsonResponse|View
    {
        if (! Gate::forUser($request->user())->allows('view', $lowongan)) {
            abort(404, 'Lowongan tidak ditemukan.');
        }

        $lowongan->load(['perusahaan', 'kriteria']);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $lowongan,
            ]);
        }

        $user = $request->user();
        $pelamar = null;
        $pelamarCvs = collect();
        $existingLamaran = null;
        $preview = null;

        if ($user !== null && $user->isPencariKerja()) {
            $pelamar = $user->pencariKerja()->first();
            if ($pelamar !== null) {
                $pelamarCvs = $pelamar->cvs()
                    ->orderByDesc('is_aktif')
                    ->latest('tgl_unggah')
                    ->get();

                $existingLamaran = Lamaran::query()
                    ->where('lowongan_id', $lowongan->id)
                    ->where('pencari_kerja_id', $pelamar->id)
                    ->first();

                $preview = self::estimateMatchDetail($lowongan, $pelamar);
            }
        }

        return view('lowongan.show', [
            'lowongan' => $lowongan,
            'pelamar' => $pelamar,
            'pelamarCvs' => $pelamarCvs,
            'existingLamaran' => $existingLamaran,
            'canReapply' => $lowongan->canBeReappliedBy($existingLamaran),
            'preview' => $preview,
        ]);
    }

    /**
     * Read-only UI match estimate mirroring AutoScreeningService weights (50/25/20/5).
     *
     * @return array{score: float, edu_ok: bool, exp_ok: bool, loc_ok: bool, matched_skills: int, total_skills: int}|null
     */
    public static function estimateMatchDetail(Lowongan $lowongan, PencariKerja $pelamar): ?array
    {
        $kriteria = $lowongan->kriteria;
        if ($kriteria === null) {
            return null;
        }

        $eduLevels = AutoScreeningService::EDUCATION_LEVELS;
        $pelamarEdu = $eduLevels[(string) $pelamar->pendidikan_terakhir] ?? 0;
        $minEdu = $eduLevels[(string) $kriteria->min_pendidikan] ?? 0;
        $eduOk = $minEdu === 0 || $pelamarEdu >= $minEdu;
        $skorEdu = $eduOk ? 25.0 : ($pelamarEdu / $minEdu) * 25.0;

        $pelamarExp = (int) ($pelamar->pengalaman_tahun ?? 0);
        $minExp = (int) ($kriteria->min_pengalaman_tahun ?? 0);
        $expOk = $minExp === 0 || $pelamarExp >= $minExp;
        $skorExp = $expOk ? 20.0 : ($pelamarExp / $minExp) * 20.0;

        $pelamarSkills = [];
        foreach ((array) ($pelamar->daftar_skill ?? []) as $skill) {
            $norm = mb_strtolower(trim((string) $skill));
            if ($norm !== '') {
                $pelamarSkills[$norm] = true;
            }
        }

        $requiredSkills = [];
        foreach ((array) ($kriteria->skill_wajib ?? []) as $skill) {
            $norm = mb_strtolower(trim((string) $skill));
            if ($norm !== '') {
                $requiredSkills[$norm] = true;
            }
        }

        $totalSkills = count($requiredSkills);
        $matchedSkills = 0;
        foreach (array_keys($requiredSkills) as $req) {
            if (isset($pelamarSkills[$req])) {
                $matchedSkills++;
            }
        }
        $skorSkill = $totalSkills === 0 ? 50.0 : ($matchedSkills / $totalSkills) * 50.0;

        $lokasiNorm = mb_strtolower(trim((string) $lowongan->lokasi_kerja));
        $domisiliNorm = mb_strtolower(trim((string) ($pelamar->domisili ?? '')));
        $isWfh = strtoupper(trim((string) ($lowongan->sistem_kerja ?? ''))) === 'WFH';
        $locOk = $isWfh || ($lokasiNorm !== '' && (
            str_contains($lokasiNorm, 'remote')
            || ($domisiliNorm !== '' && (str_contains($lokasiNorm, $domisiliNorm) || str_contains($domisiliNorm, $lokasiNorm)))
        ));
        $skorLoc = $locOk ? 5.0 : 0.0;

        return [
            'score' => round($skorSkill + $skorEdu + $skorExp + $skorLoc, 2),
            'edu_ok' => $eduOk,
            'exp_ok' => $expOk,
            'loc_ok' => $locOk,
            'matched_skills' => $matchedSkills,
            'total_skills' => $totalSkills,
        ];
    }
}
