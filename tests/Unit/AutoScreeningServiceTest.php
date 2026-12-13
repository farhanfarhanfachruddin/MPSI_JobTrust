<?php

namespace Tests\Unit;

use App\Models\Cv;
use App\Models\KriteriaLowongan;
use App\Models\LogSistem;
use App\Models\Lowongan;
use App\Models\Notifikasi;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AutoScreeningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutoScreeningServiceTest extends TestCase
{
    use RefreshDatabase;

    private AutoScreeningService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->service = app(AutoScreeningService::class);
    }

    public function test_qualified_candidate_passes_screening_with_accurate_score_and_under_2000ms(): void
    {
        [$lowongan, $perusahaanUser] = $this->createLowongan([
            'lokasi_kerja' => 'Jakarta Selatan (Hybrid)',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75.00,
        ]);

        [$pelamar, $cv] = $this->createPelamarWithCv([
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go', 'PostgreSQL', 'REST API', 'Docker'],
        ]);

        $lamaran = $this->service->screen($lowongan, $pelamar, $cv, 'Saya sangat antusias melamar posisi ini.');

        $this->assertSame('Lolos Screening', $lamaran->status);
        $this->assertNull($lamaran->alasan_penolakan);
        $this->assertSame(100.0, $lamaran->skor_kecocokan);

        $log = LogSistem::query()
            ->where('entitas', 'lamarans')
            ->where('entitas_id', $lamaran->id)
            ->firstOrFail();

        $this->assertSame('Auto-Screening Engine', $log->aktor_modul);
        $this->assertSame('Lolos Screening', $log->status_badge);
        $this->assertNotNull($log->durasi_ms);
        $this->assertLessThan(2000, $log->durasi_ms);

        // Notifikasi terkirim ke Pelamar dan Perusahaan
        $this->assertTrue(
            Notifikasi::query()->where('user_id', $pelamar->user_id)->where('tipe', 'screening')->exists(),
        );
        $this->assertTrue(
            Notifikasi::query()->where('user_id', $perusahaanUser->id)->where('tipe', 'lamaran')->exists(),
        );
    }

    public function test_multiple_hard_gate_failures_are_all_collected_in_rejection_reason(): void
    {
        [$lowongan] = $this->createLowongan([
            'lokasi_kerja' => 'Jakarta Selatan',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 3,
            'skill_wajib' => ['Go', 'PostgreSQL'],
            'batas_skor_minimal' => 70.00,
        ]);

        [$pelamar, $cv] = $this->createPelamarWithCv([
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'D3',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['Go', 'PostgreSQL'],
        ]);

        $lamaran = $this->service->screen($lowongan, $pelamar, $cv);

        $this->assertSame('Ditolak Otomatis', $lamaran->status);
        $this->assertNotNull($lamaran->alasan_penolakan);
        $this->assertStringContainsString('Pendidikan terakhir', $lamaran->alasan_penolakan);
        $this->assertStringContainsString('Pengalaman kerja', $lamaran->alasan_penolakan);
        // Skor tetap dihitung proporsional karena CV valid:
        // Skill 50 + Edu (4/5)*25=20 + Exp (1/3)*20=6.6667 + Dom 5 = 81.67
        $this->assertSame(81.67, $lamaran->skor_kecocokan);
    }

    public function test_candidate_passing_hard_gate_but_below_min_score_is_rejected_with_missing_skills(): void
    {
        [$lowongan] = $this->createLowongan([
            'lokasi_kerja' => 'Jakarta Selatan',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API', 'Kubernetes'],
            'batas_skor_minimal' => 75.00,
        ]);

        [$pelamar, $cv] = $this->createPelamarWithCv([
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go'], // 1/4 skill = 12.5 + edu 25 + exp 20 + dom 5 = 62.5
        ]);

        $lamaran = $this->service->screen($lowongan, $pelamar, $cv);

        $this->assertSame('Ditolak Otomatis', $lamaran->status);
        $this->assertSame(62.5, $lamaran->skor_kecocokan);
        $this->assertNotNull($lamaran->alasan_penolakan);
        $this->assertStringContainsString('di bawah batas minimal', $lamaran->alasan_penolakan);
        $this->assertStringContainsString('PostgreSQL', $lamaran->alasan_penolakan);
        $this->assertStringContainsString('REST API', $lamaran->alasan_penolakan);
        $this->assertStringContainsString('Kubernetes', $lamaran->alasan_penolakan);
    }

    public function test_remote_or_matching_domisili_adds_5_percent_and_skills_are_normalized(): void
    {
        // 1. Remote job + whitespace/case-variant/duplicate skills => 100.0
        [$remoteLowongan] = $this->createLowongan([
            'lokasi_kerja' => 'Full Remote Indonesia',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75.00,
        ]);

        [$pelamarRemote, $cvRemote] = $this->createPelamarWithCv([
            'domisili' => 'Surabaya',
            'pendidikan_terakhir' => 'S2',
            'pengalaman_tahun' => 4,
            'daftar_skill' => ['  go  ', 'POSTGRESQL', 'rest api', 'GO'],
        ]);

        $lamaranRemote = $this->service->screen($remoteLowongan, $pelamarRemote, $cvRemote);

        $this->assertSame('Lolos Screening', $lamaranRemote->status);
        $this->assertSame(100.0, $lamaranRemote->skor_kecocokan);

        // 2. Non-remote job with non-matching domisili => 95.0 (no 5% location bonus)
        [$onsiteLowongan] = $this->createLowongan([
            'lokasi_kerja' => 'Bandung (Onsite)',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL'],
            'batas_skor_minimal' => 75.00,
        ]);

        [$pelamarOnsite, $cvOnsite] = $this->createPelamarWithCv([
            'domisili' => 'Makassar',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 2,
            'daftar_skill' => ['go', 'postgresql'],
        ]);

        $lamaranOnsite = $this->service->screen($onsiteLowongan, $pelamarOnsite, $cvOnsite);

        $this->assertSame('Lolos Screening', $lamaranOnsite->status);
        $this->assertSame(95.0, $lamaranOnsite->skor_kecocokan);
    }

    public function test_missing_physical_cv_file_results_in_auto_rejection_with_zero_score(): void
    {
        [$lowongan] = $this->createLowongan([
            'lokasi_kerja' => 'Remote',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Go'],
            'batas_skor_minimal' => 70.00,
        ]);

        [$pelamar, $cv] = $this->createPelamarWithCv([
            'domisili' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go'],
        ], storePhysicalFile: false);

        $lamaran = $this->service->screen($lowongan, $pelamar, $cv);

        $this->assertSame('Ditolak Otomatis', $lamaran->status);
        $this->assertSame(0.0, $lamaran->skor_kecocokan);
        $this->assertNotNull($lamaran->alasan_penolakan);
        $this->assertStringContainsString('Berkas CV fisik tidak ditemukan', $lamaran->alasan_penolakan);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: Lowongan, 1: User}
     */
    private function createLowongan(array $overrides = []): array
    {
        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jakarta Selatan',
            'email_kontak' => $companyUser->email,
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'judul' => $overrides['judul'] ?? 'Backend Engineer (Go)',
            'deskripsi' => 'Membangun layanan backend berbasis Go dan PostgreSQL secara scalable dan terstruktur.',
            'lokasi_kerja' => $overrides['lokasi_kerja'] ?? 'Jakarta Selatan',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'status' => 'Terpublikasi',
        ]);

        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => $overrides['min_pendidikan'] ?? 'S1',
            'min_pengalaman_tahun' => $overrides['min_pengalaman_tahun'] ?? 2,
            'skill_wajib' => $overrides['skill_wajib'] ?? ['Go', 'PostgreSQL'],
            'batas_skor_minimal' => $overrides['batas_skor_minimal'] ?? 75.00,
        ]);

        return [$lowongan->fresh(['kriteria', 'perusahaan.user']), $companyUser];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: PencariKerja, 1: Cv}
     */
    private function createPelamarWithCv(array $overrides = [], bool $storePhysicalFile = true): array
    {
        $seekerUser = User::factory()->create([
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $pelamar = PencariKerja::query()->create([
            'user_id' => $seekerUser->id,
            'nama_lengkap' => $overrides['nama_lengkap'] ?? 'Budi Santoso',
            'no_telp' => '081234567890',
            'domisili' => $overrides['domisili'] ?? 'Jakarta Selatan',
            'pendidikan_terakhir' => $overrides['pendidikan_terakhir'] ?? 'S1',
            'pengalaman_tahun' => $overrides['pengalaman_tahun'] ?? 3,
            'daftar_skill' => $overrides['daftar_skill'] ?? ['Go', 'PostgreSQL'],
        ]);

        $filePath = 'cv/test_'.uniqid('', true).'.pdf';
        $content = "%PDF-1.4\nDummy CV content\n%%EOF";

        if ($storePhysicalFile) {
            Storage::disk('local')->put($filePath, $content);
        }

        $cv = Cv::query()->create([
            'pencari_kerja_id' => $pelamar->id,
            'nama_file' => 'CV_Pelamar.pdf',
            'file_path' => $filePath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen($content),
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);

        return [$pelamar->fresh('user'), $cv];
    }

    public function test_sd_and_smp_education_levels_are_supported_and_ordered_in_auto_screening(): void
    {
        [$lowonganSmp] = $this->createLowongan([
            'lokasi_kerja' => 'Kota Makassar',
            'min_pendidikan' => 'SMP',
            'min_pengalaman_tahun' => 0,
            'skill_wajib' => ['Kebersihan'],
            'batas_skor_minimal' => 70.00,
        ]);

        [$pelamarSmp, $cvSmp] = $this->createPelamarWithCv([
            'domisili' => 'Kota Makassar',
            'pendidikan_terakhir' => 'SMP',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Kebersihan'],
        ]);

        [$pelamarSd, $cvSd] = $this->createPelamarWithCv([
            'domisili' => 'Kota Makassar',
            'pendidikan_terakhir' => 'SD',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Kebersihan'],
        ]);

        $hasilSmp = $this->service->screen($lowonganSmp, $pelamarSmp, $cvSmp);
        $this->assertSame('Lolos Screening', $hasilSmp->status);
        $this->assertSame(100.0, $hasilSmp->skor_kecocokan);

        $hasilSd = $this->service->screen($lowonganSmp, $pelamarSd, $cvSd);
        $this->assertSame('Ditolak Otomatis', $hasilSd->status);
        $this->assertStringContainsString('Pendidikan terakhir (SD) tidak memenuhi syarat minimal (SMP)', (string) $hasilSd->alasan_penolakan);
    }
}
