<?php

namespace Tests\Feature;

use App\Models\DokumenPerusahaan;
use App\Models\KriteriaLowongan;
use App\Models\Lowongan;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3APublicAndPelamarUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_public_and_auth_pages_render_correctly_with_real_database_data(): void
    {
        $publishedJob = $this->createJob([
            'judul' => 'Backend Engineer (Go)',
            'lokasi_kerja' => 'Jakarta Selatan (Hybrid)',
            'status' => 'Terpublikasi',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75.00,
        ]);

        $draftJob = $this->createJob([
            'judul' => 'Rahasia Draft Internal',
            'status' => 'Draft',
        ]);

        // 1. Landing Page (GET /)
        $this->get('/')
            ->assertOk()
            ->assertSee('Lamar Kerja Langsung,')
            ->assertSee('Lowongan Terbaru dengan Screening Otomatis')
            ->assertSee('Backend Engineer (Go)')
            ->assertDontSee('Rahasia Draft Internal');

        // 2. Halaman Masuk & Daftar
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Masuk ke JobTrust')
            ->assertSee('Daftar sekarang');

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar Akun JobTrust')
            ->assertSee('Pencari Kerja')
            ->assertSee('Perusahaan');

        // 3. Cari Lowongan (GET /lowongan) dengan filter sebagai guest (tanpa Skor Min.)
        $this->get('/lowongan?q=Backend&lokasi=Jakarta&min_pendidikan=S1')
            ->assertOk()
            ->assertSee('Backend Engineer (Go)')
            ->assertSee('Min. S1')
            ->assertSee('PostgreSQL')
            ->assertDontSee('Skor Min.')
            ->assertDontSee('Rahasia Draft Internal');

        // 4. Detail Lowongan (GET /lowongan/{lowongan}) untuk guest
        $this->get("/lowongan/{$publishedJob->id}")
            ->assertOk()
            ->assertSee('Backend Engineer (Go)')
            ->assertSee('Persyaratan Wajib')
            ->assertSee('Perusahaan Terverifikasi')
            ->assertSee('Masuk untuk Melamar');

        // Draft tidak terlihat oleh guest
        $this->get("/lowongan/{$draftJob->id}")->assertNotFound();
    }

    public function test_pelamar_portal_pages_and_end_to_end_browser_application_flow_work(): void
    {
        $job = $this->createJob([
            'judul' => 'Backend Engineer (Go)',
            'lokasi_kerja' => 'Jakarta Selatan',
            'status' => 'Terpublikasi',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 2,
            'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
            'batas_skor_minimal' => 75.00,
        ]);

        [$pelamarUser] = $this->createPelamar([
            'nama_lengkap' => 'Budi Santoso',
            'domisili' => 'Bandung',
            'pendidikan_terakhir' => 'D3',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['PHP'],
        ]);

        // Dashboard Pelamar & Profil & CV render 200
        $this->actingAs($pelamarUser)
            ->get('/pelamar/dashboard')
            ->assertOk()
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Lamaran Terbaru');

        $this->actingAs($pelamarUser)
            ->get('/pelamar/profil')
            ->assertOk()
            ->assertSee('Data Diri')
            ->assertSee('CV Saya')
            ->assertSee('Budi Santoso');

        // Update profil melalui form browser (PUT /pelamar/profil)
        $this->actingAs($pelamarUser)
            ->from('/pelamar/profil')
            ->put('/pelamar/profil', [
                'nama_lengkap' => 'Budi Santoso',
                'no_telp' => '081234567890',
                'domisili' => 'Jakarta Selatan',
                'pendidikan_terakhir' => 'S1',
                'pengalaman_tahun' => 3,
                'daftar_skill' => ['Go', 'PostgreSQL', 'REST API', 'Docker'],
            ])
            ->assertRedirect('/pelamar/profil')
            ->assertSessionHas('success');

        // Unggah CV PDF melalui form browser (POST /pelamar/cv)
        $this->actingAs($pelamarUser)
            ->from('/pelamar/profil')
            ->post('/pelamar/cv', [
                'file' => UploadedFile::fake()->create('CV_Budi_Santoso.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect('/pelamar/profil')
            ->assertSessionHas('success');

        // Detail lowongan untuk Pelamar menampilkan modal Kirim Lamaran & CV terunggah
        $this->actingAs($pelamarUser)
            ->get("/lowongan/{$job->id}")
            ->assertOk()
            ->assertSee('Lamar Sekarang')
            ->assertSee('Laporkan Lowongan')
            ->assertSee('CV_Budi_Santoso.pdf')
            ->assertSee('Kecocokan 100%');

        // Kirim lamaran melalui form browser -> redirect ke /pelamar/lamaran
        $applyResponse = $this->actingAs($pelamarUser)
            ->post("/pelamar/lowongan/{$job->id}/lamar", [
                'surat_pengantar' => 'Saya berpengalaman membangun REST API dengan Go.',
            ]);

        $applyResponse->assertRedirect('/pelamar/lamaran')
            ->assertSessionHas('success')
            ->assertSessionHas('lamaran_id');

        // Halaman Lamaran Saya & Dashboard Pelamar menampilkan hasil Lolos Screening & 100%
        $this->actingAs($pelamarUser)
            ->get('/pelamar/lamaran')
            ->assertOk()
            ->assertSee('Riwayat Lamaran')
            ->assertSee('Backend Engineer (Go)')
            ->assertSee('Lolos Screening')
            ->assertSee('100%')
            ->assertSee('CV_Budi_Santoso.pdf');

        $this->actingAs($pelamarUser)
            ->get('/pelamar/dashboard')
            ->assertOk()
            ->assertSee('Backend Engineer (Go)')
            ->assertSee('Lolos Screening')
            ->assertSee('100%');
    }

    public function test_rejected_pelamar_sees_detailed_rejection_reason_and_status_filter_on_lamaran_page(): void
    {
        $job = $this->createJob([
            'judul' => 'Senior Go Architect',
            'lokasi_kerja' => 'Jakarta Selatan',
            'status' => 'Terpublikasi',
            'min_pendidikan' => 'S1',
            'min_pengalaman_tahun' => 4,
            'skill_wajib' => ['Go', 'Kubernetes', 'gRPC'],
            'batas_skor_minimal' => 80.00,
        ]);

        [$pelamarUser] = $this->createPelamar([
            'nama_lengkap' => 'Rina Putri',
            'domisili' => 'Medan',
            'pendidikan_terakhir' => 'D3',
            'pengalaman_tahun' => 1,
            'daftar_skill' => ['HTML'],
        ]);

        $this->actingAs($pelamarUser)->post('/pelamar/cv', [
            'file' => UploadedFile::fake()->create('CV_Rina.pdf', 90, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($pelamarUser)
            ->post("/pelamar/lowongan/{$job->id}/lamar")
            ->assertRedirect('/pelamar/lamaran');

        // Halaman Lamaran Saya menampilkan status Ditolak Otomatis + alasan penolakan rinci (FR-17)
        $this->actingAs($pelamarUser)
            ->get('/pelamar/lamaran?status=Ditolak+Otomatis')
            ->assertOk()
            ->assertSee('Senior Go Architect')
            ->assertSee('Ditolak Otomatis')
            ->assertSee('Alasan Penolakan')
            ->assertSee('Pendidikan terakhir')
            ->assertSee('Pengalaman kerja')
            ->assertSee('Kubernetes');

        // Filter ke Lolos Screening menampilkan tabel kosong (meski notifikasi topbar tetap mencatat riwayat)
        $this->actingAs($pelamarUser)
            ->get('/pelamar/lamaran?status=Lolos+Screening')
            ->assertOk()
            ->assertSee('Belum ada riwayat lamaran pada filter ini')
            ->assertViewHas('lamarans', fn ($rows) => $rows->isEmpty());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createJob(array $overrides = []): Lowongan
    {
        $companyUser = User::factory()->create([
            'role' => User::ROLE_PERUSAHAAN,
            'aktif' => true,
        ]);

        $perusahaan = Perusahaan::query()->create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => $overrides['nama_perusahaan'] ?? 'PT Teknologi Nusantara',
            'bidang_industri' => 'Teknologi Informasi',
            'alamat' => 'Jl. Sudirman Kav. 52, Jakarta Selatan',
            'email_kontak' => $companyUser->email,
            'status_verifikasi' => 'Terverifikasi',
        ]);

        $docPath = 'legalitas/nib_'.uniqid('', true).'.pdf';
        Storage::disk('local')->put($docPath, "%PDF-1.4\nNIB\n%%EOF");
        DokumenPerusahaan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'jenis_dokumen' => 'NIB',
            'nama_file' => 'NIB.pdf',
            'file_path' => $docPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 24,
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'judul' => $overrides['judul'] ?? 'Backend Engineer (Go)',
            'deskripsi' => 'Membangun layanan backend berbasis Go dan PostgreSQL yang andal, cepat, dan aman.',
            'lokasi_kerja' => $overrides['lokasi_kerja'] ?? 'Jakarta Selatan',
            'batas_waktu' => now()->addDays(25)->toDateString(),
            'status' => $overrides['status'] ?? 'Terpublikasi',
        ]);

        KriteriaLowongan::query()->create([
            'lowongan_id' => $lowongan->id,
            'min_pendidikan' => $overrides['min_pendidikan'] ?? 'S1',
            'min_pengalaman_tahun' => $overrides['min_pengalaman_tahun'] ?? 2,
            'skill_wajib' => $overrides['skill_wajib'] ?? ['Go', 'PostgreSQL'],
            'batas_skor_minimal' => $overrides['batas_skor_minimal'] ?? 75.00,
        ]);

        return $lowongan->fresh(['perusahaan', 'kriteria']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: PencariKerja}
     */
    private function createPelamar(array $overrides = []): array
    {
        $user = User::factory()->create([
            'name' => $overrides['nama_lengkap'] ?? 'Budi Santoso',
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $pelamar = PencariKerja::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $overrides['nama_lengkap'] ?? 'Budi Santoso',
            'no_telp' => '081234567890',
            'domisili' => $overrides['domisili'] ?? 'Jakarta Selatan',
            'pendidikan_terakhir' => $overrides['pendidikan_terakhir'] ?? 'S1',
            'pengalaman_tahun' => $overrides['pengalaman_tahun'] ?? 3,
            'daftar_skill' => $overrides['daftar_skill'] ?? ['Go', 'PostgreSQL', 'REST API'],
        ]);

        return [$user->fresh('pencariKerja'), $pelamar];
    }
}
