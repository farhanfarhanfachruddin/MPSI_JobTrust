<?php

namespace Tests\Feature;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\KriteriaLowongan;
use App\Models\Lamaran;
use App\Models\LaporanPengaduan;
use App\Models\LogSistem;
use App\Models\Lowongan;
use App\Models\Notifikasi;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use App\Models\VerifikasiLowongan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_testing_environment_uses_isolated_jobtrust_test_database(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('jobtrust_test', DB::connection()->getDatabaseName());
    }

    public function test_all_twelve_tables_exist_and_core_model_relations_and_unique_constraint_work(): void
    {
        $expectedTables = [
            'users',
            'perusahaans',
            'dokumen_perusahaans',
            'pencari_kerjas',
            'cvs',
            'lowongans',
            'kriteria_lowongans',
            'verifikasi_lowongans',
            'lamarans',
            'laporan_pengaduans',
            'notifikasis',
            'log_sistems',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jakarta Selatan',
            'email_kontak' => 'hr@teknologinusantara.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $dokumen = DokumenPerusahaan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'jenis_dokumen' => 'NIB',
            'nama_file' => 'nib.pdf',
            'file_path' => 'legalitas/nib.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
        ]);

        $seekerUser = User::factory()->create([
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $pencariKerja = PencariKerja::query()->create([
            'user_id' => $seekerUser->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_telp' => '081234567890',
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go', 'PostgreSQL', 'REST API'],
        ]);

        $cv = Cv::query()->create([
            'pencari_kerja_id' => $pencariKerja->id,
            'nama_file' => 'cv_budi.pdf',
            'file_path' => 'cv/cv_budi.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 2048,
            'ringkasan_teks' => 'Backend Engineer Go',
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'judul' => 'Backend Engineer (Go)',
            'deskripsi' => 'Membangun layanan API dengan Go.',
            'lokasi_kerja' => 'Jakarta Selatan',
            'batas_waktu' => now()->addDays(15)->toDateString(),
            'status' => 'Terpublikasi',
        ]);

        $kriteria = KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75.00,
        ]);

        $verifikasi = VerifikasiLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'admin_id' => $admin->id,
            'metode' => 'Manual',
            'hasil' => 'Terpublikasi',
            'catatan' => 'Valid',
            'waktu' => now(),
        ]);

        $lamaran = Lamaran::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pencariKerja->id,
            'cv_id' => $cv->id,
            'surat_pengantar' => 'Saya tertarik bergabung.',
            'tanggal_lamar' => now(),
            'skor_kecocokan' => 92.50,
            'status' => 'Lolos Screening',
        ]);

        $laporan = LaporanPengaduan::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pencariKerja->id,
            'alasan' => 'Contoh laporan pengujian.',
            'status' => 'Menunggu',
            'ditangani_oleh' => $admin->id,
            'tanggal' => now(),
        ]);

        $notifikasi = Notifikasi::query()->create([
            'user_id' => $seekerUser->id,
            'judul' => 'Lolos Screening',
            'pesan' => 'Lamaran Anda lolos auto-screening.',
            'tipe' => 'screening',
            'tautan' => '/pelamar/dashboard',
        ]);

        $log = LogSistem::query()->create([
            'user_id' => $admin->id,
            'aktor_modul' => 'Auto-Screening Engine',
            'aksi' => 'auto_screening',
            'aktivitas_hasil' => 'Skor 92.5%',
            'target' => $lowongan->judul,
            'entitas' => 'lamarans',
            'entitas_id' => $lamaran->id,
            'status_badge' => 'Lolos Screening',
            'durasi_ms' => 450,
            'metadata' => ['skor' => 92.5],
        ]);

        // Assert bidirectional Eloquent relationships & casts
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('admin.dashboard', $admin->dashboardRoute());
        $this->assertTrue($companyUser->isPerusahaan());
        $this->assertSame('perusahaan.dashboard', $companyUser->dashboardRoute());
        $this->assertTrue($seekerUser->isPencariKerja());
        $this->assertSame('pelamar.dashboard', $seekerUser->dashboardRoute());

        $this->assertSame($perusahaan->id, $companyUser->perusahaan->id);
        $this->assertSame($companyUser->id, $perusahaan->user->id);
        $this->assertSame($dokumen->id, $perusahaan->dokumenPerusahaans->first()->id);
        $this->assertSame($perusahaan->id, $dokumen->perusahaan->id);

        $this->assertSame($pencariKerja->id, $seekerUser->pencariKerja->id);
        $this->assertSame(['Go', 'PostgreSQL', 'REST API'], $pencariKerja->fresh()->daftar_skill);
        $this->assertSame($cv->id, $pencariKerja->cvs->first()->id);
        $this->assertSame($cv->id, $pencariKerja->cvAktif->id);
        $this->assertTrue($cv->fresh()->is_aktif);

        $this->assertSame($lowongan->id, $perusahaan->lowongans->first()->id);
        $this->assertSame($kriteria->id, $lowongan->kriteria->id);
        $this->assertSame(['Go', 'PostgreSQL', 'REST API'], $kriteria->fresh()->skill_wajib);
        $this->assertSame(75.0, $kriteria->fresh()->batas_skor_minimal);

        $this->assertSame($verifikasi->id, $lowongan->verifikasiLowongans->first()->id);
        $this->assertSame($admin->id, $verifikasi->admin->id);
        $this->assertSame($verifikasi->id, $admin->verifikasiLowongans->first()->id);

        $this->assertSame($lamaran->id, $lowongan->lamarans->first()->id);
        $this->assertSame($lamaran->id, $pencariKerja->lamarans->first()->id);
        $this->assertSame($cv->id, $lamaran->cv->id);
        $this->assertSame(92.5, $lamaran->fresh()->skor_kecocokan);

        $this->assertSame($laporan->id, $lowongan->laporanPengaduans->first()->id);
        $this->assertSame($admin->id, $laporan->penangan->id);
        $this->assertSame($notifikasi->id, $seekerUser->notifikasis->first()->id);
        $this->assertSame($log->id, $admin->logSistems->first()->id);
        $this->assertSame(['skor' => 92.5], $log->fresh()->metadata);
        $this->assertNull(LogSistem::UPDATED_AT);

        // Unique constraint on lamarans(lowongan_id, pencari_kerja_id)
        $this->expectException(QueryException::class);
        Lamaran::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pencariKerja->id,
            'cv_id' => $cv->id,
            'tanggal_lamar' => now(),
            'skor_kecocokan' => 80.00,
            'status' => 'Lolos Screening',
        ]);
    }

    public function test_pencari_kerja_and_perusahaan_can_register_and_admin_role_is_rejected(): void
    {
        // 1. Register Pencari Kerja
        $responseSeeker = $this->post('/daftar', [
            'role' => User::ROLE_PENCARI_KERJA,
            'nama_lengkap' => 'Siti Rahmawati',
            'email' => 'siti@email.com',
            'password' => 'password123',
            'domisili' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 2,
        ]);

        $responseSeeker->assertRedirect('/pelamar/dashboard');
        $this->assertAuthenticated();

        $seekerUser = User::query()->where('email', 'siti@email.com')->firstOrFail();
        $this->assertSame(User::ROLE_PENCARI_KERJA, $seekerUser->role);
        $this->assertTrue($seekerUser->aktif);
        $this->assertTrue(Hash::check('password123', $seekerUser->password));
        $this->assertDatabaseHas('pencari_kerjas', [
            'user_id' => $seekerUser->id,
            'nama_lengkap' => 'Siti Rahmawati',
            'domisili' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->post('/keluar');
        $this->assertGuest();

        // 2. Register Perusahaan
        $responseCompany = $this->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'nama_perusahaan' => 'PT Maju Bersama',
            'bidang_industri' => 'Fintech',
            'alamat' => 'Jl. Rasuna Said, Jakarta',
            'email' => 'hr@majubersama.id',
            'password' => 'password123',
        ]);

        $responseCompany->assertRedirect('/perusahaan/dashboard');
        $this->assertAuthenticated();

        $companyUser = User::query()->where('email', 'hr@majubersama.id')->firstOrFail();
        $this->assertSame(User::ROLE_PERUSAHAAN, $companyUser->role);
        $this->assertDatabaseHas('perusahaans', [
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Maju Bersama',
            'status_verifikasi' => 'Menunggu',
        ]);

        $this->post('/keluar');
        $this->assertGuest();

        // 3. Reject role=admin (web form -> 302 validation error)
        $responseAdminWeb = $this->from('/daftar')->post('/daftar', [
            'role' => User::ROLE_ADMIN,
            'nama_lengkap' => 'Fake Admin',
            'email' => 'fakeadmin@jobtrust.id',
            'password' => 'password123',
        ]);

        $responseAdminWeb->assertStatus(302);
        $responseAdminWeb->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fakeadmin@jobtrust.id']);

        // 4. Reject role=admin (JSON -> 422)
        $responseAdminJson = $this->postJson('/daftar', [
            'role' => User::ROLE_ADMIN,
            'nama_lengkap' => 'Fake Admin JSON',
            'email' => 'fakeadmin-json@jobtrust.id',
            'password' => 'password123',
        ]);

        $responseAdminJson->assertStatus(422);
        $responseAdminJson->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fakeadmin-json@jobtrust.id']);
    }

    public function test_login_redirects_each_role_to_its_own_dashboard(): void
    {
        $roles = [
            User::ROLE_ADMIN => '/admin/dashboard',
            User::ROLE_PERUSAHAAN => '/perusahaan/dashboard',
            User::ROLE_PENCARI_KERJA => '/pelamar/dashboard',
        ];

        foreach ($roles as $role => $expectedPath) {
            $user = User::factory()->create([
                'email' => "{$role}@test.jobtrust.id",
                'password' => Hash::make('password123'),
                'role' => $role,
                'aktif' => true,
            ]);

            $response = $this->post('/masuk', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

            $response->assertRedirect($expectedPath);
            $this->assertAuthenticatedAs($user);

            $this->get($expectedPath)->assertOk();

            $this->post('/keluar')->assertRedirect('/masuk');
            $this->assertGuest();
        }
    }

    public function test_inactive_account_is_rejected_at_login_and_logged_out_mid_session(): void
    {
        // NFR-01: Inactive account rejected at login
        $inactiveUser = User::factory()->create([
            'email' => 'nonaktif-test@email.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => false,
        ]);

        $loginResponse = $this->from('/masuk')->post('/masuk', [
            'email' => $inactiveUser->email,
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect('/masuk');
        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active user deactivated mid-session is logged out by 'active' middleware
        $activeUser = User::factory()->create([
            'email' => 'aktif-lalu-nonaktif@email.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $this->post('/masuk', [
            'email' => $activeUser->email,
            'password' => 'password123',
        ])->assertRedirect('/pelamar/dashboard');

        $this->assertAuthenticatedAs($activeUser);

        // Admin deactivates the user while session is still active
        $activeUser->update(['aktif' => false]);

        $midSessionResponse = $this->get('/pelamar/dashboard');
        $midSessionResponse->assertRedirect('/masuk');
        $midSessionResponse->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_strict_rbac_returns_403_for_cross_role_access(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $perusahaan = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $pelamar = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);

        // Guest redirected to login
        $this->get('/admin/dashboard')->assertRedirect('/masuk');
        $this->get('/perusahaan/dashboard')->assertRedirect('/masuk');
        $this->get('/pelamar/dashboard')->assertRedirect('/masuk');

        // Pelamar cannot access admin or perusahaan dashboards
        $this->actingAs($pelamar)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pelamar)->get('/perusahaan/dashboard')->assertForbidden();
        $this->actingAs($pelamar)->get('/pelamar/dashboard')->assertOk();

        // Perusahaan cannot access admin or pelamar dashboards
        $this->actingAs($perusahaan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($perusahaan)->get('/pelamar/dashboard')->assertForbidden();
        $this->actingAs($perusahaan)->get('/perusahaan/dashboard')->assertOk();

        // Admin cannot access perusahaan or pelamar dashboards
        $this->actingAs($admin)->get('/perusahaan/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/pelamar/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $user = User::factory()->create([
            'email' => 'logout-test@email.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/pelamar/dashboard');

        session(['custom_marker' => 'active_session_data']);
        $oldSessionId = session()->getId();
        $oldToken = session()->token();

        $logoutResponse = $this->post('/keluar');

        $logoutResponse->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertNull(session('custom_marker'));
    }

    public function test_database_seeder_is_idempotent_and_populates_expected_demo_data(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 29);
        $this->assertDatabaseCount('perusahaans', 24);
        $this->assertDatabaseCount('dokumen_perusahaans', 28);
        $this->assertDatabaseCount('pencari_kerjas', 4);
        $this->assertDatabaseCount('cvs', 3);
        $this->assertDatabaseCount('lowongans', 26);
        $this->assertDatabaseCount('kriteria_lowongans', 26);
        $this->assertDatabaseCount('lamarans', 3);
        $this->assertDatabaseCount('laporan_pengaduans', 1);

        Storage::disk('public')->assertExists('logos/pt_teknologi_nusantara.png');
        Storage::disk('public')->assertExists('logos/kopi_mattirotasi.png');
        Storage::disk('local')->assertExists('legalitas/sk_kemenkumham_pt_teknologi_nusantara.pdf');
        Storage::disk('local')->assertExists('legalitas/id_hrd_pt_teknologi_nusantara.pdf');
        Storage::disk('local')->assertExists('legalitas/ktp_owner_kopi_mattirotasi.pdf');
        Storage::disk('local')->assertExists('legalitas/bukti_usaha_kopi_mattirotasi.pdf');
        Storage::disk('local')->assertExists('cv/cv_budi_santoso.pdf');
        Storage::disk('local')->assertExists('cv/cv_siti_rahma.pdf');
        Storage::disk('local')->assertExists('cv/cv_rina_putri.pdf');

        $this->assertDatabaseHas('users', [
            'email' => 'admin@jobtrust.id',
            'username' => 'admin123',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $this->post('/masuk', [
            'email' => 'admin123',
            'password' => 'password',
        ])->assertRedirect('/admin/dashboard');
        $this->post('/keluar');
        $this->assertDatabaseHas('users', [
            'email' => 'nonaktif@email.com',
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'tipe_usaha' => 'perusahaan',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Makassar',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'CV Berkah Mandiri',
            'tipe_usaha' => 'perusahaan',
            'status_verifikasi' => 'Menunggu',
        ]);
        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'Kopi Mattirotasi Parepare',
            'tipe_usaha' => 'umkm',
            'kabupaten_kota' => 'Kota Parepare',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'Bengkel Maju Jaya Pinrang',
            'tipe_usaha' => 'umkm',
            'nib' => null,
            'status_verifikasi' => 'Menunggu',
        ]);
        $this->assertDatabaseHas('lowongans', [
            'judul' => 'Backend Engineer (Go)',
            'sistem_kerja' => 'Hybrid',
            'status' => 'Terpublikasi',
        ]);
        $this->assertDatabaseHas('lowongans', [
            'judul' => 'UI/UX Designer',
            'sistem_kerja' => 'WFH',
            'terbuka_fresh_graduate' => true,
            'status' => 'Terpublikasi',
        ]);
        $this->assertDatabaseHas('lowongans', [
            'judul' => 'Barista & Crew Kedai Kopi',
            'status' => 'Terpublikasi',
        ]);
        $this->assertDatabaseHas('lowongans', [
            'judul' => 'Staff Administrasi Lapangan',
            'jenis_kerja' => 'Kontrak',
            'masa_kontrak' => '6 bulan',
            'status' => 'Ditinjau Admin',
        ]);
    }
}
