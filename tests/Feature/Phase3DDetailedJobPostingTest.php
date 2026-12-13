<?php

namespace Tests\Feature;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\KriteriaLowongan;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AutoScreeningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3DDetailedJobPostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_create_and_edit_detailed_job_with_all_twelve_sections_and_view_on_detail_page(): void
    {
        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
            'nama_perusahaan' => 'PT Celebes Digital Solusi',
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jl. Pengayoman No. 12',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Makassar',
            'email_kontak' => 'karir@celebesdigital.id',
            'website_url' => 'https://celebesdigital.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        DokumenPerusahaan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'jenis_dokumen' => 'SK_KEMENKUMHAM',
            'nama_file' => 'sk.pdf',
            'file_path' => 'legalitas/sk.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
        ]);

        // 1. Halaman form memuat 12 standar informasi & form_mode=lengkap_v2
        $this->actingAs($companyUser)->get('/perusahaan/lowongan/buat')
            ->assertStatus(200)
            ->assertSee('PT Celebes Digital Solusi')
            ->assertSee('Terbuka untuk Fresh Graduate')
            ->assertSee('Soft Skills');

        // 2. Simpan lowongan baru dengan 12 informasi lengkap
        $createResponse = $this->actingAs($companyUser)->post('/perusahaan/lowongan', [
            'form_mode' => 'lengkap_v2',
            'judul' => 'Fullstack Laravel Engineer',
            'jumlah_kebutuhan' => 3,
            'deskripsi' => 'Mengembangkan platform layanan digital perusahaan skala regional Sulawesi dengan arsitektur bersih.',
            'tanggung_jawab' => 'Merancang API REST, menulis unit test, dan mengelola migrasi database MySQL.',
            'min_pendidikan' => 'S1',
            'jurusan_pendidikan' => 'Teknik Informatika / Sistem Informasi',
            'skill_wajib' => ['Laravel', 'MySQL', 'Tailwind CSS'],
            'soft_skills' => ['Komunikasi Efektif', 'Problem Solving'],
            'min_pengalaman_tahun' => 1,
            'terbuka_fresh_graduate' => '1',
            'gaji_min' => 6000000,
            'gaji_max' => 9000000,
            'tunjangan_fasilitas' => 'BPJS Kesehatan, Tunjangan Transportasi, Bonus Tahunan',
            'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
            'sistem_kerja' => 'Hybrid',
            'jenis_kerja' => 'Kontrak',
            'jam_kerja' => 'Senin - Jumat, 08:30 - 17:30 WITA',
            'masa_kontrak' => '12 Bulan (Opsi Karyawan Tetap)',
            'dokumen_persyaratan' => 'CV terbaru PDF, Portofolio GitHub, Ijazah S1',
            'kontak_pendaftaran' => 'rekrutmen@celebesdigital.id',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'tahapan_seleksi' => '1. Auto-Screening CV -> 2. Live Coding -> 3. Wawancara User',
            'batas_skor_minimal' => 70,
            'simpan_draft' => '0',
        ]);

        $createResponse->assertRedirect('/perusahaan/lowongan');

        $lowongan = Lowongan::query()->where('judul', 'Fullstack Laravel Engineer')->firstOrFail();

        $this->assertSame('Menunggu', $lowongan->status);
        $this->assertSame(3, $lowongan->jumlah_kebutuhan);
        $this->assertSame('Teknik Informatika / Sistem Informasi', $lowongan->jurusan_pendidikan);
        $this->assertSame(['Komunikasi Efektif', 'Problem Solving'], $lowongan->soft_skills);
        $this->assertTrue($lowongan->terbuka_fresh_graduate);
        $this->assertSame(6000000, $lowongan->gaji_min);
        $this->assertSame(9000000, $lowongan->gaji_max);
        $this->assertSame('Hybrid', $lowongan->sistem_kerja);
        $this->assertSame('Kontrak', $lowongan->jenis_kerja);
        $this->assertSame('12 Bulan (Opsi Karyawan Tetap)', $lowongan->masa_kontrak);
        $this->assertSame('Rp6.000.000 – Rp9.000.000 / bulan', $lowongan->formattedSalary());

        // 3. Edit lowongan untuk memastikan update juga menyimpan seluruh kolom baru
        $updateResponse = $this->actingAs($companyUser)->put("/perusahaan/lowongan/{$lowongan->id}", [
            'form_mode' => 'lengkap_v2',
            'judul' => 'Senior Laravel Engineer',
            'jumlah_kebutuhan' => 2,
            'deskripsi' => 'Memimpin pengembangan arsitektur backend Laravel dan memastikan kualitas kode tinggi.',
            'tanggung_jawab' => 'Code review, optimasi query database, dan mentoring engineer junior.',
            'min_pendidikan' => 'S1',
            'jurusan_pendidikan' => 'Ilmu Komputer',
            'skill_wajib' => ['Laravel', 'MySQL'],
            'soft_skills' => ['Kepemimpinan'],
            'min_pengalaman_tahun' => 2,
            'terbuka_fresh_graduate' => '0',
            'gaji_min' => 8000000,
            'gaji_max' => 12000000,
            'tunjangan_fasilitas' => 'BPJS Lengkap & Asuransi Swasta',
            'lokasi_kerja' => 'Kota Parepare',
            'sistem_kerja' => 'WFO',
            'jenis_kerja' => 'Full-time',
            'jam_kerja' => 'Senin - Jumat, 09:00 - 17:00 WITA',
            'masa_kontrak' => null,
            'dokumen_persyaratan' => 'CV PDF dan Portofolio Proyek',
            'kontak_pendaftaran' => 'hr@celebesdigital.id',
            'batas_waktu' => now()->addDays(25)->toDateString(),
            'tahapan_seleksi' => '1. Screening -> 2. Technical Interview -> 3. Offering',
            'batas_skor_minimal' => 75,
            'simpan_draft' => '0',
        ]);

        $updateResponse->assertRedirect('/perusahaan/lowongan');
        $lowongan->refresh();
        $this->assertSame('Senior Laravel Engineer', $lowongan->judul);
        $this->assertSame('Menunggu', $lowongan->status);
        $this->assertSame(2, $lowongan->jumlah_kebutuhan);
        $this->assertFalse($lowongan->terbuka_fresh_graduate);
        $this->assertSame('WFO', $lowongan->sistem_kerja);
        $this->assertSame('Full-time', $lowongan->jenis_kerja);

        // Admin memverifikasi perubahan lowongan menjadi Terpublikasi
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        $this->actingAs($admin)
            ->patch("/admin/lowongan/{$lowongan->id}/status", [
                'status' => 'Terpublikasi',
            ])
            ->assertRedirect();

        // 4. Halaman detail publik (/lowongan/{id}) & filter (/lowongan) menampilkan seluruh 12 informasi
        $detailResponse = $this->get("/lowongan/{$lowongan->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Senior Laravel Engineer');
        $detailResponse->assertSee('PT Celebes Digital Solusi');
        $detailResponse->assertSee('Code review, optimasi query database');
        $detailResponse->assertSee('Ilmu Komputer');
        $detailResponse->assertSee('Kepemimpinan');
        $detailResponse->assertSee('Rp8.000.000');
        $detailResponse->assertSee('BPJS Lengkap');
        $detailResponse->assertSee('Senin - Jumat, 09:00 - 17:00 WITA');
        $detailResponse->assertSee('CV PDF dan Portofolio Proyek');
        $detailResponse->assertSee('Technical Interview');

        $this->get('/lowongan?sistem_kerja=WFO&jenis_kerja=Full-time')
            ->assertStatus(200)
            ->assertSee('Senior Laravel Engineer')
            ->assertSee('Rp8.000.000');
    }

    public function test_validation_rejects_invalid_salary_range_headcount_and_work_system_or_type(): void
    {
        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Validasi Kerja',
            'bidang_industri' => 'Industri',
            'alamat' => 'Makassar',
            'email_kontak' => 'validasi@co.id',
        ]);

        $response = $this->actingAs($companyUser)
            ->from('/perusahaan/lowongan/buat')
            ->post('/perusahaan/lowongan', [
                'form_mode' => 'lengkap_v2',
                'judul' => 'Staff Operasional',
                'jumlah_kebutuhan' => 0,
                'deskripsi' => 'Deskripsi pekerjaan lengkap lebih dari tiga puluh karakter untuk validasi.',
                'tanggung_jawab' => 'Menangani administrasi operasional harian cabang secara rapi.',
                'min_pendidikan' => 'SMA/SMK',
                'skill_wajib' => ['Administrasi'],
                'min_pengalaman_tahun' => 0,
                'gaji_min' => 7000000,
                'gaji_max' => 5000000,
                'lokasi_kerja' => 'Kota Parepare',
                'sistem_kerja' => 'Bebas',
                'jenis_kerja' => 'Harian Lepas',
                'jam_kerja' => '08:00 - 17:00 WITA',
                'dokumen_persyaratan' => 'CV PDF',
                'batas_waktu' => now()->addDays(10)->toDateString(),
                'tahapan_seleksi' => '1. Screening -> 2. Interview',
                'batas_skor_minimal' => 70,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors([
            'jumlah_kebutuhan',
            'gaji_max',
            'sistem_kerja',
            'jenis_kerja',
        ]);
    }

    public function test_wfh_job_system_awards_full_five_percent_location_weight_in_auto_screening(): void
    {
        Storage::fake('local');

        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Remote Sulawesi',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Kota Makassar',
            'email_kontak' => 'hr@remotesulawesi.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'judul' => 'UI/UX Designer (WFH)',
            'deskripsi' => 'Merancang antarmuka web modern dan prototipe interaktif dari rumah.',
            'lokasi_kerja' => 'Kota Makassar, Sulawesi Selatan',
            'sistem_kerja' => 'WFH',
            'jenis_kerja' => 'Full-time',
            'batas_waktu' => now()->addDays(14)->toDateString(),
            'status' => 'Terpublikasi',
        ]);

        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['Figma', 'Design System'],
            'batas_skor_minimal' => 95,
        ]);

        $seekerUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);
        $pelamar = PencariKerja::query()->create([
            'user_id' => $seekerUser->id,
            'nama_lengkap' => 'Nadia Manado',
            'domisili' => 'Kota Manado',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 2,
            'daftar_skill' => ['Figma', 'Design System'],
        ]);

        $pdf = UploadedFile::fake()->create('cv_nadia.pdf', 100, 'application/pdf');
        $path = Storage::disk('local')->putFileAs('cv', $pdf, 'cv-nadia.pdf');
        $cv = Cv::query()->create([
            'pencari_kerja_id' => $pelamar->id,
            'nama_file' => 'cv_nadia.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 102400,
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);

        /** @var AutoScreeningService $screening */
        $screening = app(AutoScreeningService::class);
        $lamaran = $screening->screen($lowongan, $pelamar, $cv);

        $this->assertSame('Lolos Screening', $lamaran->status);
        $this->assertSame(100.0, (float) $lamaran->skor_kecocokan);

        $this->assertDatabaseHas('log_sistems', [
            'entitas' => 'lamarans',
            'entitas_id' => $lamaran->id,
            'status_badge' => 'Lolos Screening',
        ]);
    }

    public function test_job_location_is_restricted_to_ajatappareng_only(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Wilayah Ajatappareng')
            ->assertSee('Kota Parepare')
            ->assertSee('Kabupaten Pinrang')
            ->assertSee('Kabupaten Sidenreng Rappang (Sidrap)')
            ->assertSee('Kabupaten Barru')
            ->assertSee('Kabupaten Enrekang')
            ->assertDontSee('Kota Makassar');

        $this->get('/lowongan')
            ->assertOk()
            ->assertSee('Wilayah Ajatappareng')
            ->assertSee('Kota Parepare')
            ->assertSee('Kabupaten Pinrang')
            ->assertSee('Kabupaten Sidenreng Rappang (Sidrap)')
            ->assertSee('Kabupaten Barru')
            ->assertSee('Kabupaten Enrekang')
            ->assertSee('SD')
            ->assertSee('SMP')
            ->assertDontSee('Semua Wilayah (Sulawesi Selatan)')
            ->assertDontSee('Jakarta, Bandung, Remote');

        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Ajatappareng Karya',
            'bidang_industri' => 'Teknologi',
            'alamat' => 'Jl. Jend. Sudirman',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'email_kontak' => 'hr@ajatapparengkarya.id',
        ]);

        $response = $this->actingAs($companyUser)
            ->from('/perusahaan/lowongan/buat')
            ->post('/perusahaan/lowongan', [
                'form_mode' => 'lengkap_v2',
                'judul' => 'Staff Administrasi',
                'jumlah_kebutuhan' => 1,
                'deskripsi' => 'Mengelola dokumen administrasi operasional perusahaan secara akurat.',
                'tanggung_jawab' => 'Menyusun arsip, laporan harian, dan korespondensi operasional kantor.',
                'min_pendidikan' => 'SMA/SMK',
                'skill_wajib' => ['Administrasi'],
                'min_pengalaman_tahun' => 0,
                'lokasi_kerja' => 'Kota Makassar',
                'sistem_kerja' => 'WFO',
                'jenis_kerja' => 'Full-time',
                'jam_kerja' => 'Senin - Jumat, 08:00 - 17:00 WITA',
                'dokumen_persyaratan' => 'CV PDF',
                'batas_waktu' => now()->addDays(10)->toDateString(),
                'tahapan_seleksi' => '1. Screening -> 2. Interview',
                'batas_skor_minimal' => 70,
            ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['lokasi_kerja']);
    }
}
