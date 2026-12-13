<?php

namespace Tests\Feature;

use App\Models\DokumenPerusahaan;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3CPerusahaanUmkmRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_displays_sulawesi_wizard_and_business_type_choices(): void
    {
        $response = $this->get('/daftar');

        $response->assertStatus(200);
        $response->assertSee('Penyedia Kerja (Perusahaan / UMKM)');
        $response->assertSee('Perusahaan / Instansi');
        $response->assertSee('UMKM / Usaha Perorangan');
        $response->assertSee('Sulawesi Selatan');
        $response->assertSee('Kota Parepare');
        $response->assertSee('Kabupaten Pinrang');
        $response->assertSee('Kabupaten Sidenreng Rappang (Sidrap)');
        $response->assertSee('Kabupaten Barru');
        $response->assertSee('Kabupaten Enrekang');
        $response->assertDontSee('Gorontalo');
    }

    public function test_perusahaan_instansi_four_step_registration_stores_profile_logo_and_private_documents(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_pic' => 'Andi Pratama',
            'jabatan_pic' => 'HRD Manager',
            'email' => 'hrd@celebestech.co.id',
            'no_whatsapp' => '0812-3456-7890',
            'password' => 'PasswordKuat123!',
            'password_confirmation' => 'PasswordKuat123!',
            'nama_perusahaan' => 'PT Celebes Teknologi Nusantara',
            'logo' => UploadedFile::fake()->image('logo-celebes.png', 200, 200),
            'bidang_industri' => 'Teknologi Informasi',
            'skala_perusahaan' => '51-200 Karyawan',
            'deskripsi_perusahaan' => 'Perusahaan pengembang perangkat lunak dan solusi cloud regional Sulawesi.',
            'website_url' => 'https://celebestech.co.id',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'alamat' => 'Jl. Bau Massepe No. 18, Kec. Bacukiki Barat',
            'google_maps_url' => 'https://maps.google.com/?q=-5.147665,119.432731',
            'bentuk_badan_usaha' => 'PT',
            'nib' => '1234567890123',
            'npwp' => '1234567890123456',
            'dokumen_nib_sk' => UploadedFile::fake()->create('sk_kemenkumham.pdf', 120, 'application/pdf'),
            'dokumen_id_hrd' => UploadedFile::fake()->image('id_card_hrd.jpg', 300, 200),
            'pakta_integritas' => '1',
        ]);

        $response->assertRedirect('/perusahaan/dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'hrd@celebestech.co.id')->firstOrFail();
        $perusahaan = $user->perusahaan()->firstOrFail();

        $this->assertSame('perusahaan', $perusahaan->tipe_usaha);
        $this->assertSame('Andi Pratama', $perusahaan->nama_pic);
        $this->assertSame('HRD Manager', $perusahaan->jabatan_pic);
        $this->assertSame('081234567890', $perusahaan->no_whatsapp);
        $this->assertSame('51-200 Karyawan', $perusahaan->skala_perusahaan);
        $this->assertSame('Sulawesi Selatan', $perusahaan->provinsi);
        $this->assertSame('Kota Parepare', $perusahaan->kabupaten_kota);
        $this->assertSame('PT', $perusahaan->bentuk_badan_usaha);
        $this->assertSame('1234567890123', $perusahaan->nib);
        $this->assertSame('1234567890123456', $perusahaan->npwp);
        $this->assertTrue($perusahaan->pakta_integritas_disetujui);
        $this->assertSame('Menunggu', $perusahaan->status_verifikasi);

        $this->assertNotNull($perusahaan->logo_path);
        Storage::disk('public')->assertExists($perusahaan->logo_path);
        $this->get('/media/logo/'.$perusahaan->id)->assertStatus(200);

        $dokSk = DokumenPerusahaan::query()
            ->where('perusahaan_id', $perusahaan->id)
            ->where('jenis_dokumen', 'SK_KEMENKUMHAM')
            ->firstOrFail();
        $dokHrd = DokumenPerusahaan::query()
            ->where('perusahaan_id', $perusahaan->id)
            ->where('jenis_dokumen', 'ID_CARD_HRD')
            ->firstOrFail();

        Storage::disk('local')->assertExists($dokSk->file_path);
        Storage::disk('local')->assertExists($dokHrd->file_path);
        $this->assertStringStartsWith('legalitas/', $dokSk->file_path);
        $this->assertStringStartsWith('legalitas/', $dokHrd->file_path);

        $this->assertDatabaseHas('log_sistems', [
            'user_id' => $user->id,
            'aksi' => 'registrasi_penyedia_kerja',
            'entitas' => 'perusahaans',
            'entitas_id' => $perusahaan->id,
        ]);
    }

    public function test_umkm_four_step_registration_succeeds_without_nib_and_protects_ktp_with_anti_idor(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_UMKM,
            'nama_pic' => 'Muh. Rizal',
            'email' => 'kopidaeng@umkm.id',
            'no_whatsapp' => '+6285212345678',
            'password' => 'RahasiaUmkm99!',
            'password_confirmation' => 'RahasiaUmkm99!',
            'nama_perusahaan' => 'Kopi Daeng Pinrang',
            'logo' => UploadedFile::fake()->image('kedai-depan.jpg', 200, 200),
            'bidang_industri' => 'Kuliner & F&B',
            'deskripsi_perusahaan' => 'Kedai kopi lokal yang melayani kopi susu gula aren dan camilan khas Pinrang.',
            'media_sosial' => '@kopidaeng.pinrang',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kab. Pinrang',
            'alamat' => 'Jl. Jend. Sudirman No. 45, Kec. Watang Sawitto',
            'google_maps_url' => 'https://maps.google.com/?q=0.543544,123.056769',
            'nib' => '',
            'dokumen_ktp_owner' => UploadedFile::fake()->image('ktp_owner.jpg', 300, 200),
            'dokumen_bukti_usaha' => UploadedFile::fake()->create('bukti_usaha.pdf', 150, 'application/pdf'),
            'pakta_integritas' => '1',
        ]);

        $response->assertRedirect('/perusahaan/dashboard');
        $this->assertAuthenticated();

        $umkmUser = User::query()->where('email', 'kopidaeng@umkm.id')->firstOrFail();
        $umkm = $umkmUser->perusahaan()->firstOrFail();

        $this->assertSame('umkm', $umkm->tipe_usaha);
        $this->assertNull($umkm->nib);
        $this->assertSame('Sulawesi Selatan', $umkm->provinsi);
        $this->assertSame('Kab. Pinrang', $umkm->kabupaten_kota);
        $this->assertSame('@kopidaeng.pinrang', $umkm->media_sosial);
        $this->assertTrue($umkm->pakta_integritas_disetujui);

        $ktpDok = DokumenPerusahaan::query()
            ->where('perusahaan_id', $umkm->id)
            ->where('jenis_dokumen', 'KTP_OWNER')
            ->firstOrFail();
        $buktiDok = DokumenPerusahaan::query()
            ->where('perusahaan_id', $umkm->id)
            ->where('jenis_dokumen', 'BUKTI_USAHA')
            ->firstOrFail();

        Storage::disk('local')->assertExists($ktpDok->file_path);
        Storage::disk('local')->assertExists($buktiDok->file_path);

        // Pemilik UMKM boleh mengunduh dokumen sendiri
        $this->actingAs($umkmUser)->get("/berkas/legalitas/{$ktpDok->id}")->assertStatus(200);

        // Pelamar lain wajib ditolak (403 Forbidden)
        $pelamar = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        $this->actingAs($pelamar)->get("/berkas/legalitas/{$ktpDok->id}")->assertStatus(403);

        // Perusahaan lain wajib ditolak (403 Forbidden)
        $otherCompany = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        Perusahaan::query()->create([
            'user_id' => $otherCompany->id,
            'nama_perusahaan' => 'PT Pesaing',
            'bidang_industri' => 'Retail',
            'alamat' => 'Manado',
            'email_kontak' => 'pesaing@co.id',
        ]);
        $this->actingAs($otherCompany)->get("/berkas/legalitas/{$ktpDok->id}")->assertStatus(403);

        // Admin wajib dapat mengakses dokumen & halaman kelola akun menampilkan badge UMKM
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $this->actingAs($admin)->get("/berkas/legalitas/{$ktpDok->id}")->assertStatus(200);
        $this->actingAs($admin)->get('/admin/akun')
            ->assertStatus(200)
            ->assertSee('Kopi Daeng Pinrang')
            ->assertSee('UMKM')
            ->assertSee('KTP Pemilik');
    }

    public function test_wizard_validation_rejects_non_sulawesi_invalid_nib_npwp_missing_maps_and_unchecked_pakta(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        // 1. Perusahaan: Provinsi di luar 6 provinsi Sulawesi + NIB bukan 13 digit + NPWP bukan 16 digit + pakta tidak dicentang
        $invalidPerusahaan = $this->from('/daftar')->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_pic' => 'Budi',
            'jabatan_pic' => 'HRD',
            'email' => 'bad-company@test.id',
            'no_whatsapp' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'PT Invalid Sulawesi',
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
            'bidang_industri' => 'IT',
            'skala_perusahaan' => '11-50 Karyawan',
            'deskripsi_perusahaan' => 'Deskripsi cukup panjang lebih dari dua puluh karakter.',
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kota Bandung',
            'alamat' => 'Jl. Asia Afrika',
            'bentuk_badan_usaha' => 'PT',
            'nib' => '12345',
            'npwp' => '123456',
            'dokumen_nib_sk' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'dokumen_id_hrd' => UploadedFile::fake()->create('hrd.pdf', 100, 'application/pdf'),
        ]);

        $invalidPerusahaan->assertStatus(302);
        $invalidPerusahaan->assertSessionHasErrors([
            'provinsi',
            'nib',
            'npwp',
            'pakta_integritas',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'bad-company@test.id']);

        // 2. UMKM: Kabupaten/Kota tidak cocok dengan Provinsi + Google Maps kosong + pakta tidak dicentang
        $invalidUmkm = $this->from('/daftar')->post('/daftar', [
            'role' => User::ROLE_PERUSAHAAN,
            'form_mode' => 'wizard_v2',
            'tipe_usaha' => Perusahaan::TIPE_UMKM,
            'nama_pic' => 'Siti',
            'email' => 'bad-umkm@test.id',
            'no_whatsapp' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'nama_perusahaan' => 'Warung Siti',
            'logo' => UploadedFile::fake()->image('warung.jpg', 100, 100),
            'bidang_industri' => 'Kuliner',
            'deskripsi_perusahaan' => 'Warung makan rumahan di area kota untuk tes validasi.',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Manado',
            'alamat' => 'Jl. Sudirman',
            'google_maps_url' => '',
            'dokumen_ktp_owner' => UploadedFile::fake()->image('ktp.png', 100, 100),
            'dokumen_bukti_usaha' => UploadedFile::fake()->image('bukti.png', 100, 100),
        ]);

        $invalidUmkm->assertStatus(302);
        $invalidUmkm->assertSessionHasErrors([
            'kabupaten_kota',
            'google_maps_url',
            'pakta_integritas',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'bad-umkm@test.id']);
    }
}
