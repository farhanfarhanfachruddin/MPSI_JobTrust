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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementAndWorkHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_job_form_renders_jam_kerja_as_day_and_time_pickers(): void
    {
        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Pilihan Jam Kerja',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@pilihanjam.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $response = $this->actingAs($companyUser)->get('/perusahaan/lowongan/buat');
        $response->assertOk();
        $response->assertSee('<input id="jam_kerja" name="jam_kerja" type="hidden"', false);
        $response->assertSee('id="jam_kerja_hari_mulai"', false);
        $response->assertSee('id="jam_kerja_hari_selesai"', false);
        $response->assertSee('<input id="jam_kerja_mulai" type="time"', false);
        $response->assertSee('<input id="jam_kerja_selesai" type="time"', false);
        $response->assertSee('id="jam_kerja_zona"', false);
        $response->assertDontSee('<input id="jam_kerja" name="jam_kerja" type="text"', false);
    }

    public function test_admin_can_update_own_profile_username_email_password_and_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin Lama',
            'email' => 'admin.lama@jobtrust.id',
            'password' => Hash::make('PasswordLama123'),
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/profil')
            ->assertOk()
            ->assertSee('Profil Admin')
            ->assertSee('admin.lama@jobtrust.id');

        $photo = UploadedFile::fake()->image('admin-avatar.png', 200, 200);

        $response = $this->actingAs($admin)
            ->from('/admin/profil')
            ->put('/admin/profil', [
                'name' => 'Admin Baru',
                'email' => 'admin.baru@jobtrust.id',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
                'foto_profil' => $photo,
            ]);

        $response->assertRedirect('/admin/profil');
        $response->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('admin.baru@jobtrust.id', $admin->email);
        $this->assertTrue(Hash::check('PasswordBaru123', $admin->password));
        $this->assertNotNull($admin->foto_profil_path);
        Storage::disk('public')->assertExists($admin->foto_profil_path);

        $this->get(route('public.user.avatar', $admin))->assertOk();

        // Hapus foto profil
        $oldPath = $admin->foto_profil_path;
        $this->actingAs($admin)
            ->put('/admin/profil', [
                'name' => 'Admin Baru',
                'email' => 'admin.baru@jobtrust.id',
                'hapus_foto' => '1',
            ])
            ->assertRedirect();

        $admin->refresh();
        $this->assertNull($admin->foto_profil_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_admin_can_edit_and_delete_accounts_with_cascade_logs_and_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@jobtrust.id',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $pelamarUser = User::factory()->create([
            'name' => 'Pelamar Uji',
            'email' => 'pelamar.uji@email.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        // Admin edit akun pelamar (username, email, password, foto profil)
        $avatar = UploadedFile::fake()->image('pelamar.jpg', 120, 120);
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->put("/admin/akun/{$pelamarUser->id}", [
                'name' => 'Pelamar Diubah',
                'email' => 'pelamar.diubah@email.com',
                'password' => 'PasswordBaru99',
                'password_confirmation' => 'PasswordBaru99',
                'foto_profil' => $avatar,
            ])
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('success');

        $pelamarUser->refresh();
        $this->assertSame('Pelamar Diubah', $pelamarUser->name);
        $this->assertSame('pelamar.diubah@email.com', $pelamarUser->email);
        $this->assertTrue(Hash::check('PasswordBaru99', $pelamarUser->password));
        $avatarPath = $pelamarUser->foto_profil_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        // Siapkan entitas perusahaan + lowongan + lamaran + CV + dokumen + log terkait
        $companyUser = User::factory()->create([
            'name' => 'PT Hapus Saya',
            'email' => 'hapus@company.id',
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);
        $logoPath = Storage::disk('public')->putFileAs('logos', UploadedFile::fake()->image('logo.png'), 'hapus-logo.png');
        $company = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Hapus Saya',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hapus@company.id',
            'logo_path' => $logoPath,
            'status_verifikasi' => 'Terverifikasi',
        ]);
        $legalPath = Storage::disk('local')->putFileAs('legalitas', UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf'), 'hapus-nib.pdf');
        DokumenPerusahaan::query()->create([
            'perusahaan_id' => $company->id,
            'jenis_dokumen' => 'NIB',
            'nama_file' => 'nib.pdf',
            'file_path' => $legalPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'judul' => 'Lowongan Terhapus',
            'deskripsi' => 'Deskripsi lowongan yang akan dihapus bersama akun pemilik.',
            'lokasi_kerja' => 'Kota Makassar',
            'batas_waktu' => now()->addDays(15)->toDateString(),
            'status' => 'Terpublikasi',
        ]);
        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 0,
            'skill_wajib' => ['PHP'],
            'batas_skor_minimal' => 70,
        ]);

        $pelamar = PencariKerja::query()->create([
            'user_id' => $pelamarUser->id,
            'nama_lengkap' => $pelamarUser->name,
            'domisili' => 'Kota Makassar',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['PHP'],
        ]);
        $cvPath = Storage::disk('local')->putFileAs('cv', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'), 'pelamar-cv.pdf');
        $cv = Cv::query()->create([
            'pencari_kerja_id' => $pelamar->id,
            'nama_file' => 'cv.pdf',
            'file_path' => $cvPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);
        $lamaran = Lamaran::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pelamar->id,
            'cv_id' => $cv->id,
            'skor_kecocokan' => 90,
            'status' => 'Lolos Screening',
        ]);
        $laporan = LaporanPengaduan::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pelamar->id,
            'alasan' => 'Laporan uji hapus akun.',
            'status' => 'Menunggu',
        ]);

        // Log terkait pelamar (aktor = pelamar, entitas = lamarans & laporan_pengaduans, plus log admin atas target user)
        $logActorPelamar = LogSistem::query()->create([
            'user_id' => $pelamarUser->id,
            'aktor_modul' => 'Auto-Screening Engine',
            'aksi' => 'auto_screening',
            'aktivitas_hasil' => 'Evaluasi CV Pelamar Diubah',
            'target' => $lowongan->judul,
            'entitas' => 'lamarans',
            'entitas_id' => $lamaran->id,
            'status_badge' => 'Lolos Screening',
            'created_at' => now(),
        ]);
        $logAdminOnPelamar = LogSistem::query()->create([
            'user_id' => $admin->id,
            'aktor_modul' => $admin->name,
            'aksi' => 'update_akun',
            'aktivitas_hasil' => 'Admin mengubah akun pelamar',
            'target' => $pelamarUser->name,
            'entitas' => 'users',
            'entitas_id' => $pelamarUser->id,
            'status_badge' => 'Diperbarui',
            'created_at' => now(),
        ]);
        $logAdminOnCompany = LogSistem::query()->create([
            'user_id' => $admin->id,
            'aktor_modul' => $admin->name,
            'aksi' => 'verifikasi_perusahaan',
            'aktivitas_hasil' => 'Verifikasi PT Hapus Saya',
            'target' => $company->nama_perusahaan,
            'entitas' => 'perusahaans',
            'entitas_id' => $company->id,
            'status_badge' => 'Terverifikasi',
            'created_at' => now(),
        ]);
        $logUnrelated = LogSistem::query()->create([
            'user_id' => $admin->id,
            'aktor_modul' => 'Sistem JobTrust',
            'aksi' => 'sistem_info',
            'aktivitas_hasil' => 'Log sistem lain tetap aman',
            'target' => 'Platform',
            'entitas' => 'sistem',
            'entitas_id' => 999,
            'status_badge' => 'Aktif',
            'created_at' => now(),
        ]);

        // Admin tidak boleh hapus akun sendiri
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->delete("/admin/akun/{$admin->id}")
            ->assertRedirect('/admin/akun')
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Hapus akun pelamar (harus aman meski ada lamaran dengan restrictOnDelete pada cv_id)
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->delete("/admin/akun/{$pelamarUser->id}")
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $pelamarUser->id]);
        $this->assertDatabaseMissing('pencari_kerjas', ['id' => $pelamar->id]);
        $this->assertDatabaseMissing('cvs', ['id' => $cv->id]);
        $this->assertDatabaseMissing('lamarans', ['id' => $lamaran->id]);
        $this->assertDatabaseMissing('laporan_pengaduans', ['id' => $laporan->id]);
        $this->assertDatabaseMissing('log_sistems', ['id' => $logActorPelamar->id]);
        $this->assertDatabaseMissing('log_sistems', ['id' => $logAdminOnPelamar->id]);
        Storage::disk('public')->assertMissing($avatarPath);
        Storage::disk('local')->assertMissing($cvPath);

        // Hapus akun perusahaan
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->delete("/admin/akun/{$companyUser->id}")
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $companyUser->id]);
        $this->assertDatabaseMissing('perusahaans', ['id' => $company->id]);
        $this->assertDatabaseMissing('lowongans', ['id' => $lowongan->id]);
        $this->assertDatabaseMissing('log_sistems', ['id' => $logAdminOnCompany->id]);
        Storage::disk('public')->assertMissing($logoPath);
        Storage::disk('local')->assertMissing($legalPath);

        // Log tidak terkait tetap utuh
        $this->assertDatabaseHas('log_sistems', ['id' => $logUnrelated->id]);
    }

    public function test_admin_can_delete_single_selected_and_all_system_logs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $pelamar = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);

        $logs = collect(range(1, 4))->map(fn (int $i) => LogSistem::query()->create([
            'user_id' => $admin->id,
            'aktor_modul' => 'Sistem',
            'aksi' => 'uji_hapus',
            'aktivitas_hasil' => "Log nomor {$i}",
            'target' => "Target {$i}",
            'entitas' => 'users',
            'entitas_id' => $admin->id,
            'status_badge' => 'Aktif',
            'created_at' => now(),
        ]));

        // Non-admin ditolak 403
        $this->actingAs($pelamar)->delete("/admin/log-sistem/{$logs[0]->id}")->assertForbidden();
        $this->actingAs($pelamar)->delete('/admin/log-sistem', ['mode' => 'all'])->assertForbidden();

        // Hapus 1 log
        $this->actingAs($admin)
            ->from('/admin/log-sistem')
            ->delete("/admin/log-sistem/{$logs[0]->id}")
            ->assertRedirect('/admin/log-sistem')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('log_sistems', ['id' => $logs[0]->id]);

        // Hapus terpilih (bulk)
        $this->actingAs($admin)
            ->from('/admin/log-sistem')
            ->delete('/admin/log-sistem', [
                'mode' => 'selected',
                'ids' => [$logs[1]->id, $logs[2]->id],
            ])
            ->assertRedirect('/admin/log-sistem')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('log_sistems', ['id' => $logs[1]->id]);
        $this->assertDatabaseMissing('log_sistems', ['id' => $logs[2]->id]);
        $this->assertDatabaseHas('log_sistems', ['id' => $logs[3]->id]);

        // Hapus semua log
        $this->actingAs($admin)
            ->from('/admin/log-sistem')
            ->delete('/admin/log-sistem', ['mode' => 'all'])
            ->assertRedirect('/admin/log-sistem')
            ->assertSessionHas('success');
        $this->assertDatabaseCount('log_sistems', 0);
    }

    public function test_editing_company_job_sets_status_to_menunggu_and_company_can_delete_own_job(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $otherCompanyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);

        $company = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Uji Edit',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@ujiedit.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);
        Perusahaan::query()->create([
            'user_id' => $otherCompanyUser->id,
            'nama_perusahaan' => 'PT Lain',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@lain.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'judul' => 'Frontend Developer',
            'deskripsi' => 'Membangun antarmuka web modern dan responsif menggunakan Tailwind CSS.',
            'lokasi_kerja' => 'Kota Makassar',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'status' => 'Terpublikasi',
        ]);
        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Vue'],
            'batas_skor_minimal' => 70,
        ]);

        // Edit lalu Kirim & Verifikasi -> status wajib menjadi Menunggu
        $this->actingAs($companyUser)
            ->put("/perusahaan/lowongan/{$lowongan->id}", [
                'judul' => 'Senior Frontend Developer',
                'deskripsi' => 'Membangun antarmuka web modern, aksesibel, dan responsif dengan Tailwind CSS.',
                'lokasi_kerja' => 'Kota Makassar',
                'batas_waktu' => now()->addDays(25)->toDateString(),
                'min_pendidikan' => 'S1',
                'min_pengalaman_tahun' => 2,
                'skill_wajib' => ['Vue', 'TypeScript'],
                'simpan_draft' => '0',
            ])
            ->assertRedirect('/perusahaan/lowongan')
            ->assertSessionHas('success');

        $lowongan->refresh();
        $this->assertSame('Menunggu', $lowongan->status);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $admin->id,
            'judul' => 'Perubahan Lowongan Menunggu Verifikasi',
        ]);

        // Perusahaan lain dilarang menghapus
        $this->actingAs($otherCompanyUser)
            ->delete("/perusahaan/lowongan/{$lowongan->id}")
            ->assertForbidden();

        // Pemilik bisa menghapus lowongan sendiri
        $this->actingAs($companyUser)
            ->from('/perusahaan/lowongan')
            ->delete("/perusahaan/lowongan/{$lowongan->id}")
            ->assertRedirect('/perusahaan/lowongan')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('lowongans', ['id' => $lowongan->id]);
    }

    public function test_admin_kelola_lowongan_shows_published_jobs_can_change_status_and_delete(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);

        $company = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Kelola Lowongan',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@kelolalowongan.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $publishedJob = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'judul' => 'Data Analyst Terpublikasi',
            'deskripsi' => 'Menganalisis data operasional dan membangun dashboard KPI bisnis.',
            'lokasi_kerja' => 'Kota Makassar',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'status' => 'Terpublikasi',
        ]);

        // Tab Antrean Tinjau (default) tampil dan Tab Kelola Semua Lowongan menampilkan lowongan terpublikasi
        $this->actingAs($admin)
            ->get('/admin/verifikasi-lowongan')
            ->assertOk()
            ->assertSee('Antrean Tinjau')
            ->assertSee('Kelola Semua Lowongan');

        $this->actingAs($admin)
            ->get('/admin/verifikasi-lowongan?tab=kelola')
            ->assertOk()
            ->assertSee('Kelola Lowongan')
            ->assertSee('Data Analyst Terpublikasi')
            ->assertSee('Simpan Status');

        // Non-admin ditolak
        $this->actingAs($pelamarUser)
            ->patch("/admin/lowongan/{$publishedJob->id}/status", ['status' => 'Ditutup'])
            ->assertForbidden();
        $this->actingAs($pelamarUser)
            ->delete("/admin/lowongan/{$publishedJob->id}")
            ->assertForbidden();

        // Admin bisa mengubah status lowongan ke Ditutup lalu ke Terpublikasi lagi
        $this->actingAs($admin)
            ->from('/admin/verifikasi-lowongan')
            ->patch("/admin/lowongan/{$publishedJob->id}/status", [
                'status' => 'Ditutup',
                'catatan' => 'Posisi sudah terpenuhi.',
            ])
            ->assertRedirect('/admin/verifikasi-lowongan')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('lowongans', ['id' => $publishedJob->id, 'status' => 'Ditutup']);

        // Admin bisa menghapus lowongan perusahaan
        $this->actingAs($admin)
            ->from('/admin/verifikasi-lowongan')
            ->delete("/admin/lowongan/{$publishedJob->id}")
            ->assertRedirect('/admin/verifikasi-lowongan')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('lowongans', ['id' => $publishedJob->id]);
    }

    public function test_new_company_job_enters_menunggu_and_admin_antrean_tinjau_can_publish_or_reject(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);

        Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Verifikasi Baru',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@verifikasibaru.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        // Perusahaan membuat 2 lowongan baru
        $this->actingAs($companyUser)->post('/perusahaan/lowongan', [
            'judul' => 'Mobile Developer Flutter',
            'deskripsi' => 'Mengembangkan aplikasi mobile Flutter lintas platform Android dan iOS.',
            'lokasi_kerja' => 'Kota Makassar',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Flutter', 'Dart'],
            'simpan_draft' => '0',
        ])->assertRedirect('/perusahaan/lowongan');

        $this->actingAs($companyUser)->post('/perusahaan/lowongan', [
            'judul' => 'Lowongan Ditolak Admin',
            'deskripsi' => 'Deskripsi lengkap minimal tiga puluh karakter untuk pengujian penolakan.',
            'lokasi_kerja' => 'Kota Makassar',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'min_pendidikan' => 'SMA/SMK',
            'min_pengalaman_tahun' => 0,
            'skill_wajib' => ['Komunikasi'],
            'simpan_draft' => '0',
        ])->assertRedirect('/perusahaan/lowongan');

        $jobApprove = Lowongan::query()->where('judul', 'Mobile Developer Flutter')->firstOrFail();
        $jobReject = Lowongan::query()->where('judul', 'Lowongan Ditolak Admin')->firstOrFail();

        $this->assertSame('Menunggu', $jobApprove->status);
        $this->assertSame('Menunggu', $jobReject->status);

        // Keduanya muncul di Menu Kelola Lowongan -> Antrean Tinjau
        $this->actingAs($admin)
            ->get('/admin/verifikasi-lowongan?tab=antrean')
            ->assertOk()
            ->assertSee('Mobile Developer Flutter')
            ->assertSee('Lowongan Ditolak Admin');

        // Admin menyetujui menjadi Terpublikasi & menolak menjadi Ditolak
        $this->actingAs($admin)
            ->patch("/admin/lowongan/{$jobApprove->id}/tinjau", ['hasil' => 'Terpublikasi'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->patch("/admin/lowongan/{$jobReject->id}/tinjau", ['hasil' => 'Ditolak', 'catatan' => 'Tidak sesuai kebijakan.'])
            ->assertRedirect();

        $this->assertSame('Terpublikasi', $jobApprove->fresh()->status);
        $this->assertSame('Ditolak', $jobReject->fresh()->status);
    }

    public function test_rejected_applicant_can_reapply_after_company_edits_and_admin_republishes(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $company = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Reapply Test',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Makassar',
            'email_kontak' => 'hr@reapply.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'judul' => 'Backend Engineer',
            'deskripsi' => 'Mengembangkan API backend skala produksi menggunakan PHP Laravel.',
            'lokasi_kerja' => 'Kota Makassar',
            'sistem_kerja' => 'WFH',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'status' => 'Terpublikasi',
        ]);
        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 3,
            'skill_wajib' => ['PHP'],
            'batas_skor_minimal' => 75,
        ]);

        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        $pelamar = PencariKerja::query()->create([
            'user_id' => $pelamarUser->id,
            'nama_lengkap' => 'Pelamar Reapply',
            'domisili' => 'Kota Makassar',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['PHP'],
        ]);
        $cvPath = Storage::disk('local')->putFileAs('cv', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'), 'reapply-cv.pdf');
        Cv::query()->create([
            'pencari_kerja_id' => $pelamar->id,
            'nama_file' => 'cv.pdf',
            'file_path' => $cvPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);

        // 1. Melamar pertama kali -> Ditolak Otomatis karena min_pengalaman_tahun = 3
        $this->actingAs($pelamarUser)
            ->post("/pelamar/lowongan/{$lowongan->id}/lamar")
            ->assertRedirect('/pelamar/lamaran');
        $this->assertDatabaseHas('lamarans', [
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pelamar->id,
            'status' => 'Ditolak Otomatis',
        ]);

        // Sebelum lowongan diedit, tidak bisa melamar ulang & tombol Lamar Sekarang disembunyikan
        $this->actingAs($pelamarUser)
            ->get("/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Anda sudah melamar lowongan ini')
            ->assertDontSee('Lamar Sekarang');

        $this->actingAs($pelamarUser)
            ->postJson("/pelamar/lowongan/{$lowongan->id}/lamar")
            ->assertStatus(422);

        // 2. Perusahaan mengedit lowongan (turunkan min_pengalaman_tahun ke 0) -> status Menunggu
        $this->actingAs($companyUser)
            ->put("/perusahaan/lowongan/{$lowongan->id}", [
                'judul' => 'Backend Engineer',
                'deskripsi' => 'Mengembangkan API backend skala produksi menggunakan PHP Laravel (terbuka fresh graduate).',
                'lokasi_kerja' => 'Kota Makassar',
                'sistem_kerja' => 'WFH',
                'batas_waktu' => now()->addDays(25)->toDateString(),
                'min_pendidikan' => 'S1',
                'min_pengalaman_tahun' => 0,
                'skill_wajib' => ['PHP'],
                'batas_skor_minimal' => 75,
                'simpan_draft' => '0',
            ])
            ->assertRedirect('/perusahaan/lowongan');

        $lowongan->refresh();
        $this->assertSame('Menunggu', $lowongan->status);
        $this->assertSame(2, $lowongan->revisi_ke);

        // 3. Admin mempublikasikan kembali lowongan
        $this->actingAs($admin)
            ->patch("/admin/lowongan/{$lowongan->id}/tinjau", ['hasil' => 'Terpublikasi'])
            ->assertRedirect();

        // 4. Pelamar yang sebelumnya Ditolak Otomatis sekarang melihat opsi Lamar Sekarang & dapat melamar ulang
        $this->actingAs($pelamarUser)
            ->get("/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Lamar Sekarang')
            ->assertSee('Lowongan telah diperbarui oleh perusahaan');

        $this->actingAs($pelamarUser)
            ->post("/pelamar/lowongan/{$lowongan->id}/lamar")
            ->assertRedirect('/pelamar/lamaran');

        $this->assertDatabaseHas('lamarans', [
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pelamar->id,
            'status' => 'Lolos Screening',
            'lowongan_revisi_ke' => 2,
        ]);
    }

    public function test_pelamar_and_perusahaan_can_edit_profile_photo_and_sulawesi_details(): void
    {
        Storage::fake('public');

        // 1. Pelamar upload & hapus foto profil pada Profil & CV
        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        PencariKerja::query()->create([
            'user_id' => $pelamarUser->id,
            'nama_lengkap' => 'Pelamar Foto',
            'domisili' => 'Kota Makassar',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['PHP'],
        ]);

        $avatar = UploadedFile::fake()->image('avatar.png', 150, 150);
        $this->actingAs($pelamarUser)
            ->from('/pelamar/profil')
            ->put('/pelamar/profil', [
                'nama_lengkap' => 'Pelamar Foto Baru',
                'domisili' => 'Kota Makassar',
                'pendidikan_terakhir' => 'S1',
                'pengalaman_tahun' => 2,
                'daftar_skill' => ['PHP', 'Laravel'],
                'foto_profil' => $avatar,
            ])
            ->assertRedirect('/pelamar/profil')
            ->assertSessionHas('success');

        $pelamarUser->refresh();
        $this->assertNotNull($pelamarUser->foto_profil_path);
        Storage::disk('public')->assertExists($pelamarUser->foto_profil_path);

        // 2. Perusahaan upload foto/logo dan edit Detail Registrasi & Lokasi Sulawesi
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $company = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_perusahaan' => 'PT Sulawesi Maju',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Jl. Lama No. 1',
            'email_kontak' => 'hr@sulawesimaju.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $logo = UploadedFile::fake()->image('company-logo.jpg', 200, 200);
        $this->actingAs($companyUser)
            ->from('/perusahaan/profil')
            ->put('/perusahaan/profil', [
                'nama_perusahaan' => 'PT Sulawesi Maju Jaya',
                'bidang_industri' => 'Teknologi Informasi',
                'email_kontak' => 'rekrutmen@sulawesimaju.id',
                'alamat' => 'Jl. AP Pettarani No. 99',
                'nama_pic' => 'Andi Wijaya',
                'jabatan_pic' => 'HR Lead',
                'no_whatsapp' => '081244556677',
                'provinsi' => 'Sulawesi Selatan',
                'kabupaten_kota' => 'Kota Makassar',
                'bentuk_badan_usaha' => 'PT',
                'skala_perusahaan' => '51-200 Karyawan',
                'nib' => '9120102345678',
                'npwp' => '0123456789012345',
                'website_url' => 'https://sulawesimaju.id',
                'media_sosial' => '@sulawesimaju',
                'google_maps_url' => 'https://maps.google.com/?q=Makassar',
                'deskripsi_perusahaan' => 'Perusahaan teknologi digital di Sulawesi Selatan.',
                'logo' => $logo,
            ])
            ->assertRedirect('/perusahaan/profil')
            ->assertSessionHas('success');

        $company->refresh();
        $this->assertSame('PT Sulawesi Maju Jaya', $company->nama_perusahaan);
        $this->assertSame('Andi Wijaya', $company->nama_pic);
        $this->assertSame('HR Lead', $company->jabatan_pic);
        $this->assertSame('081244556677', $company->no_whatsapp);
        $this->assertSame('Sulawesi Selatan', $company->provinsi);
        $this->assertSame('Kota Makassar', $company->kabupaten_kota);
        $this->assertSame('9120102345678', $company->nib);
        $this->assertNotNull($company->logo_path);
        Storage::disk('public')->assertExists($company->logo_path);
    }

    public function test_clicking_notification_redirects_to_target_and_removes_it(): void
    {
        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        $otherUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);

        $notif1 = Notifikasi::query()->create([
            'user_id' => $pelamarUser->id,
            'judul' => 'Notif Satu',
            'pesan' => 'Pesan satu.',
            'tipe' => 'lamaran',
            'tautan' => '/pelamar/lamaran',
        ]);
        $notif2 = Notifikasi::query()->create([
            'user_id' => $pelamarUser->id,
            'judul' => 'Notif Dua',
            'pesan' => 'Pesan dua.',
            'tipe' => 'sistem',
            'tautan' => '/pelamar/profil',
        ]);

        // Anti-IDOR: user lain ditolak 403
        $this->actingAs($otherUser)
            ->get("/notifikasi/{$notif1->id}/buka")
            ->assertForbidden();
        $this->assertDatabaseHas('notifikasis', ['id' => $notif1->id]);

        // Klik notifikasi -> redirect ke tujuan dan notifikasi terhapus otomatis
        $this->actingAs($pelamarUser)
            ->get("/notifikasi/{$notif1->id}/buka")
            ->assertRedirect('/pelamar/lamaran');
        $this->assertDatabaseMissing('notifikasis', ['id' => $notif1->id]);
        $this->assertDatabaseHas('notifikasis', ['id' => $notif2->id]);

        // Bersihkan semua notifikasi
        $this->actingAs($pelamarUser)
            ->from('/pelamar/dashboard')
            ->delete('/notifikasi')
            ->assertRedirect('/pelamar/dashboard');
        $this->assertDatabaseMissing('notifikasis', ['id' => $notif2->id]);
    }
}
