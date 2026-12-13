<?php

namespace Database\Seeders;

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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Admin Platform
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@jobtrust.id'],
            [
                'name' => 'Admin JobTrust',
                'username' => 'admin123',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'aktif' => true,
                'email_verified_at' => now(),
            ],
        );

        // 2. Perusahaan 1 (Terverifikasi — Makassar, Sulawesi Selatan)
        $userPerusahaan1 = User::query()->updateOrCreate(
            ['email' => 'hr@teknologinusantara.id'],
            [
                'name' => 'PT Teknologi Nusantara',
                'password' => $password,
                'role' => User::ROLE_PERUSAHAAN,
                'aktif' => true,
                'email_verified_at' => now(),
            ],
        );

        $logoPerusahaan1 = $this->seedLogoPng('logos/pt_teknologi_nusantara.png', 16, 48, 128);
        $perusahaan1 = Perusahaan::query()->updateOrCreate(
            ['user_id' => $userPerusahaan1->id],
            [
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'PT Teknologi Nusantara',
                'nama_pic' => 'Andi Pratama',
                'jabatan_pic' => 'HR Manager',
                'bidang_industri' => 'Teknologi Informasi',
                'skala_perusahaan' => 'Besar (100+ karyawan)',
                'deskripsi_perusahaan' => 'Perusahaan pengembang perangkat lunak, sistem cloud, dan layanan integrasi digital yang berbasis di Makassar untuk kawasan Indonesia Timur.',
                'website_url' => 'https://teknologinusantara.id',
                'media_sosial' => null,
                'alamat' => 'Jl. AP Pettarani No. 18, Kec. Panakkukang, Kota Makassar',
                'provinsi' => 'Sulawesi Selatan',
                'kabupaten_kota' => 'Kota Makassar',
                'google_maps_url' => 'https://maps.google.com/?q=Jalan+AP+Pettarani+Makassar',
                'bentuk_badan_usaha' => 'PT',
                'nib' => '9120102345678',
                'npwp' => '0123456789012345',
                'pakta_integritas_disetujui' => true,
                'email_kontak' => 'hr@teknologinusantara.id',
                'no_whatsapp' => '081241001122',
                'logo_path' => $logoPerusahaan1,
                'status_verifikasi' => 'Terverifikasi',
            ],
        );

        DokumenPerusahaan::query()
            ->where('perusahaan_id', $perusahaan1->id)
            ->whereIn('file_path', [
                'legalitas/nib_pt_teknologi_nusantara.pdf',
                'legalitas/npwp_pt_teknologi_nusantara.pdf',
            ])
            ->delete();

        $this->seedPrivateLegalitas(
            $perusahaan1,
            'SK_KEMENKUMHAM',
            'legalitas/sk_kemenkumham_pt_teknologi_nusantara.pdf',
            'SK_Kemenkumham_PT_Teknologi_Nusantara.pdf',
            'SK Kemenkumham & NIB 9120102345678 - PT Teknologi Nusantara',
        );
        $this->seedPrivateLegalitas(
            $perusahaan1,
            'ID_CARD_HRD',
            'legalitas/id_hrd_pt_teknologi_nusantara.pdf',
            'ID_Card_HRD_Andi_Pratama.pdf',
            'Surat Tugas & ID Card HR Manager Andi Pratama - PT Teknologi Nusantara',
        );

        // 3. Perusahaan 2 (Menunggu Verifikasi — Parepare, Sulawesi Selatan)
        $userPerusahaan2 = User::query()->updateOrCreate(
            ['email' => 'hr@berkahmandiri.id'],
            [
                'name' => 'CV Berkah Mandiri',
                'password' => $password,
                'role' => User::ROLE_PERUSAHAAN,
                'aktif' => true,
                'email_verified_at' => now(),
            ],
        );

        $logoPerusahaan2 = $this->seedLogoPng('logos/cv_berkah_mandiri.png', 0, 96, 208);
        $perusahaan2 = Perusahaan::query()->updateOrCreate(
            ['user_id' => $userPerusahaan2->id],
            [
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'CV Berkah Mandiri',
                'nama_pic' => 'Rahmat Hidayat',
                'jabatan_pic' => 'Recruiter',
                'bidang_industri' => 'Perdagangan & Distribusi',
                'skala_perusahaan' => '11-50 Karyawan',
                'deskripsi_perusahaan' => 'Distributor logistik dan kebutuhan ritel lintas kabupaten di jalur Ajatappareng dan Sulawesi Selatan bagian tengah.',
                'website_url' => null,
                'media_sosial' => null,
                'alamat' => 'Jl. Bau Massepe No. 88, Kec. Ujung, Kota Parepare',
                'provinsi' => 'Sulawesi Selatan',
                'kabupaten_kota' => 'Kota Parepare',
                'google_maps_url' => 'https://maps.google.com/?q=Jalan+Bau+Massepe+Parepare',
                'bentuk_badan_usaha' => 'CV',
                'nib' => '9120203456789',
                'npwp' => '0234567890123456',
                'pakta_integritas_disetujui' => true,
                'email_kontak' => 'hr@berkahmandiri.id',
                'no_whatsapp' => '081355002233',
                'logo_path' => $logoPerusahaan2,
                'status_verifikasi' => 'Menunggu',
            ],
        );

        $this->seedPrivateLegalitas(
            $perusahaan2,
            'SK_KEMENKUMHAM',
            'legalitas/sk_kemenkumham_cv_berkah_mandiri.pdf',
            'SK_CV_Berkah_Mandiri.pdf',
            'NIB 9120203456789 & Akta Pendirian CV Berkah Mandiri',
        );
        $this->seedPrivateLegalitas(
            $perusahaan2,
            'ID_CARD_HRD',
            'legalitas/id_hrd_cv_berkah_mandiri.pdf',
            'ID_Card_HRD_Rahmat_Hidayat.pdf',
            'ID Card Recruiter Rahmat Hidayat - CV Berkah Mandiri',
        );

        // 4. UMKM 1 (Terverifikasi — Kopi Mattirotasi Parepare)
        $userUmkm1 = User::query()->updateOrCreate(
            ['email' => 'owner@kopimattirotasi.id'],
            [
                'name' => 'Kopi Mattirotasi Parepare',
                'password' => $password,
                'role' => User::ROLE_PERUSAHAAN,
                'aktif' => true,
                'email_verified_at' => now(),
            ],
        );

        $logoUmkm1 = $this->seedLogoPng('logos/kopi_mattirotasi.png', 180, 83, 9);
        $umkm1 = Perusahaan::query()->updateOrCreate(
            ['user_id' => $userUmkm1->id],
            [
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Kopi Mattirotasi Parepare',
                'nama_pic' => 'Hendra Wijaya',
                'jabatan_pic' => 'Pemilik Usaha (Owner)',
                'bidang_industri' => 'Kuliner / F&B',
                'skala_perusahaan' => 'UMKM / Perorangan',
                'deskripsi_perusahaan' => 'Kedai kopi tepi pantai khas Parepare yang menyajikan racikan espresso, kopi susu gula aren, dan roti panggang setiap hari pukul 08:00-23:00 WITA.',
                'website_url' => null,
                'media_sosial' => '@kopimattirotasi',
                'alamat' => 'Jl. Mattirotasi No. 45, Kec. Bacukiki Barat, Kota Parepare',
                'provinsi' => 'Sulawesi Selatan',
                'kabupaten_kota' => 'Kota Parepare',
                'google_maps_url' => 'https://maps.google.com/?q=Pantai+Mattirotasi+Parepare',
                'bentuk_badan_usaha' => 'Usaha Perorangan / UMKM',
                'nib' => '9120304567890',
                'npwp' => null,
                'pakta_integritas_disetujui' => true,
                'email_kontak' => 'owner@kopimattirotasi.id',
                'no_whatsapp' => '085242003344',
                'logo_path' => $logoUmkm1,
                'status_verifikasi' => 'Terverifikasi',
            ],
        );

        $this->seedPrivateLegalitas(
            $umkm1,
            'KTP_OWNER',
            'legalitas/ktp_owner_kopi_mattirotasi.pdf',
            'KTP_Owner_Hendra_Wijaya.pdf',
            'Dokumen Identitas Pemilik UMKM Hendra Wijaya - Kopi Mattirotasi Parepare',
        );
        $this->seedPrivateLegalitas(
            $umkm1,
            'BUKTI_USAHA',
            'legalitas/bukti_usaha_kopi_mattirotasi.pdf',
            'Bukti_Tempat_Usaha_Kopi_Mattirotasi.pdf',
            'Bukti Tempat Usaha & SKU Kopi Mattirotasi Parepare',
        );

        // 5. UMKM 2 (Menunggu Verifikasi — Bengkel Maju Jaya Pinrang)
        $userUmkm2 = User::query()->updateOrCreate(
            ['email' => 'owner@bengkelmajujaya.id'],
            [
                'name' => 'Bengkel Maju Jaya Pinrang',
                'password' => $password,
                'role' => User::ROLE_PERUSAHAAN,
                'aktif' => true,
                'email_verified_at' => now(),
            ],
        );

        $logoUmkm2 = $this->seedLogoPng('logos/bengkel_maju_jaya.png', 29, 78, 216);
        $umkm2 = Perusahaan::query()->updateOrCreate(
            ['user_id' => $userUmkm2->id],
            [
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Bengkel Maju Jaya Pinrang',
                'nama_pic' => 'Sulaiman',
                'jabatan_pic' => 'Pemilik Usaha (Owner)',
                'bidang_industri' => 'Jasa & Bengkel',
                'skala_perusahaan' => 'UMKM / Perorangan',
                'deskripsi_perusahaan' => 'Bengkel servis rutin, ganti oli, dan kelistrikan sepeda motor serta penjualan suku cadang resmi di pusat Kota Pinrang.',
                'website_url' => null,
                'media_sosial' => '@bengkelmajujaya.pinrang',
                'alamat' => 'Jl. Sultan Hasanuddin No. 21, Kec. Watang Sawitto, Kab. Pinrang',
                'provinsi' => 'Sulawesi Selatan',
                'kabupaten_kota' => 'Kab. Pinrang',
                'google_maps_url' => 'https://maps.google.com/?q=Watang+Sawitto+Pinrang',
                'bentuk_badan_usaha' => 'Usaha Perorangan / UMKM',
                'nib' => null,
                'npwp' => null,
                'pakta_integritas_disetujui' => true,
                'email_kontak' => 'owner@bengkelmajujaya.id',
                'no_whatsapp' => '085341004455',
                'logo_path' => $logoUmkm2,
                'status_verifikasi' => 'Menunggu',
            ],
        );

        $this->seedPrivateLegalitas(
            $umkm2,
            'KTP_OWNER',
            'legalitas/ktp_owner_bengkel_maju_jaya.pdf',
            'KTP_Owner_Sulaiman.pdf',
            'Dokumen Identitas Pemilik UMKM Sulaiman - Bengkel Maju Jaya Pinrang',
        );
        $this->seedPrivateLegalitas(
            $umkm2,
            'BUKTI_USAHA',
            'legalitas/bukti_usaha_bengkel_maju_jaya.pdf',
            'Bukti_Usaha_Bengkel_Maju_Jaya.pdf',
            'Foto Lokasi & Operasional Bengkel Maju Jaya Pinrang',
        );

        // 6. Pencari Kerja 1 (Aktif — Budi Santoso)
        $pelamar1 = $this->seedPelamar(
            email: 'budi.santoso@email.com',
            nama: 'Budi Santoso',
            passwordHash: $password,
            aktif: true,
            noTelp: '081234567890',
            domisili: 'Kota Makassar',
            pendidikan: 'S1',
            pengalamanTahun: 3,
            skills: ['Go', 'PostgreSQL', 'REST API', 'Docker', 'Git'],
            cvFilePath: 'cv/cv_budi_santoso.pdf',
            cvFileName: 'CV_Budi_Santoso.pdf',
            cvSummary: 'Backend Engineer berpengalaman 3 tahun di Makassar menggunakan Go, PostgreSQL, REST API, Docker, dan Git.',
            avatarPath: $this->seedPublicImage('avatars/budi_santoso.png', 29, 99, 237),
        );

        // 7. Pencari Kerja 2 (Nonaktif — uji NFR-01)
        $userNonaktif = User::query()->updateOrCreate(
            ['email' => 'nonaktif@email.com'],
            [
                'name' => 'Akun Nonaktif',
                'password' => $password,
                'role' => User::ROLE_PENCARI_KERJA,
                'aktif' => false,
                'email_verified_at' => now(),
            ],
        );

        PencariKerja::query()->updateOrCreate(
            ['user_id' => $userNonaktif->id],
            [
                'nama_lengkap' => 'Akun Nonaktif',
                'no_telp' => '081200000000',
                'domisili' => 'Kota Makassar',
                'pendidikan_terakhir' => 'D3',
                'pengalaman_tahun' => 1,
                'daftar_skill' => ['PHP'],
            ],
        );

        // 8. Pencari Kerja 3 (Aktif — Siti Rahma)
        [, $pelamar3, $cv3] = $this->seedPelamarWithCv(
            email: 'siti.rahma@email.com',
            nama: 'Siti Rahma',
            passwordHash: $password,
            noTelp: '081244556677',
            domisili: 'Kota Makassar',
            pendidikan: 'S1',
            pengalamanTahun: 4,
            skills: ['Go', 'PostgreSQL', 'REST API', 'Figma', 'UI/UX Design', 'Docker'],
            cvFilePath: 'cv/cv_siti_rahma.pdf',
            cvFileName: 'CV_Siti_Rahma.pdf',
            cvSummary: 'Software & UI/UX Engineer 4 tahun di Makassar dengan keahlian Go, PostgreSQL, REST API, Figma, UI/UX Design, dan Docker.',
            avatarPath: $this->seedPublicImage('avatars/siti_rahma.png', 16, 185, 129),
        );

        // 9. Pencari Kerja 4 (Aktif — Rina Putri)
        [, $pelamar4, $cv4] = $this->seedPelamarWithCv(
            email: 'rina.putri@email.com',
            nama: 'Rina Putri',
            passwordHash: $password,
            noTelp: '085299887766',
            domisili: 'Kota Parepare',
            pendidikan: 'SMA/SMK',
            pengalamanTahun: 1,
            skills: ['Barista', 'Latte Art', 'Kasir POS', 'Pelayanan Pelanggan'],
            cvFilePath: 'cv/cv_rina_putri.pdf',
            cvFileName: 'CV_Rina_Putri.pdf',
            cvSummary: 'Barista & Crew F&B berpengalaman 1 tahun di Parepare dengan skill Barista, Latte Art, Kasir POS, dan Pelayanan Pelanggan.',
            avatarPath: $this->seedPublicImage('avatars/rina_putri.png', 217, 119, 6),
        );

        // 10. Lowongan Kerja (4 Lowongan dengan 12 Standar Informasi Lengkap)
        $lowonganGo = $this->seedLowonganLengkap(
            perusahaan: $perusahaan1,
            judul: 'Backend Engineer (Go)',
            data: [
                'jumlah_kebutuhan' => 3,
                'deskripsi' => 'Membangun dan memelihara layanan backend berkinerja tinggi berbasis Go dan PostgreSQL, merancang REST API yang aman, serta berkolaborasi lintas tim produk.',
                'tanggung_jawab' => "- Merancang dan mengembangkan layanan REST API skalabel menggunakan Go\n- Mengoptimalkan query PostgreSQL dan struktur skema database\n- Menulis automated test serta menjaga standar keamanan dan reliabilitas layanan",
                'jurusan_pendidikan' => 'Teknik Informatika / Sistem Informasi / Ilmu Komputer',
                'soft_skills' => ['Komunikasi Tim', 'Problem Solving'],
                'terbuka_fresh_graduate' => false,
                'gaji_min' => 9000000,
                'gaji_max' => 14000000,
                'tunjangan_fasilitas' => 'BPJS Kesehatan & Ketenagakerjaan, tunjangan makan & transportasi, perangkat kerja laptop, serta bonus kinerja tahunan.',
                'lokasi_kerja' => 'Kota Makassar, Sulawesi Selatan',
                'sistem_kerja' => 'Hybrid',
                'jenis_kerja' => 'Full-time',
                'jam_kerja' => 'Senin - Jumat, 08:30 - 17:30 WITA',
                'masa_kontrak' => null,
                'dokumen_persyaratan' => 'CV terbaru (PDF/DOCX), tautan portofolio/GitHub, dan salinan ijazah terakhir.',
                'kontak_pendaftaran' => 'hr@teknologinusantara.id (lamaran utama wajib melalui tombol Lamar di JobTrust)',
                'tahapan_seleksi' => "1. Auto-Screening CV JobTrust\n2. Tes Teknis & Arsitektur Backend\n3. Wawancara HR & Engineering Lead\n4. Penawaran Kerja (Offering)",
                'batas_waktu' => now()->addDays(30)->toDateString(),
                'status' => 'Terpublikasi',
            ],
            kriteria: [
                'min_pendidikan' => 'S1',
                'min_pengalaman_tahun' => 2,
                'skill_wajib' => ['Go', 'PostgreSQL', 'REST API'],
                'batas_skor_minimal' => 75.00,
            ],
            verifHasil: 'Terpublikasi',
            verifMetode: 'Otomatis',
            verifCatatan: 'Perusahaan terverifikasi dengan dokumen SK Kemenkumham & ID Card HRD lengkap serta 12 informasi lowongan valid.',
        );

        $lowonganUiUx = $this->seedLowonganLengkap(
            perusahaan: $perusahaan1,
            judul: 'UI/UX Designer',
            data: [
                'jumlah_kebutuhan' => 2,
                'deskripsi' => 'Merancang antarmuka aplikasi web dan mobile yang bersih, mudah dipahami, dan terstruktur dari riset pengguna hingga desain sistem di Figma.',
                'tanggung_jawab' => "- Membuat wireframe, user flow, dan prototipe interaktif di Figma\n- Menyusun dan merawat komponen design system bersama tim frontend\n- Melakukan usability testing singkat bersama tim produk",
                'jurusan_pendidikan' => 'Desain Komunikasi Visual / Teknik Informatika / Semua Jurusan Terkait',
                'soft_skills' => ['Empati Pengguna', 'Kolaborasi Lintas Tim', 'Kreativitas Terstruktur'],
                'terbuka_fresh_graduate' => true,
                'gaji_min' => 6500000,
                'gaji_max' => 9500000,
                'tunjangan_fasilitas' => 'BPJS lengkap, tunjangan internet WFH bulanan, akses lisensi Figma tim, dan kelas pengembangan skill.',
                'lokasi_kerja' => 'Kota Makassar, Sulawesi Selatan',
                'sistem_kerja' => 'WFH',
                'jenis_kerja' => 'Full-time',
                'jam_kerja' => 'Senin - Jumat, 09:00 - 17:30 WITA',
                'masa_kontrak' => null,
                'dokumen_persyaratan' => 'CV terbaru (PDF) dan portofolio desain UI/UX (Figma/Behance/PDF).',
                'kontak_pendaftaran' => 'https://teknologinusantara.id/karir',
                'tahapan_seleksi' => "1. Auto-Screening CV JobTrust\n2. Review Portofolio UI/UX\n3. Wawancara Tim Produk & HR",
                'batas_waktu' => now()->addDays(25)->toDateString(),
                'status' => 'Terpublikasi',
            ],
            kriteria: [
                'min_pendidikan' => 'S1',
                'min_pengalaman_tahun' => 0,
                'skill_wajib' => ['Figma', 'UI/UX Design'],
                'batas_skor_minimal' => 70.00,
            ],
            verifHasil: 'Terpublikasi',
            verifMetode: 'Otomatis',
            verifCatatan: 'Lolos verifikasi otomatis sistem; sistem kerja WFH aktif dengan kriteria lengkap.',
        );

        $lowonganBarista = $this->seedLowonganLengkap(
            perusahaan: $umkm1,
            judul: 'Barista & Crew Kedai Kopi',
            data: [
                'jumlah_kebutuhan' => 2,
                'deskripsi' => 'Menyiapkan racikan minuman kopi dan non-kopi berkualitas konsisten, melayani pelanggan dengan ramah, serta menjaga kebersihan area bar di Kopi Mattirotasi Parepare.',
                'tanggung_jawab' => "- Meracik pesanan kopi espresso-based maupun manual brew sesuai standar resep\n- Mengoperasikan kasir POS dan menjaga ketelitian pencatatan transaksi\n- Menjaga kebersihan mesin kopi, peralatan bar, dan area layanan pelanggan",
                'jurusan_pendidikan' => 'Semua Jurusan (Tata Boga / Perhotelan nilai tambah)',
                'soft_skills' => ['Ramah', 'Kerja Cepat & Rapi', 'Komunikasi Pelanggan'],
                'terbuka_fresh_graduate' => true,
                'gaji_min' => 2500000,
                'gaji_max' => 3500000,
                'tunjangan_fasilitas' => 'Uang makan harian, bonus omzet bulanan, seragam kedai, dan pelatihan barista dasar.',
                'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                'sistem_kerja' => 'WFO',
                'jenis_kerja' => 'Full-time',
                'jam_kerja' => 'Shift Bergilir (Pagi 08:00-16:00 / Sore 15:00-23:00 WITA, 6 hari kerja)',
                'masa_kontrak' => null,
                'dokumen_persyaratan' => 'CV terbaru (PDF) dan surat keterangan sehat bila tersedia.',
                'kontak_pendaftaran' => 'WA 085242003344 (Kirim lamaran tetap via tombol Lamar di JobTrust)',
                'tahapan_seleksi' => "1. Auto-Screening CV JobTrust\n2. Wawancara Langsung dengan Pemilik Kedai\n3. Uji Coba Shift Singkat",
                'batas_waktu' => now()->addDays(21)->toDateString(),
                'status' => 'Terpublikasi',
            ],
            kriteria: [
                'min_pendidikan' => 'SMA/SMK',
                'min_pengalaman_tahun' => 0,
                'skill_wajib' => ['Barista', 'Pelayanan Pelanggan'],
                'batas_skor_minimal' => 70.00,
            ],
            verifHasil: 'Terpublikasi',
            verifMetode: 'Otomatis',
            verifCatatan: 'UMKM Kopi Mattirotasi Parepare terverifikasi Admin; lowongan lengkap dan siap dipublikasikan.',
        );

        $lowonganAdmin = $this->seedLowonganLengkap(
            perusahaan: $perusahaan2,
            judul: 'Staff Administrasi Lapangan',
            data: [
                'jumlah_kebutuhan' => 1,
                'deskripsi' => 'Mengelola pencatatan surat jalan, verifikasi stok gudang harian, serta koordinasi dokumen pengiriman logistik area Ajatappareng.',
                'tanggung_jawab' => "- Membuat dan memeriksa surat jalan pengiriman barang keluar-masuk\n- Melakukan input laporan harian stok dan rekapitulasi faktur cabang\n- Berkoordinasi dengan tim pengemudi dan administrasi kantor pusat",
                'jurusan_pendidikan' => 'Administrasi Perkantoran / Akuntansi / IPS / SMK Bisnis Manajemen',
                'soft_skills' => ['Ketelitian', 'Komunikasi', 'Manajemen Waktu'],
                'terbuka_fresh_graduate' => false,
                'gaji_min' => 3200000,
                'gaji_max' => 4200000,
                'tunjangan_fasilitas' => 'BPJS Ketenagakerjaan, uang makan, dan uang transport operasional lapangan.',
                'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                'sistem_kerja' => 'WFO',
                'jenis_kerja' => 'Kontrak',
                'jam_kerja' => 'Senin - Sabtu, 08:00 - 16:00 WITA',
                'masa_kontrak' => '6 bulan',
                'dokumen_persyaratan' => 'CV terbaru (PDF) dan sertifikat keahlian administrasi jika ada.',
                'kontak_pendaftaran' => 'hr@berkahmandiri.id',
                'tahapan_seleksi' => "1. Verifikasi Admin JobTrust\n2. Auto-Screening CV\n3. Tes Microsoft Excel & Wawancara",
                'batas_waktu' => now()->addDays(20)->toDateString(),
                'status' => 'Ditinjau Admin',
            ],
            kriteria: [
                'min_pendidikan' => 'SMA/SMK',
                'min_pengalaman_tahun' => 1,
                'skill_wajib' => ['Administrasi', 'Microsoft Excel'],
                'batas_skor_minimal' => 75.00,
            ],
            verifHasil: 'Ditinjau Admin',
            verifMetode: 'Otomatis',
            verifCatatan: 'Status perusahaan CV Berkah Mandiri masih Menunggu verifikasi Admin; lowongan dialihkan ke antrean Tinjau Lowongan.',
        );

        // 11. Contoh Lamaran Demo Screening
        $lamaranSiti = Lamaran::query()->updateOrCreate(
            [
                'lowongan_id' => $lowonganGo->id,
                'pencari_kerja_id' => $pelamar3->id,
            ],
            [
                'cv_id' => $cv3->id,
                'surat_pengantar' => 'Saya berpengalaman 4 tahun membangun backend Go dan PostgreSQL di Makassar serta terbiasa bekerja dengan Docker dan REST API.',
                'tanggal_lamar' => now()->subDays(2),
                'skor_kecocokan' => 100.00,
                'status' => 'Wawancara',
                'alasan_penolakan' => null,
            ],
        );

        $lamaranRinaRejected = Lamaran::query()->updateOrCreate(
            [
                'lowongan_id' => $lowonganGo->id,
                'pencari_kerja_id' => $pelamar4->id,
            ],
            [
                'cv_id' => $cv4->id,
                'surat_pengantar' => 'Saya ingin mencoba melamar posisi teknologi meski latar belakang saya di bidang F&B.',
                'tanggal_lamar' => now()->subDay(),
                'skor_kecocokan' => 17.50,
                'status' => 'Ditolak Otomatis',
                'alasan_penolakan' => 'Pendidikan terakhir (SMA/SMK) tidak memenuhi syarat minimal (S1). Pengalaman kerja (1 tahun) kurang dari syarat minimal (2 tahun). Skor kecocokan (17.50%) di bawah batas minimal (75.00%). Skill wajib yang belum terpenuhi: Go, PostgreSQL, REST API.',
            ],
        );

        $lamaranRinaBarista = Lamaran::query()->updateOrCreate(
            [
                'lowongan_id' => $lowonganBarista->id,
                'pencari_kerja_id' => $pelamar4->id,
            ],
            [
                'cv_id' => $cv4->id,
                'surat_pengantar' => 'Saya memiliki pengalaman barista 1 tahun di Parepare, menguasai latte art, kasir POS, dan pelayanan pelanggan.',
                'tanggal_lamar' => now()->subHours(12),
                'skor_kecocokan' => 100.00,
                'status' => 'Lolos Screening',
                'alasan_penolakan' => null,
            ],
        );

        // 12. Contoh Laporan Pengaduan (Menunggu Tindak Lanjut Admin)
        $laporan = LaporanPengaduan::query()->firstOrCreate(
            [
                'lowongan_id' => $lowonganAdmin->id,
                'pencari_kerja_id' => $pelamar1->id,
            ],
            [
                'alasan' => 'Perusahaan masih berstatus Menunggu verifikasi; mohon Admin meninjau kesesuaian alamat kantor operasional di Parepare sebelum dipublikasikan.',
                'status' => 'Menunggu',
                'catatan_admin' => null,
                'ditangani_oleh' => null,
                'tanggal' => now()->subHours(6),
            ],
        );

        // 13. Notifikasi & Log Sistem Demo (Idempoten)
        Notifikasi::query()->firstOrCreate(
            [
                'user_id' => $pelamar3->user_id,
                'judul' => 'Undangan Wawancara - Backend Engineer (Go)',
            ],
            [
                'pesan' => 'Lamaran Anda untuk Backend Engineer (Go) di PT Teknologi Nusantara berlanjut ke tahap Wawancara.',
                'tipe' => 'lamaran',
                'tautan' => '/pelamar/lamaran',
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'seed_initial_demo',
                'entitas' => 'lowongans',
                'entitas_id' => $lowonganGo->id,
            ],
            [
                'user_id' => $admin->id,
                'aktor_modul' => 'Sistem JobTrust',
                'aktivitas_hasil' => 'Inisialisasi data demo lowongan Backend Engineer (Go) milik PT Teknologi Nusantara.',
                'target' => $lowonganGo->judul,
                'status_badge' => 'Terpublikasi',
                'durasi_ms' => 12,
                'metadata' => ['seeder' => self::class],
                'created_at' => now()->subDays(3),
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'registrasi_penyedia_kerja',
                'entitas' => 'perusahaans',
                'entitas_id' => $umkm1->id,
            ],
            [
                'user_id' => $userUmkm1->id,
                'aktor_modul' => $umkm1->nama_perusahaan,
                'aktivitas_hasil' => 'Akun UMKM Kopi Mattirotasi Parepare (Kota Parepare, Sulawesi Selatan) terverifikasi Admin.',
                'target' => $umkm1->nama_perusahaan,
                'status_badge' => 'Terverifikasi',
                'durasi_ms' => 18,
                'metadata' => ['tipe_usaha' => 'umkm'],
                'created_at' => now()->subDays(2),
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'auto_screening',
                'entitas' => 'lamarans',
                'entitas_id' => $lamaranSiti->id,
            ],
            [
                'user_id' => $pelamar3->user_id,
                'aktor_modul' => 'Auto-Screening Engine',
                'aktivitas_hasil' => 'Evaluasi CV Siti Rahma — Skor kecocokan 100.00% (45 ms) — Lolos Screening',
                'target' => $lowonganGo->judul,
                'status_badge' => 'Wawancara',
                'durasi_ms' => 45,
                'metadata' => ['skor_kecocokan' => 100.0],
                'created_at' => now()->subDays(2),
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'auto_screening',
                'entitas' => 'lamarans',
                'entitas_id' => $lamaranRinaRejected->id,
            ],
            [
                'user_id' => $pelamar4->user_id,
                'aktor_modul' => 'Auto-Screening Engine',
                'aktivitas_hasil' => 'Evaluasi CV Rina Putri — Skor kecocokan 17.50% (38 ms) — Ditolak Otomatis',
                'target' => $lowonganGo->judul,
                'status_badge' => 'Ditolak Otomatis',
                'durasi_ms' => 38,
                'metadata' => ['skor_kecocokan' => 17.5],
                'created_at' => now()->subDay(),
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'auto_screening',
                'entitas' => 'lamarans',
                'entitas_id' => $lamaranRinaBarista->id,
            ],
            [
                'user_id' => $pelamar4->user_id,
                'aktor_modul' => 'Auto-Screening Engine',
                'aktivitas_hasil' => 'Evaluasi CV Rina Putri — Skor kecocokan 100.00% (32 ms) — Lolos Screening',
                'target' => $lowonganBarista->judul,
                'status_badge' => 'Lolos Screening',
                'durasi_ms' => 32,
                'metadata' => ['skor_kecocokan' => 100.0],
                'created_at' => now()->subHours(12),
            ],
        );

        LogSistem::query()->firstOrCreate(
            [
                'aksi' => 'laporan_pengaduan',
                'entitas' => 'laporan_pengaduans',
                'entitas_id' => $laporan->id,
            ],
            [
                'user_id' => $pelamar1->user_id,
                'aktor_modul' => $pelamar1->nama_lengkap,
                'aktivitas_hasil' => 'Mengirimkan laporan pengaduan baru untuk lowongan Staff Administrasi Lapangan.',
                'target' => $lowonganAdmin->judul,
                'status_badge' => 'Menunggu',
                'durasi_ms' => 15,
                'metadata' => null,
                'created_at' => now()->subHours(6),
            ],
        );

        $this->call([
            ParepareCompaniesSeeder::class,
            PinrangCompaniesSeeder::class,
        ]);
    }

    private function seedPrivateLegalitas(
        Perusahaan $perusahaan,
        string $jenisDokumen,
        string $filePath,
        string $namaFile,
        string $pdfLabel,
    ): DokumenPerusahaan {
        $content = $this->buildMinimalPdf($pdfLabel);
        Storage::disk('local')->put($filePath, $content);

        return DokumenPerusahaan::query()->updateOrCreate(
            [
                'perusahaan_id' => $perusahaan->id,
                'jenis_dokumen' => $jenisDokumen,
            ],
            [
                'nama_file' => $namaFile,
                'file_path' => $filePath,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => strlen($content),
            ],
        );
    }

    /**
     * @param  list<string>  $skills
     */
    private function seedPelamar(
        string $email,
        string $nama,
        string $passwordHash,
        bool $aktif,
        string $noTelp,
        string $domisili,
        string $pendidikan,
        int $pengalamanTahun,
        array $skills,
        string $cvFilePath,
        string $cvFileName,
        string $cvSummary,
        ?string $avatarPath = null,
    ): PencariKerja {
        [, $pelamar] = $this->seedPelamarWithCv(
            email: $email,
            nama: $nama,
            passwordHash: $passwordHash,
            noTelp: $noTelp,
            domisili: $domisili,
            pendidikan: $pendidikan,
            pengalamanTahun: $pengalamanTahun,
            skills: $skills,
            cvFilePath: $cvFilePath,
            cvFileName: $cvFileName,
            cvSummary: $cvSummary,
            aktif: $aktif,
            avatarPath: $avatarPath,
        );

        return $pelamar;
    }

    /**
     * @param  list<string>  $skills
     * @return array{0: User, 1: PencariKerja, 2: Cv}
     */
    private function seedPelamarWithCv(
        string $email,
        string $nama,
        string $passwordHash,
        string $noTelp,
        string $domisili,
        string $pendidikan,
        int $pengalamanTahun,
        array $skills,
        string $cvFilePath,
        string $cvFileName,
        string $cvSummary,
        bool $aktif = true,
        ?string $avatarPath = null,
    ): array {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $nama,
                'password' => $passwordHash,
                'role' => User::ROLE_PENCARI_KERJA,
                'aktif' => $aktif,
                'foto_profil_path' => $avatarPath,
                'email_verified_at' => now(),
            ],
        );

        $pelamar = PencariKerja::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_lengkap' => $nama,
                'no_telp' => $noTelp,
                'domisili' => $domisili,
                'pendidikan_terakhir' => $pendidikan,
                'pengalaman_tahun' => $pengalamanTahun,
                'daftar_skill' => $skills,
            ],
        );

        $cvContent = $this->buildMinimalPdf($cvSummary);
        Storage::disk('local')->put($cvFilePath, $cvContent);

        $cv = Cv::query()->updateOrCreate(
            [
                'pencari_kerja_id' => $pelamar->id,
                'file_path' => $cvFilePath,
            ],
            [
                'nama_file' => $cvFileName,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => strlen($cvContent),
                'ringkasan_teks' => $cvSummary,
                'is_aktif' => true,
                'tgl_unggah' => now(),
            ],
        );

        return [$user, $pelamar, $cv];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $kriteria
     */
    private function seedLowonganLengkap(
        Perusahaan $perusahaan,
        string $judul,
        array $data,
        array $kriteria,
        string $verifHasil,
        string $verifMetode,
        string $verifCatatan,
    ): Lowongan {
        $lowongan = Lowongan::query()->updateOrCreate(
            [
                'perusahaan_id' => $perusahaan->id,
                'judul' => $judul,
            ],
            $data,
        );

        KriteriaLowongan::query()->updateOrCreate(
            ['lowongan_id' => $lowongan->id],
            $kriteria,
        );

        VerifikasiLowongan::query()->firstOrCreate(
            [
                'lowongan_id' => $lowongan->id,
                'metode' => $verifMetode,
                'hasil' => $verifHasil,
            ],
            [
                'admin_id' => null,
                'catatan' => $verifCatatan,
                'waktu' => now(),
            ],
        );

        return $lowongan;
    }

    private function seedLogoPng(string $path, int $r, int $g, int $b): string
    {
        return $this->seedPublicImage($path, $r, $g, $b);
    }

    private function seedPublicImage(string $path, int $r, int $g, int $b): string
    {
        $assetFile = database_path('seeders/assets/'.$path);
        if (is_file($assetFile)) {
            $bytes = file_get_contents($assetFile);
            if ($bytes !== false) {
                Storage::disk('public')->put($path, $bytes);

                return $path;
            }
        }

        $png = $this->buildMinimalPng(16, 16, $r, $g, $b);
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    /**
     * Generate valid PNG bytes (RGBA/RGB) without requiring GD extension.
     */
    private function buildMinimalPng(int $width, int $height, int $r, int $g, int $b): string
    {
        $raw = '';
        $row = "\x00".str_repeat(chr($r).chr($g).chr($b), $width);
        $raw = str_repeat($row, $height);

        $ihdrData = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $idatData = zlib_encode($raw, ZLIB_ENCODING_DEFLATE);

        $chunk = static function (string $type, string $data): string {
            return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        };

        return "\x89PNG\r\n\x1A\n"
            .$chunk('IHDR', $ihdrData)
            .$chunk('IDAT', $idatData === false ? '' : $idatData)
            .$chunk('IEND', '');
    }

    private function buildMinimalPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 50 720 Td ({$escaped}) Tj ET";
        $streamLength = strlen($stream);

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length {$streamLength} >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
