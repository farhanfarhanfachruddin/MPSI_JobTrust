<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicLowonganController;
use App\Http\Requests\Pelamar\StoreLamaranRequest;
use App\Models\Cv;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Services\AutoScreeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LamaranController extends Controller
{
    public function __construct(
        private readonly AutoScreeningService $autoScreeningService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $pelamar = $request->user()->pencariKerja()->first();
        $activeStatus = trim((string) $request->query('status', ''));

        if ($pelamar === null) {
            if ($request->expectsJson()) {
                return response()->json(['data' => []]);
            }

            return view('pelamar.lamaran', [
                'pelamar' => null,
                'lamarans' => collect(),
                'activeStatus' => $activeStatus,
                'summary' => ['total' => 0, 'lolos_diterima' => 0, 'wawancara' => 0, 'ditolak' => 0],
                'criteriaBreakdowns' => [],
            ]);
        }

        $allLamarans = $pelamar->lamarans()
            ->with(['lowongan.perusahaan', 'lowongan.kriteria', 'cv'])
            ->latest('tanggal_lamar')
            ->get();

        $filteredLamarans = $activeStatus !== ''
            ? $allLamarans->where('status', $activeStatus)->values()
            : $allLamarans;

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $filteredLamarans,
            ]);
        }

        $criteriaBreakdowns = [];
        foreach ($filteredLamarans as $lamaran) {
            if ($lamaran->lowongan !== null) {
                $criteriaBreakdowns[$lamaran->id] = PublicLowonganController::estimateMatchDetail(
                    $lamaran->lowongan,
                    $pelamar,
                );
            }
        }

        return view('pelamar.lamaran', [
            'pelamar' => $pelamar,
            'lamarans' => $filteredLamarans,
            'activeStatus' => $activeStatus,
            'summary' => [
                'total' => $allLamarans->count(),
                'lolos_diterima' => $allLamarans->whereIn('status', ['Lolos Screening', 'Diterima'])->count(),
                'wawancara' => $allLamarans->where('status', 'Wawancara')->count(),
                'ditolak' => $allLamarans->whereIn('status', ['Ditolak Otomatis', 'Ditolak Manual'])->count(),
            ],
            'criteriaBreakdowns' => $criteriaBreakdowns,
        ]);
    }

    public function store(StoreLamaranRequest $request, Lowongan $lowongan): JsonResponse|RedirectResponse
    {
        $pelamar = $request->user()->pencariKerja()->first();
        if ($pelamar === null) {
            return $this->errorResponse($request, 'Profil pencari kerja belum lengkap.', 422);
        }

        if (
            $lowongan->status !== 'Terpublikasi'
            || $lowongan->batas_waktu === null
            || $lowongan->batas_waktu->copy()->startOfDay()->lt(now()->startOfDay())
        ) {
            return $this->errorResponse($request, 'Lowongan tidak tersedia atau telah melewati batas waktu.', 422);
        }

        $lowongan->loadMissing('kriteria');
        $pelamarEdu = (string) ($pelamar->pendidikan_terakhir ?? '');
        $minEdu = (string) ($lowongan->kriteria?->min_pendidikan ?? '');
        $minEduLevel = AutoScreeningService::EDUCATION_LEVELS[$minEdu] ?? 0;

        if (
            in_array($pelamarEdu, ['SD', 'SMP'], true)
            && $minEduLevel >= AutoScreeningService::EDUCATION_LEVELS['SMA/SMK']
        ) {
            return $this->errorResponse(
                $request,
                "Pendidikan terakhir Anda ({$pelamarEdu}) tidak memenuhi syarat minimal pendidikan ({$minEdu}) untuk mendaftar pada lowongan ini.",
                422,
            );
        }

        $existingLamaran = Lamaran::query()
            ->where('lowongan_id', $lowongan->id)
            ->where('pencari_kerja_id', $pelamar->id)
            ->first();

        if ($existingLamaran !== null && ! $lowongan->canBeReappliedBy($existingLamaran)) {
            return $this->errorResponse($request, 'Anda sudah pernah melamar pada lowongan ini.', 422);
        }

        $validated = $request->validated();

        if (! empty($validated['cv_id'])) {
            $cv = Cv::query()->findOrFail($validated['cv_id']);
            if ($cv->pencari_kerja_id !== $pelamar->id) {
                abort(403, 'Anda tidak diperbolehkan melampirkan CV milik pelamar lain.');
            }
        } else {
            $cv = $pelamar->cvAktif()->first();
            if ($cv === null) {
                return $this->errorResponse($request, 'Silakan unggah berkas CV aktif terlebih dahulu sebelum melamar.', 422);
            }
        }

        $lamaran = $this->autoScreeningService->screen(
            $lowongan,
            $pelamar,
            $cv,
            $validated['surat_pengantar'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lamaran berhasil dikirim dan diproses oleh Auto-Screening.',
                'data' => $lamaran->load(['lowongan', 'cv']),
            ], 201);
        }

        return redirect()
            ->route('pelamar.lamaran.index')
            ->with('success', "Lamaran diproses dengan status: {$lamaran->status}.")
            ->with('lamaran_id', $lamaran->id);
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors(['lamaran' => $message]);
    }
}
