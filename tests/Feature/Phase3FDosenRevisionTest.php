<?php

namespace Tests\Feature;

use App\Models\KriteriaLowongan;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3FDosenRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_enrekang_and_soppeng_are_supported_as_six_ajatappareng_regions_across_forms_and_filters(): void
    {
        // 1. Cek dropdown wilayah pada Landing Page, Cari Lowongan, dan Daftar Akun
        $this->get('/')
            ->assertOk()
            ->assertSee('Kabupaten Soppeng')
            ->assertSee('Kabupaten Enrekang');

        $this->get('/lowongan')
            ->assertOk()
            ->assertSee('Kabupaten Soppeng')
            ->assertSee('Kabupaten Enrekang');

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('6 Wilayah Ajatappareng')
            ->assertDontSee('5 Wilayah Ajatappareng')
            ->assertSee('Kabupaten Soppeng')
            ->assertSee('Kabupaten Enrekang')
            ->assertDontSee('>Wajib<', false);

        // 2. Registrasi Perusahaan menggunakan "Kab. Enrekang" dan UMKM menggunakan "Kabupaten Enrekang"
        $this->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_pic' => 'Andi Enrekang',
            'jabatan_pic' => 'HR Manager',
            'email' => 'hr@enrekangkarya.id',
            'no_whatsapp' => '081234567891',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'PT Massenrempulu Sejahtera',
            'logo' => UploadedFile::fake()->image('logo-enrekang.png', 200, 200),
            'bidang_industri' => 'Agribisnis',
            'skala_perusahaan' => '11-50 Karyawan',
            'deskripsi_perusahaan' => 'Perusahaan pengolahan hasil pertanian dan kopi arabika khas Kabupaten Enrekang.',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kab. Enrekang',
            'alamat' => 'Jl. Jenderal Sudirman No. 10, Kec. Enrekang',
            'bentuk_badan_usaha' => 'PT',
            'nib' => '1234567890123',
            'npwp' => '1234567890123456',
            'dokumen_nib_sk' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'dokumen_id_hrd' => UploadedFile::fake()->image('id_hrd.jpg', 200, 200),
            'pakta_integritas' => '1',
        ])->assertRedirect('/perusahaan/dashboard');

        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'PT Massenrempulu Sejahtera',
            'kabupaten_kota' => 'Kab. Enrekang',
        ]);

        $this->post('/keluar');

        // UMKM mendaftar dengan format teks "Kabupaten Enrekang" (diterima & dinormalisasi)
        $this->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_UMKM,
            'nama_pic' => 'Siti Kalosi',
            'email' => 'kopikalosi@umkm.id',
            'no_whatsapp' => '085212345679',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'Kedai Kopi Kalosi',
            'logo' => UploadedFile::fake()->image('kalosi.jpg', 200, 200),
            'bidang_industri' => 'Kuliner & F&B',
            'deskripsi_perusahaan' => 'Kedai kopi arabika Kalosi asli Enrekang dengan penyajian modern dan nyaman.',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kabupaten Enrekang',
            'alamat' => 'Pasar Sentral Enrekang Blok A2',
            'google_maps_url' => 'https://maps.google.com/?q=-3.564,119.775',
            'dokumen_ktp_owner' => UploadedFile::fake()->image('ktp.jpg', 200, 200),
            'dokumen_bukti_usaha' => UploadedFile::fake()->image('bukti.jpg', 200, 200),
            'pakta_integritas' => '1',
        ])->assertRedirect('/perusahaan/dashboard');

        $this->assertDatabaseHas('perusahaans', [
            'nama_perusahaan' => 'Kedai Kopi Kalosi',
            'kabupaten_kota' => 'Kab. Enrekang',
        ]);

        // 3. Cek Profil Perusahaan, Form Buat Lowongan, dan Profil Pelamar memuat Kab. Enrekang & Kab. Soppeng
        $umkmUser = User::query()->where('email', 'kopikalosi@umkm.id')->firstOrFail();
        $this->actingAs($umkmUser)
            ->get('/perusahaan/profil')
            ->assertOk()
            ->assertSee('Kabupaten Enrekang')
            ->assertSee('Kabupaten Soppeng');

        $this->actingAs($umkmUser)
            ->get('/perusahaan/lowongan/buat')
            ->assertOk()
            ->assertSee('Kabupaten Enrekang')
            ->assertSee('Kabupaten Soppeng')
            ->assertDontSee('>Wajib<', false);

        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        PencariKerja::query()->create([
            'user_id' => $pelamarUser->id,
            'nama_lengkap' => 'Rafi Enrekang',
            'domisili' => 'Kab. Enrekang',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['Administrasi'],
        ]);

        $this->actingAs($pelamarUser)
            ->get('/pelamar/profil')
            ->assertOk()
            ->assertSee('Kabupaten Enrekang')
            ->assertSee('Kabupaten Soppeng');

        // 4. Filter lokasi Kab. Enrekang & Kab. Soppeng di /lowongan
        $enrekangCompany = Perusahaan::query()->where('nama_perusahaan', 'PT Massenrempulu Sejahtera')->firstOrFail();
        $enrekangJob = Lowongan::query()->create([
            'perusahaan_id' => $enrekangCompany->id,
            'judul' => 'Admin Gudang Enrekang',
            'deskripsi' => 'Mengelola pencatatan stok kopi dan logistik pengiriman harian di Enrekang.',
            'lokasi_kerja' => 'Kab. Enrekang, Sulawesi Selatan',
            'batas_waktu' => now()->addDays(14)->toDateString(),
            'status' => 'Terpublikasi',
        ]);
        KriteriaLowongan::query()->create([
            'lowongan_id' => $enrekangJob->id,
            'min_pendidikan' => 'SMA/SMK',
            'min_pengalaman_tahun' => 0,
            'skill_wajib' => ['Administrasi'],
            'batas_skor_minimal' => 70,
        ]);

        $this->get('/lowongan?lokasi=Kab.+Enrekang')
            ->assertOk()
            ->assertSee('Admin Gudang Enrekang');
    }

    public function test_cumulative_education_filter_includes_d3_and_all_lower_levels_up_to_selected(): void
    {
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Filter Pendidikan',
            'bidang_industri' => 'Umum',
            'alamat' => 'Kota Parepare',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'email_kontak' => 'hr@filteredu.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        foreach (['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'] as $edu) {
            $job = Lowongan::query()->create([
                'perusahaan_id' => $perusahaan->id,
                'judul' => "Lowongan Jenjang {$edu}",
                'deskripsi' => 'Deskripsi lengkap lowongan untuk uji filter jenjang pendidikan kumulatif.',
                'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                'batas_waktu' => now()->addDays(15)->toDateString(),
                'status' => 'Terpublikasi',
            ]);

            KriteriaLowongan::query()->create([
                'lowongan_id' => $job->id,
                'min_pendidikan' => $edu,
                'min_pengalaman_tahun' => 0,
                'skill_wajib' => ['Komunikasi'],
                'batas_skor_minimal' => 60,
            ]);
        }

        // Keterangan halus di panel filter pendidikan
        $this->get('/lowongan')
            ->assertOk()
            ->assertSee('Menampilkan lowongan sesuai & di bawah jenjang dipilih');

        // Pilih SMA/SMK -> tampil SD, SMP, SMA/SMK (tidak D3/S1)
        $this->get('/lowongan?min_pendidikan=SMA%2FSMK')
            ->assertOk()
            ->assertSee('Lowongan Jenjang SD')
            ->assertSee('Lowongan Jenjang SMP')
            ->assertSee('Lowongan Jenjang SMA/SMK')
            ->assertDontSee('Lowongan Jenjang D3')
            ->assertDontSee('Lowongan Jenjang S1');

        // Pilih S1 -> tampil SD, SMP, SMA/SMK, D3, S1 (tidak S2/S3)
        $this->get('/lowongan?min_pendidikan=S1')
            ->assertOk()
            ->assertSee('Lowongan Jenjang SD')
            ->assertSee('Lowongan Jenjang SMP')
            ->assertSee('Lowongan Jenjang SMA/SMK')
            ->assertSee('Lowongan Jenjang D3')
            ->assertSee('Lowongan Jenjang S1')
            ->assertDontSee('Lowongan Jenjang S2')
            ->assertDontSee('Lowongan Jenjang S3');

        // Pilih S3 -> tampil semua jenjang (SD s/d S3)
        $this->get('/lowongan?min_pendidikan=S3')
            ->assertOk()
            ->assertSee('Lowongan Jenjang SD')
            ->assertSee('Lowongan Jenjang D3')
            ->assertSee('Lowongan Jenjang S1')
            ->assertSee('Lowongan Jenjang S2')
            ->assertSee('Lowongan Jenjang S3');
    }

    public function test_jobdesk_toggle_buttons_persist_on_create_edit_and_render_as_structured_pills(): void
    {
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'Kedai Kopi Parepare',
            'bidang_industri' => 'Kuliner & F&B',
            'alamat' => 'Jl. Bau Massepe No. 22',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'email_kontak' => 'owner@kopipare.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        // Halaman form buat menampilkan tombol jobdesk preset & input tambah lainnya
        $this->actingAs($companyUser)
            ->get('/perusahaan/lowongan/buat')
            ->assertOk()
            ->assertSee('Pelayanan Pelanggan')
            ->assertSee('Operasional Harian')
            ->assertSee('Tambah Jobdesk Lainnya');

        $tanggungJawabGabungan = "Pelayanan Pelanggan\nKasir & Transaksi\nMeracik Minuman Kopi";

        $this->actingAs($companyUser)->post('/perusahaan/lowongan', [
            'form_mode' => 'lengkap_v2',
            'judul' => 'Barista & Kasir Outlet',
            'jumlah_kebutuhan' => 2,
            'deskripsi' => 'Menyiapkan pesanan minuman kopi dan melayani transaksi pelanggan di outlet Parepare.',
            'tanggung_jawab' => $tanggungJawabGabungan,
            'min_pendidikan' => 'SMA/SMK',
            'skill_wajib' => ['Pelayanan Pelanggan', 'Kasir POS'],
            'min_pengalaman_tahun' => 0,
            'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
            'sistem_kerja' => 'WFO',
            'jenis_kerja' => 'Full-time',
            'jam_kerja' => 'Senin - Sabtu, 08:00 - 17:00 WITA',
            'dokumen_persyaratan' => 'CV terbaru dan KTP',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'tahapan_seleksi' => '1. Auto-Screening -> 2. Wawancara Langsung',
            'batas_skor_minimal' => 70,
            'simpan_draft' => '0',
        ])->assertRedirect('/perusahaan/lowongan');

        $lowongan = Lowongan::query()->where('judul', 'Barista & Kasir Outlet')->firstOrFail();
        $this->assertSame($tanggungJawabGabungan, $lowongan->tanggung_jawab);
        $this->assertSame(
            ['Pelayanan Pelanggan', 'Kasir & Transaksi', 'Meracik Minuman Kopi'],
            $lowongan->jobdeskList(),
        );

        // Mode Edit tetap mem-parse jobdesk termasuk jobdesk custom
        $this->actingAs($companyUser)
            ->get("/perusahaan/lowongan/{$lowongan->id}/edit")
            ->assertOk()
            ->assertSee('Meracik Minuman Kopi');

        // Publikasikan agar tampil di halaman publik
        $lowongan->update(['status' => 'Terpublikasi']);

        // Tampilan detail lowongan & daftar lowongan menampilkan jobdesk sebagai badge/pill terstruktur
        $this->get("/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Tanggung Jawab & Jobdesk Pekerjaan')
            ->assertSee('Pelayanan Pelanggan')
            ->assertSee('Kasir & Transaksi')
            ->assertSee('Meracik Minuman Kopi');

        $this->get('/lowongan')
            ->assertOk()
            ->assertSee('Pelayanan Pelanggan')
            ->assertSee('Kasir & Transaksi')
            ->assertSee('+1 jobdesk');
    }

    public function test_register_server_validation_clears_only_errored_fields_and_preserves_valid_fields(): void
    {
        $response = $this->from('/daftar')->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_pic' => 'Budi Valid',
            'jabatan_pic' => 'HRD Manager Valid',
            'email' => 'valid-company@ajatappareng.id',
            'no_whatsapp' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'PT Ajatappareng Maju',
            'logo' => UploadedFile::fake()->image('logo.png', 150, 150),
            'bidang_industri' => 'Perdagangan',
            'skala_perusahaan' => '11-50 Karyawan',
            'deskripsi_perusahaan' => 'Deskripsi perusahaan valid lebih dari dua puluh karakter.',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kab. Enrekang',
            'alamat' => 'Jl. Sultan Hasanuddin No. 99 Enrekang',
            'bentuk_badan_usaha' => 'PT',
            'nib' => '12345', // SALAH: harus 13 digit
            'npwp' => '1234567890123456', // VALID: 16 digit
            'dokumen_nib_sk' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'dokumen_id_hrd' => UploadedFile::fake()->create('hrd.pdf', 100, 'application/pdf'),
            'pakta_integritas' => '1',
        ]);

        $response->assertRedirect('/daftar');
        $response->assertSessionHasErrors(['nib']);

        // Follow redirect untuk memverifikasi rendering Blade dengan $errors + old()
        $page = $this->followingRedirects()->from('/daftar')->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_pic' => 'Budi Valid',
            'jabatan_pic' => 'HRD Manager Valid',
            'email' => 'valid-company@ajatappareng.id',
            'no_whatsapp' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'PT Ajatappareng Maju',
            'logo' => UploadedFile::fake()->image('logo.png', 150, 150),
            'bidang_industri' => 'Perdagangan',
            'skala_perusahaan' => '11-50 Karyawan',
            'deskripsi_perusahaan' => 'Deskripsi perusahaan valid lebih dari dua puluh karakter.',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kab. Enrekang',
            'alamat' => 'Jl. Sultan Hasanuddin No. 99 Enrekang',
            'bentuk_badan_usaha' => 'PT',
            'nib' => '12345', // SALAH: harus 13 digit
            'npwp' => '1234567890123456', // VALID: 16 digit
            'dokumen_nib_sk' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'dokumen_id_hrd' => UploadedFile::fake()->create('hrd.pdf', 100, 'application/pdf'),
            'pakta_integritas' => '1',
        ]);
        $page->assertOk();

        // Field valid tetap dipertahankan
        $page->assertSee('value="Budi Valid"', false);
        $page->assertSee('value="HRD Manager Valid"', false);
        $page->assertSee('value="valid-company@ajatappareng.id"', false);
        $page->assertSee('value="PT Ajatappareng Maju"', false);
        $page->assertSee('Jl. Sultan Hasanuddin No. 99 Enrekang');
        $page->assertSee('value="1234567890123456"', false);

        // Hanya field nib yang error yang dikosongkan dan menampilkan pesan error
        $page->assertDontSee('value="12345"', false);
        $page->assertSee('NIB harus terdiri dari tepat 13 digit angka.');
    }

    public function test_minimum_score_is_hidden_for_guests_and_shown_for_authenticated_users(): void
    {
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Skor Transparan',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Kota Parepare',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'email_kontak' => 'hr@skortransparan.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'judul' => 'Staff Operasional Parepare',
            'deskripsi' => 'Menangani operasional harian dan koordinasi administrasi cabang Parepare.',
            'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
            'batas_waktu' => now()->addDays(15)->toDateString(),
            'status' => 'Terpublikasi',
        ]);

        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'SMA/SMK',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Administrasi'],
            'batas_skor_minimal' => 78,
        ]);

        // Guest tidak boleh melihat Skor Min. di /, /lowongan, dan /lowongan/{id}
        $this->get('/')
            ->assertOk()
            ->assertSee('Staff Operasional Parepare')
            ->assertDontSee('Skor Min.');

        $this->get('/lowongan')
            ->assertOk()
            ->assertSee('Staff Operasional Parepare')
            ->assertDontSee('Skor Min.');

        $this->get("/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Staff Operasional Parepare')
            ->assertDontSee('Skor Min.')
            ->assertDontSee('Batas skor minimum');

        // User login (@auth) tetap melihat Skor Min. di /, /lowongan, dan /lowongan/{id}
        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        PencariKerja::query()->create([
            'user_id' => $pelamarUser->id,
            'nama_lengkap' => 'Siti Pelamar',
            'domisili' => 'Kota Parepare',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 2,
            'daftar_skill' => ['Administrasi'],
        ]);

        $this->actingAs($pelamarUser)
            ->get('/')
            ->assertOk()
            ->assertSee('Skor Min. 78%');

        $this->actingAs($pelamarUser)
            ->get('/lowongan')
            ->assertOk()
            ->assertSee('Skor Min. 78%');

        $this->actingAs($pelamarUser)
            ->get("/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Skor Min. 78%');
    }
}
