<?php

namespace Tests\Feature;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\Lamaran;
use App\Models\LaporanPengaduan;
use App\Models\Lowongan;
use App\Models\Notifikasi;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\JobVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2CoreWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_job_auto_verification_publishes_clean_verified_company_and_routes_suspicious_or_unverified_to_admin(): void
    {
        $admin = $this->createAdmin();
        [$verifiedUser, $verifiedCompany] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$unverifiedUser] = $this->createPerusahaan('Menunggu', withLegalitas: false);

        // 1. Pembuatan lowongan baru melalui controller berstatus Menunggu & masuk Antrean Tinjau Admin
        $cleanResponse = $this->actingAs($verifiedUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Backend Engineer (Go)',
            'deskripsi' => 'Membangun layanan microservices berbasis Go dan PostgreSQL dengan standar keamanan tinggi.',
            'lokasi_kerja' => 'Jakarta Selatan (Hybrid)',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75,
        ]);

        $cleanResponse->assertCreated();
        $cleanId = $cleanResponse->json('data.id');
        $this->assertDatabaseHas('lowongans', [
            'id' => $cleanId,
            'status' => 'Menunggu',
        ]);
        $this->assertTrue(
            Notifikasi::query()->where('user_id', $admin->id)->where('tipe', 'verifikasi')->exists(),
        );

        // JobVerificationService tetap bekerja saat dipanggil langsung
        $cleanLowongan = Lowongan::query()->findOrFail($cleanId);
        app(JobVerificationService::class)->verifyAutomatically($cleanLowongan);
        $this->assertDatabaseHas('lowongans', [
            'id' => $cleanId,
            'status' => 'Terpublikasi',
        ]);
        $this->assertDatabaseHas('verifikasi_lowongans', [
            'lowongan_id' => $cleanId,
            'metode' => 'Otomatis',
            'hasil' => 'Terpublikasi',
        ]);

        // 2. Perusahaan belum terverifikasi => Menunggu di DB, dan JobVerificationService mengarahkan ke Ditinjau Admin
        $unverifiedResponse = $this->actingAs($unverifiedUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Staff Operasional',
            'deskripsi' => 'Mengelola administrasi operasional harian dan pelaporan rutin perusahaan secara teratur.',
            'lokasi_kerja' => 'Bandung',
            'batas_waktu' => now()->addDays(15)->toDateString(),
            'min_pendidikan' => 'D3',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Administrasi'],
            'batas_skor_minimal' => 70,
        ]);

        $unverifiedResponse->assertCreated();
        $unverifiedJobId = $unverifiedResponse->json('data.id');
        $this->assertDatabaseHas('lowongans', [
            'id' => $unverifiedJobId,
            'status' => 'Menunggu',
        ]);
        app(JobVerificationService::class)->verifyAutomatically(Lowongan::query()->findOrFail($unverifiedJobId));
        $this->assertDatabaseHas('lowongans', [
            'id' => $unverifiedJobId,
            'status' => 'Ditinjau Admin',
        ]);

        // 3. Perusahaan terverifikasi tetapi mengandung kata mencurigakan "biaya administrasi" => Ditinjau Admin saat verifikasi otomatis
        $suspiciousResponse = $this->actingAs($verifiedUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Admin Rekrutmen Cepat',
            'deskripsi' => 'Pelamar wajib membayar biaya administrasi di awal proses seleksi sebelum jadwal wawancara.',
            'lokasi_kerja' => 'Jakarta Pusat',
            'batas_waktu' => now()->addDays(15)->toDateString(),
            'min_pendidikan' => 'SMA/SMK',
            'min_pengalaman_tahun' => 0,
            'skill_wajib' => ['Komunikasi'],
            'batas_skor_minimal' => 60,
        ]);

        $suspiciousResponse->assertCreated();
        $suspiciousJobId = $suspiciousResponse->json('data.id');
        $this->assertDatabaseHas('lowongans', [
            'id' => $suspiciousJobId,
            'status' => 'Menunggu',
        ]);
        app(JobVerificationService::class)->verifyAutomatically(Lowongan::query()->findOrFail($suspiciousJobId));
        $this->assertDatabaseHas('lowongans', [
            'id' => $suspiciousJobId,
            'status' => 'Ditinjau Admin',
        ]);

        // 4. Admin meninjau manual: setujui lowongan unverified menjadi Terpublikasi, tolak lowongan mencurigakan
        $this->actingAs($admin)->patchJson("/admin/lowongan/{$unverifiedJobId}/tinjau", [
            'hasil' => 'Terpublikasi',
            'catatan' => 'Legalitas sudah dikonfirmasi manual.',
        ])->assertOk();

        $this->assertDatabaseHas('lowongans', [
            'id' => $unverifiedJobId,
            'status' => 'Terpublikasi',
        ]);
        $this->assertDatabaseHas('verifikasi_lowongans', [
            'lowongan_id' => $unverifiedJobId,
            'admin_id' => $admin->id,
            'metode' => 'Manual',
            'hasil' => 'Terpublikasi',
        ]);

        $this->actingAs($admin)->patchJson("/admin/lowongan/{$suspiciousJobId}/tinjau", [
            'hasil' => 'Ditolak',
            'catatan' => 'Melanggar aturan karena memungut biaya administrasi.',
        ])->assertOk();

        $this->assertDatabaseHas('lowongans', [
            'id' => $suspiciousJobId,
            'status' => 'Ditolak',
        ]);
    }

    public function test_draft_job_stays_draft_and_ownership_and_public_visibility_are_enforced(): void
    {
        $admin = $this->createAdmin();
        [$companyAUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$companyBUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);

        $draftResponse = $this->actingAs($companyAUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'DevOps Engineer Draft',
            'deskripsi' => 'Draft lowongan DevOps untuk pengelolaan infrastruktur container dan CI/CD pipeline.',
            'lokasi_kerja' => 'Remote',
            'batas_waktu' => now()->addDays(25)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Docker', 'Linux'],
            'batas_skor_minimal' => 75,
            'simpan_draft' => true,
        ]);

        $draftResponse->assertCreated();
        $draftId = $draftResponse->json('data.id');

        $this->assertDatabaseHas('lowongans', [
            'id' => $draftId,
            'status' => 'Draft',
        ]);
        $this->assertDatabaseMissing('verifikasi_lowongans', [
            'lowongan_id' => $draftId,
        ]);

        // Publik (guest), pelamar, dan perusahaan lain tidak dapat melihat Draft (404); pemilik & admin dapat melihat (200)
        $this->app['auth']->guard('web')->logout();
        $this->getJson("/lowongan/{$draftId}")->assertNotFound();
        $this->actingAs($companyBUser)->getJson("/lowongan/{$draftId}")->assertNotFound();
        $this->actingAs($companyAUser)->getJson("/lowongan/{$draftId}")->assertOk();
        $this->actingAs($admin)->getJson("/lowongan/{$draftId}")->assertOk();

        // Perusahaan B dilarang mengubah atau menutup lowongan milik Perusahaan A (403)
        $this->actingAs($companyBUser)->putJson("/perusahaan/lowongan/{$draftId}", [
            'judul' => 'Dibajak Perusahaan B',
            'deskripsi' => 'Mencoba mengubah lowongan perusahaan lain secara tidak sah.',
            'lokasi_kerja' => 'Remote',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Docker'],
            'simpan_draft' => true,
        ])->assertForbidden();

        $this->actingAs($companyBUser)->patchJson("/perusahaan/lowongan/{$draftId}/tutup")
            ->assertForbidden();

        // Pemilik submit dari Draft => status Menunggu dan membutuhkan verifikasi Admin untuk Terpublikasi
        $this->actingAs($companyAUser)->putJson("/perusahaan/lowongan/{$draftId}", [
            'judul' => 'DevOps Engineer Published',
            'deskripsi' => 'Mengelola infrastruktur container Docker, Kubernetes, dan otomasi deployment produksi.',
            'lokasi_kerja' => 'Jakarta Remote',
            'batas_waktu' => now()->addDays(25)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Docker', 'Linux'],
            'simpan_draft' => false,
        ])->assertOk();

        $this->assertDatabaseHas('lowongans', [
            'id' => $draftId,
            'status' => 'Menunggu',
        ]);

        // Admin memverifikasi agar lowongan menjadi Terpublikasi
        $this->actingAs($admin)->patchJson("/admin/lowongan/{$draftId}/tinjau", [
            'hasil' => 'Terpublikasi',
        ])->assertOk();

        $this->assertDatabaseHas('lowongans', [
            'id' => $draftId,
            'status' => 'Terpublikasi',
        ]);

        $this->getJson('/lowongan?q=DevOps&lokasi=Remote&min_pendidikan=S1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $draftId);

        // Pemilik dapat menutup lowongan
        $this->actingAs($companyAUser)->patchJson("/perusahaan/lowongan/{$draftId}/tutup")
            ->assertOk();
        $this->assertDatabaseHas('lowongans', [
            'id' => $draftId,
            'status' => 'Ditutup',
        ]);
    }

    public function test_cv_upload_validation_auto_screening_application_and_double_apply_prevention(): void
    {
        [$companyUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);

        $jobResponse = $this->actingAs($companyUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Backend Engineer (Go)',
            'deskripsi' => 'Membangun layanan API backend dengan Go dan PostgreSQL yang aman dan teruji.',
            'lokasi_kerja' => 'Jakarta Selatan',
            'batas_waktu' => now()->addDays(30)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75,
        ]);
        $lowonganId = $jobResponse->json('data.id');
        Lowongan::query()->whereKey($lowonganId)->update(['status' => 'Terpublikasi']);

        [$qualifiedUser] = $this->createPelamar([
            'nama_lengkap' => 'Budi Santoso',
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go', 'PostgreSQL', 'REST API', 'Docker'],
        ]);

        // Validasi NFR-04: tolak .exe, izinkan file <= 20 MB, dan tolak file > 20 MB
        $exeFile = UploadedFile::fake()->create('malware.exe', 50, 'application/x-msdownload');
        $this->actingAs($qualifiedUser)->postJson('/pelamar/cv', ['file' => $exeFile])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $oversizedPdf = UploadedFile::fake()->create('big.pdf', 21000, 'application/pdf');
        $this->actingAs($qualifiedUser)->postJson('/pelamar/cv', ['file' => $oversizedPdf])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $tenMbPdf = UploadedFile::fake()->create('cv_10mb.pdf', 10240, 'application/pdf');
        $this->actingAs($qualifiedUser)->postJson('/pelamar/cv', ['file' => $tenMbPdf])
            ->assertCreated();

        // Unggah CV PDF valid lalu CV DOCX valid -> CV terbaru jadi aktif, CV lama nonaktif
        $pdfUpload = $this->actingAs($qualifiedUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_budi_v1.pdf', 120, 'application/pdf'),
        ]);
        $pdfUpload->assertCreated();
        $cv1Id = $pdfUpload->json('data.id');

        $docxUpload = $this->actingAs($qualifiedUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create(
                'cv_budi_v2.docx',
                150,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ),
        ]);
        $docxUpload->assertCreated();
        $cv2Id = $docxUpload->json('data.id');

        $this->assertDatabaseHas('cvs', ['id' => $cv1Id, 'is_aktif' => false]);
        $this->assertDatabaseHas('cvs', ['id' => $cv2Id, 'is_aktif' => true]);

        // Nama file yang disimpan di disk adalah UUID (bukan nama asli user)
        $storedCv2 = Cv::query()->findOrFail($cv2Id);
        $this->assertStringNotContainsString('cv_budi_v2', $storedCv2->file_path);
        Storage::disk('local')->assertExists($storedCv2->file_path);

        // Pelamar 1 melamar => langsung diproses AutoScreeningService => Lolos Screening
        $applyPass = $this->actingAs($qualifiedUser)->postJson("/pelamar/lowongan/{$lowonganId}/lamar", [
            'surat_pengantar' => 'Saya siap berkontribusi sebagai Backend Engineer.',
        ]);
        $applyPass->assertCreated()
            ->assertJsonPath('data.status', 'Lolos Screening')
            ->assertJsonPath('data.skor_kecocokan', 100);

        // Cegah double-apply pada lowongan yang sama
        $this->actingAs($qualifiedUser)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertStatus(422);
        $this->assertSame(1, Lamaran::query()->where('lowongan_id', $lowonganId)->count());

        // CV yang sudah terlampir di lamaran tidak boleh dihapus (422), CV yang belum dipakai boleh dihapus (200)
        $this->actingAs($qualifiedUser)->deleteJson("/pelamar/cv/{$cv2Id}")->assertStatus(422);
        $this->actingAs($qualifiedUser)->deleteJson("/pelamar/cv/{$cv1Id}")->assertOk();

        // Pelamar 2 tidak memenuhi syarat => Ditolak Otomatis
        [$unqualifiedUser] = $this->createPelamar([
            'nama_lengkap' => 'Rina Putri',
            'domisili' => 'Medan',
            'pendidikan_terakhir' => 'SMA/SMK',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Excel'],
        ]);

        $this->actingAs($unqualifiedUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_rina.pdf', 80, 'application/pdf'),
        ])->assertCreated();

        $applyReject = $this->actingAs($unqualifiedUser)->postJson("/pelamar/lowongan/{$lowonganId}/lamar");
        $applyReject->assertCreated()
            ->assertJsonPath('data.status', 'Ditolak Otomatis');
        $this->assertNotEmpty($applyReject->json('data.alasan_penolakan'));

        // Riwayat lamaran menampilkan skor, status, dan alasan penolakan
        $this->actingAs($unqualifiedUser)->getJson('/pelamar/lamaran')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'Ditolak Otomatis');
    }

    public function test_company_candidate_filtering_final_decisions_and_cross_company_anti_idor(): void
    {
        [$companyAUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$companyBUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);

        $jobResp = $this->actingAs($companyAUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Fullstack Developer',
            'deskripsi' => 'Mengembangkan aplikasi web Laravel dan Vue untuk platform layanan digital terintegrasi.',
            'lokasi_kerja' => 'Jakarta',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Laravel', 'MySQL'],
            'batas_skor_minimal' => 75,
        ]);
        $lowonganId = $jobResp->json('data.id');
        Lowongan::query()->whereKey($lowonganId)->update(['status' => 'Terpublikasi']);

        // Kandidat 1: skor 100 (Lolos Screening)
        [$pelamar1User] = $this->createPelamar([
            'nama_lengkap' => 'Kandidat Skor 100',
            'domisili' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 4,
            'daftar_skill' => ['Laravel', 'MySQL'],
        ]);
        $this->actingAs($pelamar1User)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv1.pdf', 50, 'application/pdf'),
        ])->assertCreated();
        $lamaran1Id = $this->actingAs($pelamar1User)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertCreated()->json('data.id');

        // Kandidat 2: skor 95 (Lolos Screening, domisili beda)
        [$pelamar2User] = $this->createPelamar([
            'nama_lengkap' => 'Kandidat Skor 95',
            'domisili' => 'Surabaya',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Laravel', 'MySQL'],
        ]);
        $this->actingAs($pelamar2User)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv2.pdf', 50, 'application/pdf'),
        ])->assertCreated();
        $lamaran2Id = $this->actingAs($pelamar2User)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertCreated()->json('data.id');

        // Kandidat 3: Ditolak Otomatis (tidak boleh muncul di daftar kandidat perusahaan)
        [$pelamar3User] = $this->createPelamar([
            'nama_lengkap' => 'Kandidat Ditolak Otomatis',
            'domisili' => 'Jakarta',
            'pendidikan_terakhir' => 'SMA/SMK',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Word'],
        ]);
        $this->actingAs($pelamar3User)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv3.pdf', 50, 'application/pdf'),
        ])->assertCreated();
        $lamaran3Id = $this->actingAs($pelamar3User)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertCreated()->json('data.id');

        // Perusahaan A hanya melihat 2 kandidat lolos screening, terurut skor DESC (100 -> 95)
        $listResponse = $this->actingAs($companyAUser)->getJson('/perusahaan/kandidat');
        $listResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $lamaran1Id)
            ->assertJsonPath('data.1.id', $lamaran2Id);

        // Perusahaan A tetapkan Wawancara lalu Diterima pada lamaran 1
        $this->actingAs($companyAUser)->patchJson("/perusahaan/lamaran/{$lamaran1Id}/keputusan", [
            'status' => 'Wawancara',
            'catatan_perusahaan' => 'Jadwal wawancara Senin pukul 10.00 WIB.',
        ])->assertOk();
        $this->assertDatabaseHas('lamarans', ['id' => $lamaran1Id, 'status' => 'Wawancara']);

        $this->actingAs($companyAUser)->patchJson("/perusahaan/lamaran/{$lamaran1Id}/keputusan", [
            'status' => 'Diterima',
        ])->assertOk();
        $this->assertDatabaseHas('lamarans', ['id' => $lamaran1Id, 'status' => 'Diterima']);

        // Ditolak Manual wajib menyertakan alasan_penolakan
        $this->actingAs($companyAUser)->patchJson("/perusahaan/lamaran/{$lamaran2Id}/keputusan", [
            'status' => 'Ditolak Manual',
        ])->assertStatus(422)->assertJsonValidationErrors('alasan_penolakan');

        $this->actingAs($companyAUser)->patchJson("/perusahaan/lamaran/{$lamaran2Id}/keputusan", [
            'status' => 'Ditolak Manual',
            'alasan_penolakan' => 'Ekspektasi jadwal kerja belum sesuai kebutuhan tim.',
        ])->assertOk();
        $this->assertDatabaseHas('lamarans', [
            'id' => $lamaran2Id,
            'status' => 'Ditolak Manual',
            'alasan_penolakan' => 'Ekspektasi jadwal kerja belum sesuai kebutuhan tim.',
        ]);

        // Perusahaan A tidak boleh memproses lamaran Ditolak Otomatis (403)
        $this->actingAs($companyAUser)->patchJson("/perusahaan/lamaran/{$lamaran3Id}/keputusan", [
            'status' => 'Wawancara',
        ])->assertForbidden();

        // Perusahaan B dilarang mengubah lamaran milik Perusahaan A (403)
        $this->actingAs($companyBUser)->patchJson("/perusahaan/lamaran/{$lamaran1Id}/keputusan", [
            'status' => 'Wawancara',
        ])->assertForbidden();
    }

    public function test_strict_anti_idor_access_control_on_private_cv_and_legalitas_files(): void
    {
        $admin = $this->createAdmin();
        [$companyTargetUser, $companyTarget] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$companyOtherUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);

        $dokumenTarget = $companyTarget->dokumenPerusahaans()->firstOrFail();

        $jobResp = $this->actingAs($companyTargetUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Data Engineer',
            'deskripsi' => 'Membangun data pipeline dan data warehouse menggunakan Python dan SQL secara andal.',
            'lokasi_kerja' => 'Jakarta',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Python', 'SQL'],
            'batas_skor_minimal' => 75,
        ]);
        $lowonganId = $jobResp->json('data.id');
        Lowongan::query()->whereKey($lowonganId)->update(['status' => 'Terpublikasi']);

        // Pelamar A: Lolos Screening
        [$pelamarLolosUser] = $this->createPelamar([
            'domisili' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Python', 'SQL'],
        ]);
        $cvLolosId = $this->actingAs($pelamarLolosUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_lolos.pdf', 50, 'application/pdf'),
        ])->assertCreated()->json('data.id');
        $this->actingAs($pelamarLolosUser)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertCreated()
            ->assertJsonPath('data.status', 'Lolos Screening');

        // Pelamar B: Ditolak Otomatis
        [$pelamarDitolakUser] = $this->createPelamar([
            'domisili' => 'Solo',
            'pendidikan_terakhir' => 'SMA/SMK',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Mengetik'],
        ]);
        $cvDitolakId = $this->actingAs($pelamarDitolakUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_ditolak.pdf', 50, 'application/pdf'),
        ])->assertCreated()->json('data.id');
        $this->actingAs($pelamarDitolakUser)->postJson("/pelamar/lowongan/{$lowonganId}/lamar")
            ->assertCreated()
            ->assertJsonPath('data.status', 'Ditolak Otomatis');

        // Pelamar C: Pelamar lain yang tidak terkait
        [$pelamarLainUser] = $this->createPelamar();

        // === Verifikasi 6 skenario Anti-IDOR CV (NFR-02) ===
        // 1. Pemilik CV -> 200
        $this->actingAs($pelamarLolosUser)->get("/berkas/cv/{$cvLolosId}")->assertOk();
        // 2. Perusahaan tujuan untuk kandidat Lolos Screening -> 200
        $this->actingAs($companyTargetUser)->get("/berkas/cv/{$cvLolosId}")->assertOk();
        // 3. Admin -> 200 (baik yang lolos maupun ditolak)
        $this->actingAs($admin)->get("/berkas/cv/{$cvLolosId}")->assertOk();
        $this->actingAs($admin)->get("/berkas/cv/{$cvDitolakId}")->assertOk();
        // 4. Perusahaan tujuan untuk kandidat Ditolak Otomatis -> 403
        $this->actingAs($companyTargetUser)->get("/berkas/cv/{$cvDitolakId}")->assertForbidden();
        // 5. Pelamar lain -> 403
        $this->actingAs($pelamarLainUser)->get("/berkas/cv/{$cvLolosId}")->assertForbidden();
        // 6. Perusahaan lain -> 403
        $this->actingAs($companyOtherUser)->get("/berkas/cv/{$cvLolosId}")->assertForbidden();

        // === Verifikasi Anti-IDOR Dokumen Legalitas ===
        $this->actingAs($companyTargetUser)->get("/berkas/legalitas/{$dokumenTarget->id}")->assertOk();
        $this->actingAs($admin)->get("/berkas/legalitas/{$dokumenTarget->id}")->assertOk();
        $this->actingAs($companyOtherUser)->get("/berkas/legalitas/{$dokumenTarget->id}")->assertForbidden();
        $this->actingAs($pelamarLolosUser)->get("/berkas/legalitas/{$dokumenTarget->id}")->assertForbidden();
    }

    public function test_complaint_reporting_admin_enforcement_account_toggle_and_audit_log_filtering(): void
    {
        $admin = $this->createAdmin();
        [$companyUser, $company] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$pelamarUser] = $this->createPelamar();

        $jobResp = $this->actingAs($companyUser)->postJson('/perusahaan/lowongan', [
            'judul' => 'Sales Executive',
            'deskripsi' => 'Menawarkan produk layanan bisnis kepada klien korporat dan membangun relasi pelanggan.',
            'lokasi_kerja' => 'Jakarta',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'D3',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Komunikasi'],
            'batas_skor_minimal' => 70,
        ]);
        $lowonganId = $jobResp->json('data.id');

        // Pelamar melaporkan lowongan mencurigakan
        $reportResp = $this->actingAs($pelamarUser)->postJson("/pelamar/lowongan/{$lowonganId}/lapor", [
            'alasan' => 'Perusahaan meminta uang jaminan saat dihubungi untuk wawancara.',
        ]);
        $reportResp->assertCreated();
        $laporanId = $reportResp->json('data.id');

        $this->assertDatabaseHas('laporan_pengaduans', [
            'id' => $laporanId,
            'lowongan_id' => $lowonganId,
            'status' => 'Menunggu',
        ]);
        $this->assertTrue(
            Notifikasi::query()->where('user_id', $admin->id)->where('tipe', 'pengaduan')->exists(),
        );

        // Admin menindak dengan aksi "nonaktifkan"
        $this->actingAs($admin)->patchJson("/admin/pengaduan/{$laporanId}", [
            'aksi' => 'nonaktifkan',
            'catatan_admin' => 'Terbukti melakukan pungutan liar kepada pelamar.',
        ])->assertOk();

        $this->assertDatabaseHas('laporan_pengaduans', [
            'id' => $laporanId,
            'status' => 'Selesai',
            'ditangani_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $companyUser->id,
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('lowongans', [
            'id' => $lowonganId,
            'status' => 'Ditutup',
        ]);
        $this->assertDatabaseHas('log_sistems', [
            'aksi' => 'nonaktifkan_pelanggar',
            'entitas' => 'laporan_pengaduans',
            'entitas_id' => $laporanId,
            'status_badge' => 'Dinonaktifkan',
        ]);

        // Admin tidak dapat menonaktifkan dirinya sendiri
        $this->actingAs($admin)->patchJson("/admin/akun/{$admin->id}/toggle-aktif")
            ->assertStatus(422);

        // Admin dapat mengaktifkan kembali akun & memverifikasi perusahaan
        $this->actingAs($admin)->patchJson("/admin/akun/{$companyUser->id}/toggle-aktif")
            ->assertOk();
        $this->assertDatabaseHas('users', ['id' => $companyUser->id, 'aktif' => true]);

        $this->actingAs($admin)->patchJson("/admin/perusahaan/{$company->id}/verifikasi", [
            'status_verifikasi' => 'Ditolak',
            'catatan' => 'Dicabut sementara setelah investigasi.',
        ])->assertOk();
        $this->assertDatabaseHas('perusahaans', [
            'id' => $company->id,
            'status_verifikasi' => 'Ditolak',
        ]);

        // Filter GET /admin/log-sistem bekerja
        $this->actingAs($admin)->getJson('/admin/log-sistem?aksi=nonaktifkan_pelanggar&status_badge=Dinonaktifkan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.entitas_id', $laporanId);

        // Uji juga aksi "abaikan" pada laporan pengaduan lain
        $secondReport = LaporanPengaduan::query()->create([
            'lowongan_id' => $lowonganId,
            'pencari_kerja_id' => $pelamarUser->pencariKerja->id,
            'alasan' => 'Laporan kedua tanpa bukti pelanggaran yang jelas.',
            'status' => 'Menunggu',
            'tanggal' => now(),
        ]);

        $this->actingAs($admin)->patchJson("/admin/pengaduan/{$secondReport->id}", [
            'aksi' => 'abaikan',
            'catatan_admin' => 'Tidak ditemukan pelanggaran.',
        ])->assertOk();

        $this->assertDatabaseHas('laporan_pengaduans', [
            'id' => $secondReport->id,
            'status' => 'Diabaikan',
            'ditangani_oleh' => $admin->id,
        ]);
    }

    public function test_profile_updates_legalitas_upload_and_cv_management_anti_idor(): void
    {
        [$pelamarAUser] = $this->createPelamar();
        [$pelamarBUser] = $this->createPelamar();
        [$companyUser, $company] = $this->createPerusahaan('Menunggu', withLegalitas: false);

        // Pelamar A perbarui profil kualifikasi (uji input skill dipisah koma)
        $this->actingAs($pelamarAUser)->putJson('/pelamar/profil', [
            'nama_lengkap' => 'Budi Santoso Updated',
            'no_telp' => '081299998888',
            'domisili' => 'Jakarta Barat',
            'pendidikan_terakhir' => 'S2',
            'pengalaman_tahun' => 5,
            'daftar_skill' => 'Go, PostgreSQL, Docker',
        ])->assertOk();

        $this->assertDatabaseHas('pencari_kerjas', [
            'user_id' => $pelamarAUser->id,
            'nama_lengkap' => 'Budi Santoso Updated',
            'pendidikan_terakhir' => 'S2',
            'pengalaman_tahun' => 5,
        ]);

        // Pelamar A unggah 2 CV, lalu aktifkan kembali CV pertama
        $cv1Id = $this->actingAs($pelamarAUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_1.pdf', 60, 'application/pdf'),
        ])->assertCreated()->json('data.id');

        $cv2Id = $this->actingAs($pelamarAUser)->postJson('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('cv_2.pdf', 60, 'application/pdf'),
        ])->assertCreated()->json('data.id');

        $this->actingAs($pelamarAUser)->patchJson("/pelamar/cv/{$cv1Id}/aktif")->assertOk();
        $this->assertDatabaseHas('cvs', ['id' => $cv1Id, 'is_aktif' => true]);
        $this->assertDatabaseHas('cvs', ['id' => $cv2Id, 'is_aktif' => false]);

        // Pelamar B dilarang mengaktifkan atau menghapus CV milik Pelamar A (403)
        $this->actingAs($pelamarBUser)->patchJson("/pelamar/cv/{$cv1Id}/aktif")->assertForbidden();
        $this->actingAs($pelamarBUser)->deleteJson("/pelamar/cv/{$cv2Id}")->assertForbidden();

        // Perusahaan perbarui profil dan unggah legalitas
        $this->actingAs($companyUser)->putJson('/perusahaan/profil', [
            'nama_perusahaan' => 'PT Nusantara Digital',
            'bidang_industri' => 'Cloud & AI',
            'alamat' => 'Jl. Gatot Subroto, Jakarta',
            'email_kontak' => 'hr@nusantaradigital.id',
        ])->assertOk();

        $this->assertDatabaseHas('perusahaans', [
            'id' => $company->id,
            'nama_perusahaan' => 'PT Nusantara Digital',
            'bidang_industri' => 'Cloud & AI',
        ]);

        $legalitasResp = $this->actingAs($companyUser)->postJson('/perusahaan/legalitas', [
            'jenis_dokumen' => 'NIB',
            'file' => UploadedFile::fake()->create('nib_baru.pdf', 100, 'application/pdf'),
        ]);
        $legalitasResp->assertCreated();
        Storage::disk('local')->assertExists($legalitasResp->json('data.file_path'));
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin JobTrust',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);
    }

    /**
     * @return array{0: User, 1: Perusahaan}
     */
    private function createPerusahaan(string $statusVerifikasi = 'Terverifikasi', bool $withLegalitas = true): array
    {
        $user = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Perusahaan '.uniqid(),
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jl. Sudirman No. 1, Jakarta',
            'email_kontak' => $user->email,
            'status_verifikasi' => $statusVerifikasi,
        ]);

        if ($withLegalitas) {
            $path = 'legalitas/nib_'.uniqid('', true).'.pdf';
            $content = "%PDF-1.4\nLegalitas Dummy\n%%EOF";
            Storage::disk('local')->put($path, $content);

            DokumenPerusahaan::query()->create([
                'perusahaan_id' => $perusahaan->id,
                'jenis_dokumen' => 'NIB',
                'nama_file' => 'NIB_Perusahaan.pdf',
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => strlen($content),
            ]);
        }

        return [$user->fresh('perusahaan'), $perusahaan->fresh('dokumenPerusahaans')];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: PencariKerja}
     */
    private function createPelamar(array $overrides = []): array
    {
        $user = User::factory()->create([
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $pelamar = PencariKerja::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $overrides['nama_lengkap'] ?? 'Pelamar '.uniqid(),
            'no_telp' => '081234567890',
            'domisili' => $overrides['domisili'] ?? 'Jakarta Selatan',
            'pendidikan_terakhir' => $overrides['pendidikan_terakhir'] ?? 'S1',
            'pengalaman_tahun' => $overrides['pengalaman_tahun'] ?? 2,
            'daftar_skill' => $overrides['daftar_skill'] ?? ['PHP', 'Laravel'],
        ]);

        return [$user->fresh('pencariKerja'), $pelamar];
    }
}
