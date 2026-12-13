<?php

namespace App\Services;

use App\Models\Cv;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AutoScreeningService
{
    /**
     * @var array<string, int>
     */
    public const EDUCATION_LEVELS = [
        'SD' => 1,
        'SMP' => 2,
        'SMA/SMK' => 3,
        'D3' => 4,
        'S1' => 5,
        'S2' => 6,
        'S3' => 7,
    ];

    /**
     * @var array<string, string>
     */
    public const EDUCATION_LABELS = [
        'SD' => 'SD',
        'SMP' => 'SMP',
        'SMA/SMK' => 'SMA / SMK',
        'D3' => 'D3 / Diploma',
        'S1' => 'S1 / Sarjana',
        'S2' => 'S2 / Magister',
        'S3' => 'S3 / Doktor',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function screen(
        Lowongan $lowongan,
        PencariKerja $pelamar,
        Cv $cv,
        ?string $suratPengantar = null,
    ): Lamaran {
        $startedAt = hrtime(true);

        $lowongan->loadMissing(['kriteria', 'perusahaan.user']);
        $pelamar->loadMissing('user');

        $kriteria = $lowongan->kriteria;
        if ($kriteria === null) {
            throw new RuntimeException('Kriteria lowongan tidak ditemukan untuk proses auto-screening.');
        }

        // Tahap 1 — Hard-Gate Validation (kumpulkan seluruh alasan gagal)
        $hardGateReasons = [];

        $cvOwned = $cv->pencari_kerja_id === $pelamar->id;
        $cvExists = ! empty($cv->file_path) && Storage::disk('local')->exists($cv->file_path);
        $actualSize = $cvExists ? (int) Storage::disk('local')->size($cv->file_path) : 0;
        $cvSizeValid = $cv->ukuran_byte > 0
            && $cv->ukuran_byte <= PrivateFileService::MAX_CV_SIZE_BYTES
            && (! $cvExists || $actualSize <= PrivateFileService::MAX_CV_SIZE_BYTES);
        $cvMimeValid = array_key_exists((string) $cv->mime_type, PrivateFileService::ALLOWED_CV_MIMES);
        $cvValid = $cvOwned && $cvExists && $cvSizeValid && $cvMimeValid;

        if (! $cvOwned) {
            $hardGateReasons[] = 'Berkas CV tidak sesuai dengan pemilik akun pelamar.';
        }
        if (! $cvExists) {
            $hardGateReasons[] = 'Berkas CV fisik tidak ditemukan di penyimpanan sistem.';
        }
        if (! $cvSizeValid) {
            $hardGateReasons[] = 'Ukuran berkas CV tidak valid atau melebihi batas 20 MB.';
        }
        if (! $cvMimeValid) {
            $hardGateReasons[] = 'Format berkas CV tidak valid (wajib PDF atau DOCX).';
        }

        $pelamarSkillsNorm = $this->normalizeSkills((array) ($pelamar->daftar_skill ?? []));
        $missingProfile = [];
        if (empty($pelamar->pendidikan_terakhir)) {
            $missingProfile[] = 'pendidikan terakhir';
        }
        if (trim((string) ($pelamar->domisili ?? '')) === '') {
            $missingProfile[] = 'domisili';
        }
        if (empty($pelamarSkillsNorm)) {
            $missingProfile[] = 'daftar skill';
        }
        if (! empty($missingProfile)) {
            $hardGateReasons[] = 'Profil kualifikasi pelamar belum lengkap ('.implode(', ', $missingProfile).').';
        }

        $pelamarEduLevel = self::EDUCATION_LEVELS[(string) $pelamar->pendidikan_terakhir] ?? 0;
        $minEduLevel = self::EDUCATION_LEVELS[(string) $kriteria->min_pendidikan] ?? 0;

        if ($pelamarEduLevel < $minEduLevel) {
            $eduLabel = $pelamar->pendidikan_terakhir ?: 'Belum diisi';
            $hardGateReasons[] = "Pendidikan terakhir ({$eduLabel}) tidak memenuhi syarat minimal ({$kriteria->min_pendidikan}).";
        }

        $pelamarExp = (int) ($pelamar->pengalaman_tahun ?? 0);
        $minExp = (int) ($kriteria->min_pengalaman_tahun ?? 0);

        if ($pelamarExp < $minExp) {
            $hardGateReasons[] = "Pengalaman kerja ({$pelamarExp} tahun) kurang dari syarat minimal ({$minExp} tahun).";
        }

        // Tahap 2 — Perhitungan Skor Kecocokan (0.00 - 100.00)
        $requiredSkillMap = $this->normalizeRequiredSkillMap((array) ($kriteria->skill_wajib ?? []));
        $pelamarSkillSet = array_flip($pelamarSkillsNorm);

        $matchedSkills = [];
        $missingSkills = [];
        foreach ($requiredSkillMap as $normSkill => $label) {
            if (isset($pelamarSkillSet[$normSkill])) {
                $matchedSkills[] = $label;
            } else {
                $missingSkills[] = $label;
            }
        }

        if (! $cvValid) {
            $skorSkill = 0.0;
            $skorPendidikan = 0.0;
            $skorPengalaman = 0.0;
            $skorDomisili = 0.0;
            $skorKecocokan = 0.0;
        } else {
            $totalRequired = count($requiredSkillMap);
            $skorSkill = $totalRequired === 0
                ? 50.0
                : (count($matchedSkills) / $totalRequired) * 50.0;

            $skorPendidikan = ($minEduLevel === 0 || $pelamarEduLevel >= $minEduLevel)
                ? 25.0
                : ($pelamarEduLevel / $minEduLevel) * 25.0;

            $skorPengalaman = ($minExp === 0 || $pelamarExp >= $minExp)
                ? 20.0
                : ($pelamarExp / $minExp) * 20.0;

            $skorDomisili = $this->matchesLocation($pelamar->domisili, $lowongan->lokasi_kerja, $lowongan->sistem_kerja)
                ? 5.0
                : 0.0;

            $skorKecocokan = round($skorSkill + $skorPendidikan + $skorPengalaman + $skorDomisili, 2);
        }

        // Tahap 3 — Keputusan & Audit
        $batasSkor = (float) $kriteria->batas_skor_minimal;
        $passesThreshold = $skorKecocokan >= $batasSkor;

        if (empty($hardGateReasons) && $passesThreshold) {
            $status = 'Lolos Screening';
            $alasanPenolakan = null;
        } else {
            $status = 'Ditolak Otomatis';
            $reasons = $hardGateReasons;

            if (! $passesThreshold) {
                $scoreMsg = sprintf(
                    'Skor kecocokan (%.2f%%) di bawah batas minimal (%.2f%%).',
                    $skorKecocokan,
                    $batasSkor,
                );
                if (! empty($missingSkills)) {
                    $scoreMsg .= ' Skill wajib yang belum terpenuhi: '.implode(', ', $missingSkills).'.';
                }
                $reasons[] = $scoreMsg;
            }

            $alasanPenolakan = implode(' ', $reasons);
        }

        $durasiMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        return DB::transaction(function () use (
            $lowongan,
            $pelamar,
            $cv,
            $suratPengantar,
            $skorKecocokan,
            $status,
            $alasanPenolakan,
            $durasiMs,
            $batasSkor,
            $skorSkill,
            $skorPendidikan,
            $skorPengalaman,
            $skorDomisili,
            $matchedSkills,
            $missingSkills,
            $hardGateReasons,
        ): Lamaran {
            $lamaran = Lamaran::query()->updateOrCreate(
                [
                    'lowongan_id' => $lowongan->id,
                    'pencari_kerja_id' => $pelamar->id,
                ],
                [
                    'lowongan_revisi_ke' => (int) ($lowongan->revisi_ke ?? 1),
                    'cv_id' => $cv->id,
                    'surat_pengantar' => $suratPengantar,
                    'tanggal_lamar' => now(),
                    'skor_kecocokan' => $skorKecocokan,
                    'status' => $status,
                    'alasan_penolakan' => $alasanPenolakan,
                    'catatan_perusahaan' => null,
                ],
            );

            $this->auditLogService->record(
                user: $pelamar->user,
                aktorModul: 'Auto-Screening Engine',
                aksi: 'auto_screening',
                aktivitasHasil: sprintf(
                    'Evaluasi CV %s — Skor kecocokan %.2f%% (%d ms) — %s',
                    $pelamar->nama_lengkap,
                    $skorKecocokan,
                    $durasiMs,
                    $status,
                ),
                target: $lowongan->judul,
                entitas: 'lamarans',
                entitasId: $lamaran->id,
                statusBadge: $status,
                durasiMs: $durasiMs,
                metadata: [
                    'skor_kecocokan' => $skorKecocokan,
                    'batas_skor_minimal' => $batasSkor,
                    'rincian_skor' => [
                        'skill' => round($skorSkill, 2),
                        'pendidikan' => round($skorPendidikan, 2),
                        'pengalaman' => round($skorPengalaman, 2),
                        'domisili' => round($skorDomisili, 2),
                    ],
                    'matched_skills' => $matchedSkills,
                    'missing_skills' => $missingSkills,
                    'hard_gate_reasons' => $hardGateReasons,
                ],
            );

            if ($pelamar->user !== null) {
                $this->auditLogService->notify(
                    user: $pelamar->user,
                    judul: $status === 'Lolos Screening'
                        ? "Lolos Screening — {$lowongan->judul}"
                        : "Ditolak Otomatis — {$lowongan->judul}",
                    pesan: $status === 'Lolos Screening'
                        ? sprintf(
                            "Selamat! Lamaran Anda untuk posisi '%s' lolos Auto-Screening dengan skor %.2f%% dan telah diteruskan ke perusahaan.",
                            $lowongan->judul,
                            $skorKecocokan,
                        )
                        : sprintf(
                            "Lamaran Anda untuk posisi '%s' belum memenuhi kriteria (skor %.2f%%). Alasan: %s",
                            $lowongan->judul,
                            $skorKecocokan,
                            $alasanPenolakan,
                        ),
                    tipe: 'screening',
                    tautan: '/pelamar/lamaran',
                );
            }

            if ($status === 'Lolos Screening' && $lowongan->perusahaan?->user !== null) {
                $this->auditLogService->notify(
                    user: $lowongan->perusahaan->user,
                    judul: "Kandidat Baru Lolos Screening — {$lowongan->judul}",
                    pesan: sprintf(
                        "%s lolos Auto-Screening untuk posisi '%s' dengan skor kecocokan %.2f%%.",
                        $pelamar->nama_lengkap,
                        $lowongan->judul,
                        $skorKecocokan,
                    ),
                    tipe: 'lamaran',
                    tautan: '/perusahaan/kandidat',
                );
            }

            return $lamaran;
        });
    }

    /**
     * @param  array<int, mixed>  $skills
     * @return list<string>
     */
    private function normalizeSkills(array $skills): array
    {
        $normalized = [];
        foreach ($skills as $skill) {
            $clean = mb_strtolower(trim((string) $skill));
            if ($clean !== '' && ! in_array($clean, $normalized, true)) {
                $normalized[] = $clean;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $skills
     * @return array<string, string>
     */
    private function normalizeRequiredSkillMap(array $skills): array
    {
        $map = [];
        foreach ($skills as $skill) {
            $trimmed = trim((string) $skill);
            $norm = mb_strtolower($trimmed);
            if ($norm !== '' && ! array_key_exists($norm, $map)) {
                $map[$norm] = $trimmed;
            }
        }

        return $map;
    }

    private function matchesLocation(?string $domisili, ?string $lokasiKerja, ?string $sistemKerja = null): bool
    {
        if (strtoupper(trim((string) ($sistemKerja ?? ''))) === 'WFH') {
            return true;
        }

        $lokasiNorm = mb_strtolower(trim((string) ($lokasiKerja ?? '')));
        if ($lokasiNorm === '') {
            return false;
        }

        if (str_contains($lokasiNorm, 'remote')) {
            return true;
        }

        $domisiliNorm = mb_strtolower(trim((string) ($domisili ?? '')));
        if ($domisiliNorm === '') {
            return false;
        }

        return str_contains($lokasiNorm, $domisiliNorm) || str_contains($domisiliNorm, $lokasiNorm);
    }
}
