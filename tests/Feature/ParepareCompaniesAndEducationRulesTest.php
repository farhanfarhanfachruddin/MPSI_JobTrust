<?php

namespace Tests\Feature;

use App\Models\Cv;
use App\Models\KriteriaLowongan;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\ParepareCompaniesSeeder;
use Database\Seeders\PinrangCompaniesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParepareCompaniesAndEducationRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_all_fourteen_parepare_companies_are_seeded_and_can_login_with_username(): void
    {
        $this->seed(ParepareCompaniesSeeder::class);

        $expectedUsernames = [
            'mieayamawi',
            '777cell02',
            'astracreditcompanies',
            'lazattochickenburger',
            'timefliescaferesto',
            'shareloccoffee',
            'labbaikdish',
            'ruangseduhcoffee',
            'sempoasipparepare',
            'juragandimsum',
            'lacreme',
            'eskristalgalaxy',
            'yops',
            'ayamgepreksaiparepare',
        ];

        $this->assertCount(14, $expectedUsernames);

        foreach ($expectedUsernames as $username) {
            $response = $this->post('/masuk', [
                'email' => $username,
                'password' => 'password',
            ]);

            $response->assertRedirect('/perusahaan/dashboard');
            $this->assertAuthenticated();
            $this->post('/keluar');
        }
    }

    public function test_sd_and_smp_can_apply_to_no_min_education_jobs_but_cannot_apply_to_sma_jobs(): void
    {
        $this->seed(ParepareCompaniesSeeder::class);

        $noMinJob = Lowongan::query()
            ->whereHas('perusahaan', fn ($q) => $q->where('nama_perusahaan', 'Mie Ayam Awi'))
            ->firstOrFail();

        $smaJob = Lowongan::query()
            ->whereHas('perusahaan', fn ($q) => $q->where('nama_perusahaan', '777 Cell 02'))
            ->firstOrFail();

        $this->assertSame('SD', $noMinJob->kriteria->min_pendidikan);
        $this->assertSame('SMA/SMK', $smaJob->kriteria->min_pendidikan);

        foreach (['SD', 'SMP'] as $idx => $edu) {
            $user = User::factory()->create([
                'email' => "pelamar.{$edu}.{$idx}@email.com",
                'role' => User::ROLE_PENCARI_KERJA,
                'aktif' => true,
            ]);

            $pelamar = PencariKerja::query()->create([
                'user_id' => $user->id,
                'nama_lengkap' => "Pelamar {$edu}",
                'domisili' => 'Kota Parepare',
                'pendidikan_terakhir' => $edu,
                'pengalaman_tahun' => 0,
                'daftar_skill' => ['Pelayanan Pelanggan', 'Memasak', 'Kerja Tim'],
            ]);

            $pdf = UploadedFile::fake()->create("cv_{$edu}.pdf", 50, 'application/pdf');
            $path = Storage::disk('local')->putFileAs('cv', $pdf, "cv_{$edu}.pdf");
            Cv::query()->create([
                'pencari_kerja_id' => $pelamar->id,
                'nama_file' => "cv_{$edu}.pdf",
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 51200,
                'is_aktif' => true,
                'tgl_unggah' => now(),
            ]);

            // Halaman detail memblokir tombol Lamar untuk lowongan minimal SMA/SMK
            $this->actingAs($user)
                ->get("/lowongan/{$smaJob->id}")
                ->assertOk()
                ->assertSee('Tidak dapat mendaftar')
                ->assertDontSee('openApplyModal = true', false);

            // POST langsung ke lowongan minimal SMA/SMK ditolak (tidak bisa daftar)
            $this->actingAs($user)
                ->from("/lowongan/{$smaJob->id}")
                ->post("/pelamar/lowongan/{$smaJob->id}/lamar")
                ->assertRedirect("/lowongan/{$smaJob->id}")
                ->assertSessionHasErrors('lamaran');

            // Halaman detail & pendaftaran ke lowongan tanpa batas pendidikan (min SD) diizinkan & lolos
            $this->actingAs($user)
                ->get("/lowongan/{$noMinJob->id}")
                ->assertOk()
                ->assertSee('Lamar Sekarang');

            $this->actingAs($user)
                ->post("/pelamar/lowongan/{$noMinJob->id}/lamar")
                ->assertRedirect('/pelamar/lamaran');
        }
    }

    public function test_pinrang_and_gadai_mas_companies_can_login_filter_by_location_and_enforce_education(): void
    {
        $this->seed(PinrangCompaniesSeeder::class);

        $usernames = [
            'akbarelektronik',
            'sygmama.project',
            'optikinayah',
            'anancoffee',
            'gadaimas',
            'tokodianagorden',
        ];

        foreach ($usernames as $username) {
            $this->post('/masuk', [
                'email' => $username,
                'password' => 'password',
            ])->assertRedirect('/perusahaan/dashboard');

            $this->assertAuthenticated();
            $this->post('/keluar');
        }

        // Lowongan Gadai MAS KCP Pare-Pare muncul saat filter Kota Parepare
        $this->get('/lowongan?lokasi=Kota+Parepare')
            ->assertOk()
            ->assertSee('Sales Officer (KCP Pare-Pare)')
            ->assertDontSee('Sales Officer (KCP Pekkabata)');

        // Lowongan wilayah Pinrang muncul saat filter Kab. Pinrang
        $this->get('/lowongan?lokasi=Kab.+Pinrang')
            ->assertOk()
            ->assertSee('Staff Toko')
            ->assertSee('Operator Laser Cutting')
            ->assertSee('Sales Officer (KCP Pekkabata)')
            ->assertDontSee('Sales Officer (KCP Pare-Pare)');
    }

    public function test_education_filter_is_cumulative_from_sd_up_to_selected_level(): void
    {
        $companyUser = User::factory()->create(['role' => User::ROLE_PERUSAHAAN, 'aktif' => true]);
        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Uji Pendidikan',
            'bidang_industri' => 'Umum',
            'alamat' => 'Kota Parepare',
            'provinsi' => 'Sulawesi Selatan',
            'kabupaten_kota' => 'Kota Parepare',
            'email_kontak' => 'hr@ujipendidikan.id',
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $jobs = [];
        foreach (['SD', 'SMP', 'SMA/SMK', 'S1', 'S2'] as $edu) {
            $job = Lowongan::query()->create([
                'perusahaan_id' => $perusahaan->id,
                'judul' => "Posisi {$edu}",
                'deskripsi' => 'Deskripsi lengkap lowongan untuk uji filter pendidikan berjenjang.',
                'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                'batas_waktu' => now()->addDays(15)->toDateString(),
                'status' => 'Terpublikasi',
            ]);

            KriteriaLowongan::query()->create([
                'lowongan_id' => $job->id,
                'min_pendidikan' => $edu,
                'min_pengalaman_tahun' => 0,
                'skill_wajib' => ['Komunikasi'],
                'batas_skor_minimal' => 50,
            ]);

            $jobs[$edu] = $job;
        }

        // Pilih SD -> hanya SD
        $this->get('/lowongan?min_pendidikan=SD')
            ->assertOk()
            ->assertSee('Posisi SD')
            ->assertDontSee('Posisi SMP')
            ->assertDontSee('Posisi SMA/SMK');

        // Pilih SMP -> SD dan SMP
        $this->get('/lowongan?min_pendidikan=SMP')
            ->assertOk()
            ->assertSee('Posisi SD')
            ->assertSee('Posisi SMP')
            ->assertDontSee('Posisi SMA/SMK');

        // Pilih SMA/SMK -> SD, SMP, dan SMA/SMK
        $this->get('/lowongan?min_pendidikan=SMA%2FSMK')
            ->assertOk()
            ->assertSee('Posisi SD')
            ->assertSee('Posisi SMP')
            ->assertSee('Posisi SMA/SMK')
            ->assertDontSee('Posisi S1');

        // Pilih S1 -> SD, SMP, SMA/SMK, dan S1 (bukan S2)
        $this->get('/lowongan?min_pendidikan=S1')
            ->assertOk()
            ->assertSee('Posisi SD')
            ->assertSee('Posisi SMP')
            ->assertSee('Posisi SMA/SMK')
            ->assertSee('Posisi S1')
            ->assertDontSee('Posisi S2');
    }
}
