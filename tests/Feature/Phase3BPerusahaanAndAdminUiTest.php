<?php

namespace Tests\Feature;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\KriteriaLowongan;
use App\Models\LaporanPengaduan;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AutoScreeningService;
use App\Services\JobVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3BPerusahaanAndAdminUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_perusahaan_portal_pages_and_browser_workflows_work(): void
    {
        [$companyUser, $company] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);
        [$otherCompanyUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: true);

        // 1. Dashboard, Lowongan Saya, Buat Lowongan, Profil Perusahaan render 200
        $this->actingAs($companyUser)
            ->get('/perusahaan/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Perusahaan')
            ->assertSee('Pelamar per Lowongan')
            ->assertSee('Daftar Lowongan');

        $this->actingAs($companyUser)
            ->get('/perusahaan/lowongan')
            ->assertOk()
            ->assertSee('Lowongan Saya');

        $this->actingAs($companyUser)
            ->get('/perusahaan/lowongan/buat')
            ->assertOk()
            ->assertSee('Buat Lowongan Baru')
            ->assertSee('Kriteria Wajib (Auto-Screening)')
            ->assertSee('Simpan Draft');

        $this->actingAs($companyUser)
            ->get('/perusahaan/profil')
            ->assertOk()
            ->assertSee('Profil Perusahaan')
            ->assertSee('Dokumen Legalitas')
            ->assertSee('Terverifikasi');

        // 2. Browser form: buat lowongan + kriteria -> Menunggu verifikasi Admin
        $this->actingAs($companyUser)
            ->post('/perusahaan/lowongan', [
                'judul' => 'Backend Engineer (Go)',
                'deskripsi' => 'Membangun layanan microservices berbasis Go dan PostgreSQL dengan standar keamanan tinggi.',
                'lokasi_kerja' => 'Jakarta Selatan (Hybrid)',
                'batas_waktu' => now()->addDays(25)->toDateString(),
                'min_pendidikan' => 'S1',
                'min_pengalaman_tahun' => 2,
                'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
                'batas_skor_minimal' => 75,
                'simpan_draft' => 0,
            ])
            ->assertRedirect('/perusahaan/lowongan')
            ->assertSessionHas('success');

        $lowongan = Lowongan::query()->where('judul', 'Backend Engineer (Go)')->firstOrFail();
        $this->assertSame('Menunggu', $lowongan->status);
        $lowongan->update(['status' => 'Terpublikasi']);

        // Edit lowongan: 200 untuk pemilik, 403 untuk perusahaan lain
        $this->actingAs($companyUser)
            ->get("/perusahaan/lowongan/{$lowongan->id}/edit")
            ->assertOk()
            ->assertSee('Edit Lowongan')
            ->assertSee('Backend Engineer (Go)');

        $this->actingAs($otherCompanyUser)
            ->get("/perusahaan/lowongan/{$lowongan->id}/edit")
            ->assertForbidden();

        // 3. Siapkan 1 kandidat Lolos Screening & 1 kandidat Ditolak Otomatis
        $screeningService = app(AutoScreeningService::class);
        [$pelamarLolos, $cvLolos] = $this->createPelamarWithCv([
            'nama_lengkap' => 'Budi Santoso',
            'domisili' => 'Jakarta Selatan',
            'pendidikan_terakhir' => 'S1',
            'pengalaman_tahun' => 3,
            'daftar_skill' => ['Go', 'PostgreSQL', 'REST API'],
        ]);
        [$pelamarDitolak, $cvDitolak] = $this->createPelamarWithCv([
            'nama_lengkap' => 'Kandidat Tidak Lolos',
            'domisili' => 'Medan',
            'pendidikan_terakhir' => 'SMA/SMK',
            'pengalaman_tahun' => 0,
            'daftar_skill' => ['Excel'],
        ]);

        $lamaranLolos = $screeningService->screen($lowongan, $pelamarLolos, $cvLolos, 'Siap bergabung segera.');
        $screeningService->screen($lowongan, $pelamarDitolak, $cvDitolak);

        // Halaman Kandidat hanya tampilkan yang lolos screening
        $this->actingAs($companyUser)
            ->get('/perusahaan/kandidat')
            ->assertOk()
            ->assertSee('Kandidat Lolos Screening')
            ->assertSee('Budi Santoso')
            ->assertSee('Unduh CV')
            ->assertDontSee('Kandidat Tidak Lolos');

        // Keputusan kandidat via form browser -> Wawancara
        $this->actingAs($companyUser)
            ->from('/perusahaan/kandidat')
            ->patch("/perusahaan/lamaran/{$lamaranLolos->id}/keputusan", [
                'status' => 'Wawancara',
            ])
            ->assertRedirect('/perusahaan/kandidat')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lamarans', [
            'id' => $lamaranLolos->id,
            'status' => 'Wawancara',
        ]);

        // Unggah dokumen legalitas tambahan melalui browser
        $this->actingAs($companyUser)
            ->from('/perusahaan/profil')
            ->post('/perusahaan/legalitas', [
                'jenis_dokumen' => 'NPWP',
                'file' => UploadedFile::fake()->create('NPWP_Perusahaan.pdf', 80, 'application/pdf'),
            ])
            ->assertRedirect('/perusahaan/profil')
            ->assertSessionHas('success');

        $this->assertSame(2, $company->dokumenPerusahaans()->count());
    }

    public function test_admin_portal_pages_and_browser_workflows_work(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin JobTrust',
            'email' => 'admin@jobtrust.id',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        [$companyUser, $company] = $this->createPerusahaan('Menunggu', withLegalitas: true);
        [$pelamar] = $this->createPelamarWithCv(['nama_lengkap' => 'Pelamar Uji']);

        // Buat lowongan yang gagal verifikasi otomatis (perusahaan belum terverifikasi -> Ditinjau Admin)
        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'judul' => 'Junior QA Tester',
            'deskripsi' => 'Melakukan pengujian fungsional dan otomatisasi perangkat lunak secara sistematis.',
            'lokasi_kerja' => 'Bandung',
            'batas_waktu' => now()->addDays(20)->toDateString(),
            'status' => 'Menunggu',
        ]);
        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => 'D3',
            'min_pengalaman_tahun' => 1,
            'skill_wajib' => ['QA Testing'],
            'batas_skor_minimal' => 70,
        ]);
        app(JobVerificationService::class)->verifyAutomatically($lowongan);

        // Buat laporan pengaduan
        $laporan = LaporanPengaduan::query()->create([
            'lowongan_id' => $lowongan->id,
            'pencari_kerja_id' => $pelamar->id,
            'alasan' => 'Indikasi pungutan biaya administrasi saat proses panggilan.',
            'status' => 'Menunggu',
            'tanggal' => now(),
        ]);

        // 1. Seluruh 5 halaman Admin render 200 OK dengan data real
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('border-[#103080]')
            ->assertSee('Dashboard Platform')
            ->assertSee('Aktivitas Terbaru')
            ->assertSee('Buka Kelola Lowongan');

        $this->actingAs($admin)
            ->get('/admin/akun')
            ->assertOk()
            ->assertSee('Kelola Akun')
            ->assertSee($companyUser->email);

        $this->actingAs($admin)
            ->get('/admin/verifikasi-lowongan')
            ->assertOk()
            ->assertSee('Kelola Lowongan')
            ->assertSee('Antrean Tinjau')
            ->assertSee('Kelola Semua Lowongan')
            ->assertSee('Junior QA Tester')
            ->assertSee('Setujui');

        $this->actingAs($admin)
            ->get('/admin/pengaduan')
            ->assertOk()
            ->assertSee('Laporan Pengaduan')
            ->assertSee("#LP-{$laporan->id}")
            ->assertSee('Junior QA Tester');

        $this->actingAs($admin)
            ->get('/admin/log-sistem')
            ->assertOk()
            ->assertSee('Log Sistem')
            ->assertSee('Audit Trail')
            ->assertSee('Junior QA Tester');

        // 2. Browser workflow Admin: verifikasi perusahaan, tinjau manual lowongan, tindak pengaduan, toggle akun
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->patch("/admin/perusahaan/{$company->id}/verifikasi", [
                'status_verifikasi' => 'Terverifikasi',
            ])
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('perusahaans', ['id' => $company->id, 'status_verifikasi' => 'Terverifikasi']);

        $this->actingAs($admin)
            ->from('/admin/verifikasi-lowongan')
            ->patch("/admin/lowongan/{$lowongan->id}/tinjau", [
                'hasil' => 'Terpublikasi',
                'catatan' => 'Dokumen NIB telah terverifikasi.',
            ])
            ->assertRedirect('/admin/verifikasi-lowongan')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('lowongans', ['id' => $lowongan->id, 'status' => 'Terpublikasi']);

        $this->actingAs($admin)
            ->from('/admin/pengaduan')
            ->patch("/admin/pengaduan/{$laporan->id}", [
                'aksi' => 'nonaktifkan',
            ])
            ->assertRedirect('/admin/pengaduan')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan_pengaduans', ['id' => $laporan->id, 'status' => 'Selesai']);
        $this->assertDatabaseHas('users', ['id' => $companyUser->id, 'aktif' => false]);
        $this->assertDatabaseHas('lowongans', ['id' => $lowongan->id, 'status' => 'Ditutup']);

        // Toggle aktifkan kembali akun perusahaan
        $this->actingAs($admin)
            ->from('/admin/akun')
            ->patch("/admin/akun/{$companyUser->id}/toggle-aktif")
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $companyUser->id, 'aktif' => true]);
    }

    public function test_cross_role_access_to_all_phase_3b_ui_routes_returns_403_forbidden(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'aktif' => true]);
        [$companyUser] = $this->createPerusahaan('Terverifikasi', withLegalitas: false);
        $pelamarUser = User::factory()->create(['role' => User::ROLE_PENCARI_KERJA, 'aktif' => true]);

        $perusahaanRoutes = [
            '/perusahaan/dashboard',
            '/perusahaan/lowongan',
            '/perusahaan/lowongan/buat',
            '/perusahaan/kandidat',
            '/perusahaan/profil',
        ];

        $adminRoutes = [
            '/admin/dashboard',
            '/admin/akun',
            '/admin/verifikasi-lowongan',
            '/admin/pengaduan',
            '/admin/log-sistem',
        ];

        // Pelamar ditolak 403 di seluruh route Perusahaan & Admin
        foreach (array_merge($perusahaanRoutes, $adminRoutes) as $uri) {
            $this->actingAs($pelamarUser)->get($uri)->assertForbidden();
        }

        // Perusahaan ditolak 403 di seluruh route Admin & Pelamar
        foreach (array_merge($adminRoutes, ['/pelamar/dashboard', '/pelamar/profil', '/pelamar/lamaran']) as $uri) {
            $this->actingAs($companyUser)->get($uri)->assertForbidden();
        }

        // Admin ditolak 403 di seluruh route Perusahaan & Pelamar
        foreach (array_merge($perusahaanRoutes, ['/pelamar/dashboard', '/pelamar/profil', '/pelamar/lamaran']) as $uri) {
            $this->actingAs($admin)->get($uri)->assertForbidden();
        }
    }

    /**
     * @return array{0: User, 1: Perusahaan}
     */
    private function createPerusahaan(string $statusVerifikasi = 'Terverifikasi', bool $withLegalitas = true): array
    {
        $user = User::factory()->create([
            'name' => 'PT Teknologi Nusantara',
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jl. Sudirman Kav. 52, Jakarta Selatan',
            'email_kontak' => $user->email,
            'status_verifikasi' => $statusVerifikasi,
        ]);

        if ($withLegalitas) {
            $path = 'legalitas/nib_'.uniqid('', true).'.pdf';
            Storage::disk('local')->put($path, "%PDF-1.4\nNIB\n%%EOF");
            DokumenPerusahaan::query()->create([
                'perusahaan_id' => $perusahaan->id,
                'jenis_dokumen' => 'NIB',
                'nama_file' => 'NIB_PT_Teknologi.pdf',
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 24,
            ]);
        }

        return [$user->fresh('perusahaan'), $perusahaan->fresh('dokumenPerusahaans')];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: PencariKerja, 1: Cv}
     */
    private function createPelamarWithCv(array $overrides = []): array
    {
        $user = User::factory()->create([
            'name' => $overrides['nama_lengkap'] ?? 'Pelamar Demo',
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $pelamar = PencariKerja::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $overrides['nama_lengkap'] ?? 'Pelamar Demo',
            'no_telp' => '081234567890',
            'domisili' => $overrides['domisili'] ?? 'Jakarta Selatan',
            'pendidikan_terakhir' => $overrides['pendidikan_terakhir'] ?? 'S1',
            'pengalaman_tahun' => $overrides['pengalaman_tahun'] ?? 3,
            'daftar_skill' => $overrides['daftar_skill'] ?? ['Go', 'PostgreSQL', 'REST API'],
        ]);

        $path = 'cv/cv_'.uniqid('', true).'.pdf';
        $content = "%PDF-1.4\nDummy CV\n%%EOF";
        Storage::disk('local')->put($path, $content);

        $cv = Cv::query()->create([
            'pencari_kerja_id' => $pelamar->id,
            'nama_file' => 'CV_Pelamar.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen($content),
            'ringkasan_teks' => 'Backend engineer berpengalaman 3 tahun.',
            'is_aktif' => true,
            'tgl_unggah' => now(),
        ]);

        return [$pelamar->fresh('user'), $cv];
    }
}
