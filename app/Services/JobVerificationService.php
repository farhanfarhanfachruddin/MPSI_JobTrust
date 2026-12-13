<?php

namespace App\Services;

use App\Models\Lowongan;
use App\Models\User;
use App\Models\VerifikasiLowongan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JobVerificationService
{
    /**
     * @var list<string>
     */
    public const SUSPICIOUS_KEYWORDS = [
        'biaya administrasi',
        'transfer uang',
        'bayar pendaftaran',
        'whatsapp pribadi',
        'kirim ke wa',
    ];

    /**
     * @var list<string>
     */
    private const VALID_EDUCATIONS = ['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function verifyAutomatically(Lowongan $lowongan): VerifikasiLowongan
    {
        $lowongan->loadMissing(['perusahaan.user', 'perusahaan.dokumenPerusahaans', 'kriteria']);

        $reasons = [];

        // (a) Legalitas & status verifikasi perusahaan
        $perusahaan = $lowongan->perusahaan;
        if ($perusahaan === null || $perusahaan->status_verifikasi !== 'Terverifikasi') {
            $reasons[] = 'Status perusahaan belum Terverifikasi.';
        }

        if ($perusahaan === null || $perusahaan->dokumenPerusahaans->isEmpty()) {
            $reasons[] = 'Perusahaan belum mengunggah minimal 1 dokumen legalitas.';
        }

        // (b) Kelengkapan data utama lowongan
        if (trim((string) $lowongan->judul) === '') {
            $reasons[] = 'Judul lowongan belum diisi.';
        }

        if (mb_strlen(trim((string) $lowongan->deskripsi)) < 30) {
            $reasons[] = 'Deskripsi lowongan minimal 30 karakter.';
        }

        if (trim((string) $lowongan->lokasi_kerja) === '') {
            $reasons[] = 'Lokasi kerja belum diisi.';
        }

        if ($lowongan->batas_waktu === null || ! $lowongan->batas_waktu->copy()->startOfDay()->gt(now()->startOfDay())) {
            $reasons[] = 'Batas waktu lowongan harus lebih dari hari ini.';
        }

        // (c) Kelengkapan kriteria wajib lowongan
        $kriteria = $lowongan->kriteria;
        if ($kriteria === null) {
            $reasons[] = 'Kriteria persyaratan wajib lowongan belum dilengkapi.';
        } else {
            if (! in_array($kriteria->min_pendidikan, self::VALID_EDUCATIONS, true)) {
                $reasons[] = 'Minimal pendidikan pada kriteria lowongan tidak valid.';
            }

            $skills = array_values(array_filter(
                array_map(fn ($s) => trim((string) $s), (array) ($kriteria->skill_wajib ?? [])),
                fn (string $s): bool => $s !== '',
            ));

            if (count($skills) < 1) {
                $reasons[] = 'Daftar skill wajib minimal 1 keahlian.';
            }

            $minScore = $kriteria->batas_skor_minimal;
            if ($minScore === null || $minScore < 0 || $minScore > 100) {
                $reasons[] = 'Batas skor minimal harus berada di rentang 0 hingga 100.';
            }
        }

        // (d) Deteksi kata mencurigakan / indikasi penipuan
        $haystack = mb_strtolower(
            trim(($lowongan->judul ?? '').' '.($lowongan->deskripsi ?? '').' '.($lowongan->lokasi_kerja ?? '')),
        );

        $detectedKeywords = [];
        foreach (self::SUSPICIOUS_KEYWORDS as $keyword) {
            if (str_contains($haystack, $keyword)) {
                $detectedKeywords[] = $keyword;
            }
        }

        if (! empty($detectedKeywords)) {
            $reasons[] = 'Terdeteksi indikasi konten mencurigakan: '.implode(', ', $detectedKeywords).'.';
        }

        return DB::transaction(function () use ($lowongan, $perusahaan, $reasons): VerifikasiLowongan {
            $passed = empty($reasons);
            $hasil = $passed ? 'Terpublikasi' : 'Ditinjau Admin';
            $catatan = $passed
                ? 'Seluruh kelengkapan lowongan, kriteria wajib, legalitas perusahaan, dan pemeriksaan konten lolos verifikasi otomatis.'
                : implode(' ', $reasons);

            $lowongan->update(['status' => $hasil]);

            $verifikasi = $lowongan->verifikasiLowongans()->create([
                'admin_id' => null,
                'metode' => 'Otomatis',
                'hasil' => $hasil,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);

            $this->auditLogService->record(
                user: $perusahaan?->user,
                aktorModul: 'Verifikasi Otomatis',
                aksi: 'verifikasi_otomatis_lowongan',
                aktivitasHasil: $passed
                    ? "Lowongan '{$lowongan->judul}' lolos verifikasi otomatis dan dipublikasikan."
                    : "Lowongan '{$lowongan->judul}' dialihkan ke antrean tinjau Admin: {$catatan}",
                target: $lowongan->judul,
                entitas: 'lowongans',
                entitasId: $lowongan->id,
                statusBadge: $hasil,
                metadata: $passed ? null : ['alasan' => $reasons],
            );

            if ($perusahaan?->user !== null) {
                $this->auditLogService->notify(
                    user: $perusahaan->user,
                    judul: $passed ? 'Lowongan Terpublikasi' : 'Lowongan Menunggu Tinjauan Admin',
                    pesan: $passed
                        ? "Lowongan '{$lowongan->judul}' telah lolos verifikasi otomatis dan dipublikasikan."
                        : "Lowongan '{$lowongan->judul}' memerlukan tinjauan manual Admin. Catatan: {$catatan}",
                    tipe: 'verifikasi',
                    tautan: "/lowongan/{$lowongan->id}",
                );
            }

            if (! $passed) {
                $this->auditLogService->notifyActiveAdmins(
                    judul: 'Antrean Tinjau Lowongan Baru',
                    pesan: "Lowongan '{$lowongan->judul}' gagal verifikasi otomatis dan perlu ditinjau manual. Catatan: {$catatan}",
                    tipe: 'verifikasi',
                    tautan: '/admin/verifikasi-lowongan?tab=antrean',
                );
            }

            return $verifikasi;
        });
    }

    public function reviewManually(
        Lowongan $lowongan,
        User $admin,
        string $hasil,
        ?string $catatan = null,
    ): VerifikasiLowongan {
        if (! in_array($hasil, ['Terpublikasi', 'Ditolak'], true)) {
            throw new InvalidArgumentException("Hasil tinjauan manual harus 'Terpublikasi' atau 'Ditolak'.");
        }

        $lowongan->loadMissing('perusahaan.user');

        return DB::transaction(function () use ($lowongan, $admin, $hasil, $catatan): VerifikasiLowongan {
            $lowongan->update(['status' => $hasil]);

            $verifikasi = $lowongan->verifikasiLowongans()->create([
                'admin_id' => $admin->id,
                'metode' => 'Manual',
                'hasil' => $hasil,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'verifikasi_manual_lowongan',
                aktivitasHasil: "Admin menetapkan status lowongan '{$lowongan->judul}' menjadi {$hasil}."
                    .($catatan ? " Catatan: {$catatan}" : ''),
                target: $lowongan->judul,
                entitas: 'lowongans',
                entitasId: $lowongan->id,
                statusBadge: $hasil,
                metadata: ['catatan' => $catatan],
            );

            if ($lowongan->perusahaan?->user !== null) {
                $this->auditLogService->notify(
                    user: $lowongan->perusahaan->user,
                    judul: $hasil === 'Terpublikasi' ? 'Lowongan Disetujui Admin' : 'Lowongan Ditolak Admin',
                    pesan: $hasil === 'Terpublikasi'
                        ? "Lowongan '{$lowongan->judul}' telah disetujui Admin dan kini terpublikasi."
                        : "Lowongan '{$lowongan->judul}' ditolak Admin.".($catatan ? " Alasan: {$catatan}" : ''),
                    tipe: 'verifikasi',
                    tautan: "/lowongan/{$lowongan->id}",
                );
            }

            return $verifikasi;
        });
    }
}
