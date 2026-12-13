<?php

namespace Database\Seeders;

use App\Models\DokumenPerusahaan;
use App\Models\KriteriaLowongan;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Models\VerifikasiLowongan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ParepareCompaniesSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('password');

        foreach ($this->companiesData() as $item) {
            $username = $item['username'];
            $email = "{$username}@jobtrust.id";

            $user = User::query()->updateOrCreate(
                ['username' => $username],
                [
                    'name' => $item['nama_perusahaan'],
                    'email' => $email,
                    'password' => $passwordHash,
                    'role' => User::ROLE_PERUSAHAAN,
                    'aktif' => true,
                    'email_verified_at' => now(),
                ],
            );

            $isUmkm = $item['tipe_usaha'] === Perusahaan::TIPE_UMKM;

            $perusahaan = Perusahaan::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'tipe_usaha' => $item['tipe_usaha'],
                    'nama_perusahaan' => $item['nama_perusahaan'],
                    'nama_pic' => $item['nama_pic'],
                    'jabatan_pic' => $isUmkm ? 'Pemilik Usaha (Owner)' : 'HRD / Rekrutmen',
                    'bidang_industri' => $item['bidang_industri'],
                    'skala_perusahaan' => $isUmkm ? 'UMKM / Perorangan' : 'Menengah (51-200 karyawan)',
                    'deskripsi_perusahaan' => $item['deskripsi_perusahaan'],
                    'website_url' => null,
                    'media_sosial' => $item['media_sosial'] ?? null,
                    'alamat' => $item['alamat'],
                    'provinsi' => 'Sulawesi Selatan',
                    'kabupaten_kota' => 'Kota Parepare',
                    'google_maps_url' => 'https://maps.google.com/?q='.urlencode($item['nama_perusahaan'].' Parepare Sulawesi Selatan'),
                    'bentuk_badan_usaha' => $isUmkm ? 'Usaha Perorangan / UMKM' : 'PT / Badan Usaha',
                    'nib' => null,
                    'npwp' => null,
                    'pakta_integritas_disetujui' => true,
                    'email_kontak' => $email,
                    'no_whatsapp' => $item['no_whatsapp'] ?? '085200000000',
                    'logo_path' => null,
                    'status_verifikasi' => 'Terverifikasi',
                ],
            );

            $this->seedLegalitas($perusahaan, $isUmkm, $username);

            $job = $item['lowongan'];
            $lowongan = Lowongan::query()->updateOrCreate(
                [
                    'perusahaan_id' => $perusahaan->id,
                    'judul' => $job['judul'],
                ],
                [
                    'jumlah_kebutuhan' => $job['jumlah_kebutuhan'] ?? 1,
                    'deskripsi' => $job['deskripsi'],
                    'tanggung_jawab' => $job['tanggung_jawab'],
                    'jurusan_pendidikan' => $job['jurusan_pendidikan'] ?? 'Semua Jurusan',
                    'soft_skills' => $job['soft_skills'],
                    'terbuka_fresh_graduate' => $job['terbuka_fresh_graduate'] ?? true,
                    'gaji_min' => null,
                    'gaji_max' => null,
                    'tunjangan_fasilitas' => $job['tunjangan_fasilitas'] ?? null,
                    'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                    'sistem_kerja' => 'WFO',
                    'jenis_kerja' => $job['jenis_kerja'] ?? 'Full-time',
                    'jam_kerja' => $job['jam_kerja'] ?? 'Menyesuaikan jadwal operasional usaha',
                    'masa_kontrak' => $job['masa_kontrak'] ?? null,
                    'dokumen_persyaratan' => $job['dokumen_persyaratan'],
                    'kontak_pendaftaran' => $job['kontak_pendaftaran'] ?? 'Melalui platform JobTrust',
                    'tahapan_seleksi' => "1. Auto-Screening CV JobTrust\n2. Verifikasi Kualifikasi & Wawancara\n3. Penempatan Kerja di Kota Parepare",
                    'batas_waktu' => now()->addDays(45)->toDateString(),
                    'status' => 'Terpublikasi',
                ],
            );

            KriteriaLowongan::query()->updateOrCreate(
                ['lowongan_id' => $lowongan->id],
                [
                    'min_pendidikan' => $job['min_pendidikan'],
                    'min_pengalaman_tahun' => $job['min_pengalaman_tahun'] ?? 0,
                    'skill_wajib' => $job['skill_wajib'],
                    'batas_skor_minimal' => $job['batas_skor_minimal'] ?? 50.00,
                ],
            );

            VerifikasiLowongan::query()->firstOrCreate(
                [
                    'lowongan_id' => $lowongan->id,
                    'metode' => 'Otomatis',
                    'hasil' => 'Terpublikasi',
                ],
                [
                    'admin_id' => null,
                    'catatan' => "Lowongan usaha wilayah Kota Parepare ({$item['nama_perusahaan']}) terverifikasi dan dipublikasikan.",
                    'waktu' => now(),
                ],
            );
        }
    }

    private function seedLegalitas(Perusahaan $perusahaan, bool $isUmkm, string $slug): void
    {
        $docType = $isUmkm ? 'BUKTI_USAHA' : 'SK_KEMENKUMHAM';
        $path = "legalitas/legalitas_{$slug}.pdf";
        $content = "%PDF-1.4\nDokumen Usaha {$perusahaan->nama_perusahaan} Parepare\n%%EOF";

        Storage::disk('local')->put($path, $content);

        DokumenPerusahaan::query()->updateOrCreate(
            [
                'perusahaan_id' => $perusahaan->id,
                'jenis_dokumen' => $docType,
            ],
            [
                'nama_file' => "Dokumen_{$slug}.pdf",
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'ukuran_byte' => strlen($content),
            ],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function companiesData(): array
    {
        return [
            [
                'username' => 'mieayamawi',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Mie Ayam Awi',
                'nama_pic' => 'Pengelola Mie Ayam Awi',
                'bidang_industri' => 'Kuliner & F&B',
                'deskripsi_perusahaan' => 'Warung kuliner Mie Ayam Awi yang beroperasi di Jl. Tirta Dharma Blok A No. 7, Kota Parepare.',
                'alamat' => 'Warung Mie Ayam Awi, Jl. Tirta Dharma Blok A No. 7, Kota Parepare',
                'no_whatsapp' => '085200000101',
                'lowongan' => [
                    'judul' => 'Supervisor, Admin, Produksi, Cooking, dan Waitress',
                    'jumlah_kebutuhan' => 5,
                    'deskripsi' => "Mie Ayam Awi membuka kesempatan kerja bagi perempuan untuk mengisi beberapa posisi operasional dan administrasi. Pekerjaan meliputi pengelolaan kegiatan restoran, administrasi, proses produksi makanan, memasak, serta melayani pelanggan.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi khusus:\n- Perempuan, usia minimal 20 tahun\n- Tidak sedang bekerja di tempat lain\n- Mampu bekerja sama dalam tim\n- Berperilaku baik dan sopan\n- Berpenampilan menarik\n- Tidak sedang kuliah",
                    'tanggung_jawab' => "- Mengawasi kegiatan operasional restoran (Supervisor)\n- Mengelola administrasi dan pencatatan (Admin)\n- Membantu proses produksi makanan (Produksi)\n- Menyiapkan dan memasak makanan (Cooking)\n- Melayani pelanggan dengan ramah (Waitress)",
                    'soft_skills' => ['Kerja Sama Tim', 'Berperilaku Baik & Sopan', 'Berpenampilan Menarik'],
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus perempuan usia minimal 20 tahun, tidak sedang kuliah, dan tidak sedang bekerja di tempat lain).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Pelayanan Pelanggan', 'Memasak', 'Kerja Tim'],
                ],
            ],
            [
                'username' => '777cell02',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => '777 Cell 02',
                'nama_pic' => 'Pengelola 777 Cell 02',
                'bidang_industri' => 'Ritel & Konter Pulsa',
                'deskripsi_perusahaan' => 'Konter layanan pulsa dan kebutuhan telepon seluler dengan cabang di Jl. H.M. Arsyad Soreang dan Jl. Ahmad Yani KM 3 Kota Parepare.',
                'alamat' => 'Jl. H.M. Arsyad, Soreang (depan Masjid Nurul Yaqin) & Jl. Ahmad Yani KM 3 (samping Hisana), Kota Parepare',
                'no_whatsapp' => '085200000102',
                'lowongan' => [
                    'judul' => 'Penjaga Konter Pulsa',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai penjaga konter pulsa yang bertugas melayani pelanggan, melakukan transaksi pulsa, serta membantu kebutuhan pelanggan terkait layanan telepon seluler.\n\nPenempatan cabang:\n- Jl. H.M. Arsyad, Soreang, jalan poros Pinrang–Parepare (depan Masjid Nurul Yaqin)\n- Jl. Ahmad Yani KM 3 (samping Hisana)\n\nKualifikasi:\n- Laki-laki atau perempuan, usia 18–30 tahun\n- Pendidikan minimal SMA/sederajat\n- Jujur, ramah, disiplin, dan pekerja keras\n- Mampu mengoperasikan HP dan komputer dasar\n- Berpenampilan rapi dan komunikatif\n- Berdomisili di sekitar konter",
                    'tanggung_jawab' => "- Melayani pembelian pulsa dan kebutuhan pelanggan\n- Mengoperasikan HP dan komputer dasar\n- Melakukan transaksi di konter\n- Menjaga kerapian dan kebersihan tempat kerja\n- Memberikan pelayanan yang ramah dan komunikatif",
                    'soft_skills' => ['Jujur & Ramah', 'Disiplin', 'Komunikatif'],
                    'tunjangan_fasilitas' => "- Gaji pokok (nominal menyesuaikan ketentuan perusahaan)\n- Gaji lembur\n- Bonus harian\n- Libur 3 kali dalam sebulan",
                    'jam_kerja' => 'Dua pilihan jadwal kerja (pagi dan malam): 07.00–03.00 dan 03.00–11.00 (libur 3x sebulan)',
                    'dokumen_persyaratan' => 'CV terbaru, fotokopi ijazah SMA/sederajat, dan identitas diri (domisili sekitar konter).',
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Pengoperasian HP & Komputer Dasar', 'Pelayanan Pelanggan', 'Transaksi Konter'],
                ],
            ],
            [
                'username' => 'astracreditcompanies',
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'Astra Credit Companies (ACC)',
                'nama_pic' => 'HRD ACC Parepare',
                'bidang_industri' => 'Pembiayaan & Keuangan',
                'deskripsi_perusahaan' => 'Perusahaan pembiayaan Astra Credit Companies (ACC) dengan area penempatan operasional di Kota Parepare.',
                'alamat' => 'Penempatan Kota Parepare, Sulawesi Selatan',
                'no_whatsapp' => '085200000103',
                'lowongan' => [
                    'judul' => 'Customer Retention Canvassing',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bertanggung jawab terhadap kegiatan direct selling dan kualitas aplikasi dari produk multiguna yang ditangani. Pekerjaan mencakup pemasaran produk, pelaksanaan survei, serta pengumpulan data pelanggan.\n\nStatus pekerjaan: Outsourcing.\nKualifikasi:\n- Pendidikan minimal SMA\n- Memiliki SIM C\n- Memiliki kendaraan bermotor\n- Suka berinteraksi dengan orang baru",
                    'tanggung_jawab' => "- Melakukan pemasaran produk multiguna\n- Menawarkan produk kepada calon pelanggan\n- Melakukan survei pelanggan\n- Mengumpulkan data customer\n- Menjalin komunikasi dan interaksi dengan pelanggan baru\n- Memastikan proses aplikasi produk berjalan dengan baik",
                    'soft_skills' => ['Komunikasi Persuasif', 'Suka Berinteraksi dengan Orang Baru', 'Ketelitian Survei'],
                    'jenis_kerja' => 'Kontrak',
                    'masa_kontrak' => 'Outsourcing',
                    'dokumen_persyaratan' => 'CV terbaru, ijazah minimal SMA, serta SIM C aktif dan kendaraan bermotor pribadi.',
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Direct Selling', 'Survei Pelanggan', 'Komunikasi'],
                ],
            ],
            [
                'username' => 'lazattochickenburger',
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'Lazatto Chicken & Burger',
                'nama_pic' => 'Rekrutmen Lazatto Sulsel',
                'bidang_industri' => 'Restoran Cepat Saji (F&B)',
                'deskripsi_perusahaan' => 'Jaringan restoran cepat saji Lazatto Chicken & Burger dengan penempatan wilayah Makassar, Parepare, Pinrang, Sidrap, dan Pangkajene.',
                'alamat' => 'Penempatan khusus area Makassar, Parepare, Pinrang, Sidrap, dan Pangkajene, Sulawesi Selatan',
                'no_whatsapp' => '085200000104',
                'lowongan' => [
                    'judul' => 'Crew Resto',
                    'jumlah_kebutuhan' => 4,
                    'deskripsi' => "Bekerja sebagai kru restoran yang bertugas membantu kegiatan operasional restoran, melayani pelanggan, menyiapkan pesanan, serta menjaga kelancaran pelayanan makanan dan minuman.\n\nArea penempatan: Makassar, Parepare, Pinrang, Sidrap, dan Pangkajene.\nKualifikasi:\n- Laki-laki atau perempuan, usia maksimal 30 tahun\n- Pendidikan minimal SMA/SMK\n- Mampu berkomunikasi dengan baik\n- Jujur, disiplin, bertanggung jawab, dan amanah\n- Bersedia bekerja secara shift dan teamwork\n- Tidak sedang kuliah dan bersedia ditempatkan di mana saja",
                    'tanggung_jawab' => "- Melayani pelanggan restoran\n- Membantu menyiapkan pesanan makanan\n- Menjaga kebersihan area restoran\n- Bekerja sama dengan anggota tim\n- Melaksanakan pekerjaan sesuai sistem shift\n- Membantu operasional restoran sesuai kebutuhan",
                    'soft_skills' => ['Komunikasi Baik', 'Jujur & Amanah', 'Teamwork'],
                    'tunjangan_fasilitas' => "- Gaji pokok\n- Jenjang karier\n- Makan gratis\n- THR\n- Bonus bulanan apabila sudah melewati masa training",
                    'jam_kerja' => 'Sistem shift sesuai jadwal operasional restoran',
                    'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/SMK (tidak sedang kuliah, bersedia shift).',
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Pelayanan Pelanggan', 'Kerja Shift', 'Kerja Tim'],
                ],
            ],
            [
                'username' => 'timefliescaferesto',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Timeflies Café & Resto',
                'nama_pic' => 'Pengelola Timeflies Café & Resto',
                'bidang_industri' => 'Kafe & Restoran',
                'deskripsi_perusahaan' => 'Timeflies Café & Resto berlokasi di Jl. Andi Makkasau, Kota Parepare, Sulawesi Selatan.',
                'alamat' => 'Jl. Andi Makkasau, Kota Parepare, Sulawesi Selatan',
                'no_whatsapp' => '085200000105',
                'lowongan' => [
                    'judul' => 'Karyawan Cafe',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai karyawan café yang bertugas memberikan pelayanan kepada pelanggan, membantu penyajian makanan dan minuman, serta menjaga kenyamanan dan kebersihan lingkungan café.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Perempuan, usia 17–24 tahun\n- Bersedia pulang malam\n- Rajin\n- Berpenampilan menarik",
                    'tanggung_jawab' => "- Melayani pelanggan yang datang\n- Membantu proses penyajian makanan dan minuman\n- Menjaga kebersihan area cafe\n- Menata meja dan perlengkapan pelayanan\n- Memberikan pelayanan yang baik kepada pengunjung",
                    'soft_skills' => ['Rajin', 'Berpenampilan Menarik', 'Ramah'],
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus perempuan usia 17–24 tahun, bersedia pulang malam).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Pelayanan Pelanggan', 'Penyajian Makanan & Minuman', 'Kebersihan Area'],
                ],
            ],
            [
                'username' => 'shareloccoffee',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Shareloc Coffee',
                'nama_pic' => 'Owner Shareloc Coffee',
                'bidang_industri' => 'Kopi & Minuman (UMKM)',
                'media_sosial' => '@share.loccoffee',
                'deskripsi_perusahaan' => 'Usaha kopi gerobak Shareloc Coffee yang melayani pelanggan di wilayah Kota Parepare.',
                'alamat' => 'Wilayah Kota Parepare, Sulawesi Selatan',
                'no_whatsapp' => '085333332410',
                'lowongan' => [
                    'judul' => 'Penjaga Gerobak Kopi',
                    'jumlah_kebutuhan' => 1,
                    'deskripsi' => "Bekerja sebagai penjaga gerobak kopi yang bertugas melayani pembeli, menyiapkan minuman kopi, serta mengelola kegiatan penjualan pada gerobak kopi.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Laki-laki, usia 20–35 tahun\n- Jujur dan amanah\n- Rajin dan bertanggung jawab\n- Bersedia bekerja malam",
                    'tanggung_jawab' => "- Melayani pelanggan yang membeli kopi\n- Menyiapkan dan menyajikan minuman\n- Menjaga kebersihan gerobak dan peralatan\n- Mengelola kegiatan penjualan\n- Bertanggung jawab terhadap operasional gerobak kopi",
                    'soft_skills' => ['Jujur & Amanah', 'Rajin', 'Bertanggung Jawab'],
                    'kontak_pendaftaran' => 'Kontak: 0853-3333-2410 | Instagram: @share.loccoffee',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus laki-laki usia 20–35 tahun, bersedia bekerja malam).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Meracik Kopi', 'Pelayanan Pelanggan', 'Penjualan'],
                ],
            ],
            [
                'username' => 'labbaikdish',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Labbaik Dish',
                'nama_pic' => 'Pengelola Labbaik Dish',
                'bidang_industri' => 'Restoran & Kuliner',
                'deskripsi_perusahaan' => 'Labbaik Dish berlokasi di Jl. H.M. Arsyad (Poros Parepare–Pinrang), Kel. Watang Soreang, Kec. Soreang, Kota Parepare.',
                'alamat' => 'Jl. H.M. Arsyad (Poros Parepare–Pinrang), Kel. Watang Soreang, Kec. Soreang, Kota Parepare (samping Kantor Umrah Jariyah)',
                'no_whatsapp' => '082297385367',
                'lowongan' => [
                    'judul' => 'Karyawan Restoran (Bagian Dapur)',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai karyawan restoran, khususnya pada bagian dapur, yang bertugas membantu proses persiapan, pengolahan, dan penyajian makanan serta menjaga kebersihan area kerja.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Beragama Islam & menjaga salat lima waktu\n- Laki-laki atau perempuan, usia 18–45 tahun\n- Memiliki keterampilan memasak\n- Siap bekerja dengan target dan dalam tim\n- Tidak merokok\n- Berkepribadian rapi dan bersih\n- Tidak sedang kuliah atau berencana melanjutkan kuliah\n- Diutamakan belum menikah dan memiliki kendaraan (opsional)",
                    'tanggung_jawab' => "- Membantu menyiapkan bahan makanan\n- Membantu proses pengolahan makanan\n- Menjaga kebersihan dan kerapian dapur\n- Bekerja sama dengan anggota tim\n- Menyelesaikan pekerjaan sesuai target",
                    'soft_skills' => ['Rapi & Bersih', 'Kerja Sama Tim', 'Siap Bekerja dengan Target'],
                    'kontak_pendaftaran' => 'WhatsApp: 0822-9738-5367',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (memiliki keterampilan memasak, tidak merokok, tidak sedang kuliah).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Memasak', 'Pengolahan Makanan', 'Kebersihan Dapur'],
                ],
            ],
            [
                'username' => 'ruangseduhcoffee',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Ruang Seduh Coffee',
                'nama_pic' => 'Pengelola Ruang Seduh Coffee',
                'bidang_industri' => 'Kafe & Kopi',
                'deskripsi_perusahaan' => 'Ruang Seduh Coffee berlokasi di Jl. Sulawesi No. 24 (depan Hotel Parewisata), Kec. Ujung, Kota Parepare.',
                'alamat' => 'Jl. Sulawesi No. 24 (depan Hotel Parewisata), Kec. Ujung, Kota Parepare, Sulawesi Selatan',
                'no_whatsapp' => '082357771275',
                'lowongan' => [
                    'judul' => 'Waiters dan Kitchen',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai pelayan café atau bagian dapur. Posisi Waiters bertugas melayani pelanggan, sedangkan bagian Kitchen bertugas membantu persiapan dan pengolahan makanan serta mendukung operasional dapur.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Tidak sedang kuliah ataupun sekolah\n- Disiplin\n- Mampu bekerja dalam tim\n- Bersedia bekerja dengan sistem shift",
                    'tanggung_jawab' => "- Melayani pelanggan café\n- Mencatat dan membantu penyajian pesanan\n- Menyiapkan makanan dan minuman\n- Menjaga kebersihan meja dan area dapur\n- Membantu kegiatan operasional café dan bekerja sama dengan tim",
                    'soft_skills' => ['Disiplin', 'Kerja Sama Tim', 'Siap Sistem Shift'],
                    'jam_kerja' => 'Sistem shift sesuai jadwal operasional café',
                    'kontak_pendaftaran' => 'WhatsApp: 0823-5777-1275',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (tidak sedang kuliah/sekolah dan bersedia bekerja sistem shift).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Pelayanan Pelanggan', 'Persiapan Dapur', 'Kerja Shift'],
                ],
            ],
            [
                'username' => 'sempoasipparepare',
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'Sempoa SIP Parepare',
                'nama_pic' => 'Manajemen Sempoa SIP Parepare',
                'bidang_industri' => 'Pendidikan & Pelatihan',
                'deskripsi_perusahaan' => 'Lembaga pendidikan Sempoa SIP Parepare yang berlokasi di Jl. Bau Massepe No. 62, Kota Parepare.',
                'alamat' => 'Sempoa SIP Parepare, Jl. Bau Massepe No. 62, Kota Parepare',
                'no_whatsapp' => '081142009088',
                'lowongan' => [
                    'judul' => 'Admin',
                    'jumlah_kebutuhan' => 1,
                    'deskripsi' => "Bekerja sebagai staf administrasi di lembaga pendidikan Sempoa SIP. Selain mengelola administrasi, karyawan diharapkan mampu berkomunikasi dengan anak-anak, membantu kegiatan pembelajaran, serta memiliki kemampuan dasar editing gambar dan video.\n\nKualifikasi:\n- Perempuan, usia minimal 18 tahun\n- Pendidikan minimal SMA/SMK\n- Berpenampilan menarik & menyukai anak-anak\n- Mampu bekerja sama dalam tim, jujur, bertanggung jawab, dan disiplin\n- Memiliki kemampuan komunikasi yang baik & mau mengikuti training\n- Memiliki kendaraan pribadi\n- Diutamakan mampu berbahasa Inggris lisan dan tulisan (Coach English)\n- Memiliki kemampuan dasar editing gambar/video (CapCut, Canva, CorelDRAW)\n- Bersedia dikontrak selama 1 tahun",
                    'tanggung_jawab' => "- Mengelola administrasi lembaga\n- Membantu kegiatan pelayanan kepada siswa dan orang tua\n- Berkomunikasi dan berinteraksi dengan anak-anak\n- Membantu pembuatan atau pengeditan konten gambar dan video menggunakan CapCut, Canva, CorelDRAW, dan sejenisnya\n- Mengikuti pelatihan yang diberikan lembaga",
                    'soft_skills' => ['Menyukai Anak-Anak', 'Komunikasi Baik', 'Jujur & Disiplin'],
                    'jenis_kerja' => 'Kontrak',
                    'masa_kontrak' => '1 Tahun',
                    'kontak_pendaftaran' => 'WhatsApp: 0811-4200-9088 (Masa kontrak 1 tahun)',
                    'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/SMK (memiliki kendaraan pribadi dan bersedia kontrak 1 tahun).',
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Administrasi', 'Canva', 'CapCut'],
                ],
            ],
            [
                'username' => 'juragandimsum',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Juragan Dimsum Homemade & Fresh',
                'nama_pic' => 'Owner Juragan Dimsum',
                'bidang_industri' => 'Kuliner & Distribusi Makanan',
                'deskripsi_perusahaan' => 'Juragan Dimsum Homemade & Fresh berlokasi di Jl. Mattirotasi (depan Masjid Nurul Yasin), Kota Parepare.',
                'alamat' => 'Jl. Mattirotasi (depan Masjid Nurul Yasin), Kota Parepare',
                'no_whatsapp' => '087869613705',
                'lowongan' => [
                    'judul' => 'Crew Operasional',
                    'jumlah_kebutuhan' => 1,
                    'deskripsi' => "Bekerja sebagai staf operasional yang bertugas membantu kegiatan distribusi barang, pengadaan bahan baku, pengiriman kebutuhan outlet, serta pekerjaan operasional lainnya.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Laki-laki, usia 20–28 tahun, belum menikah\n- Tidak sedang bekerja di tempat lain\n- Memiliki kendaraan pribadi\n- Jujur, disiplin, bertanggung jawab, sehat dan kuat\n- Cekatan dan mampu bekerja cepat\n- Bersedia bekerja pagi hingga malam sesuai kebutuhan dan di luar outlet",
                    'tanggung_jawab' => "- Mengantarkan stok dan kebutuhan jualan ke outlet atau event\n- Mengambil dan mengantarkan barang\n- Membeli bahan baku dan kebutuhan penjualan\n- Membantu proses bongkar dan muat barang\n- Membantu tugas operasional lainnya sesuai kebutuhan perusahaan",
                    'soft_skills' => ['Cekatan & Kerja Cepat', 'Jujur & Disiplin', 'Siap Kerja Lapangan'],
                    'jam_kerja' => 'Pagi hingga malam sesuai kebutuhan operasional outlet',
                    'kontak_pendaftaran' => 'WhatsApp: +62 878-6961-3705',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus laki-laki usia 20–28 tahun, belum menikah, memiliki kendaraan pribadi).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Distribusi & Pengiriman', 'Pengadaan Bahan Baku', 'Operasional Outlet'],
                ],
            ],
            [
                'username' => 'lacreme',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'La Crème',
                'nama_pic' => 'Manajemen La Crème',
                'bidang_industri' => 'Kafe, Bakery & Pastry',
                'deskripsi_perusahaan' => 'La Crème berlokasi di Jl. Jenderal Ahmad Yani KM 3, Bukit Indah, Kec. Soreang, Kota Parepare 91111 (samping Toko Manis).',
                'alamat' => 'Jl. Jenderal Ahmad Yani KM 3, Bukit Indah, Kec. Soreang, Kota Parepare, Sulawesi Selatan 91111 (samping Toko Manis)',
                'no_whatsapp' => '087841605055',
                'lowongan' => [
                    'judul' => 'Barista, Cook/Assistant Baker, dan Steward',
                    'jumlah_kebutuhan' => 3,
                    'deskripsi' => "La Crème membuka lowongan untuk tiga posisi, yaitu Barista yang bertugas menyiapkan minuman, Cook/Assistant Baker yang membantu proses memasak dan pembuatan pastry, serta Steward yang bertanggung jawab menjaga kebersihan area dapur.\n\nPendidikan minimal: Tidak ada batas pendidikan (minimal usia 18 tahun untuk Cook/Assistant Baker dan Steward).\nKualifikasi:\n- Laki-laki atau perempuan, sehat jasmani dan rohani\n- Mampu bekerja sama dengan tim maupun mandiri\n- Disiplin, jujur, rajin, dan bertanggung jawab\n- Bersedia bekerja dengan sistem shift\n- Barista diutamakan berpengalaman min. 1 tahun, memahami dasar kopi/minuman, dan tidak sedang kuliah/part-time\n- Cook/Assistant Baker diutamakan berpengalaman min. 1 tahun\n- Steward mampu bekerja di bawah tekanan",
                    'tanggung_jawab' => "- Barista: membuat kopi dan minuman, menyiapkan pesanan, menjaga kebersihan peralatan barista\n- Cook/Assistant Baker: mengolah makanan, persiapan bahan, membuat pastry, mengoperasikan mixer, alat pembagi adonan, alat pencetak, dan oven\n- Steward: menjaga kebersihan dapur, membersihkan peralatan memasak, membantu operasional dapur dengan cepat dan teliti",
                    'soft_skills' => ['Disiplin & Jujur', 'Kerja Tim & Mandiri', 'Teliti'],
                    'jam_kerja' => 'Sistem shift sesuai jadwal operasional La Crème',
                    'kontak_pendaftaran' => 'WhatsApp: 0878-4160-5055',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (cantumkan posisi yang dilamar: Barista, Cook/Assistant Baker, atau Steward).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Barista', 'Pastry & Memasak', 'Kebersihan Dapur'],
                ],
            ],
            [
                'username' => 'eskristalgalaxy',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Es Kristal Galaxy',
                'nama_pic' => 'Pengelola Es Kristal Galaxy',
                'bidang_industri' => 'Produksi & Distribusi Es Kristal',
                'deskripsi_perusahaan' => 'Usaha produksi dan distribusi Es Kristal Galaxy dengan penempatan wilayah Kota Parepare dan sekitarnya.',
                'alamat' => 'Penempatan Kota Parepare dan sekitarnya, Sulawesi Selatan',
                'no_whatsapp' => '085343777233',
                'lowongan' => [
                    'judul' => 'Karyawan Es Kristal',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai karyawan pada usaha produksi atau penjualan es kristal yang membantu kegiatan operasional usaha serta mendukung proses pelayanan dan distribusi produk.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Laki-laki, usia maksimal 27 tahun\n- Bertanggung jawab dalam setiap pekerjaan\n- Memiliki inisiatif tinggi dan mau belajar hal baru\n- Jujur dan dapat dipercaya\n- Disiplin dalam waktu dan aturan kerja\n- Mampu bekerja sama dalam tim",
                    'tanggung_jawab' => "- Membantu kegiatan operasional usaha es kristal\n- Bertanggung jawab terhadap pekerjaan yang diberikan\n- Membantu kebutuhan penanganan produk\n- Bekerja sama dengan anggota tim\n- Menjalankan tugas secara disiplin dan tepat waktu",
                    'soft_skills' => ['Inisiatif Tinggi', 'Jujur & Dapat Dipercaya', 'Disiplin Waktu'],
                    'kontak_pendaftaran' => 'Kontak: 0853-4377-7233',
                    'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus laki-laki usia maksimal 27 tahun).',
                    'min_pendidikan' => 'SD',
                    'skill_wajib' => ['Operasional Produksi', 'Penanganan Produk', 'Kerja Tim'],
                ],
            ],
            [
                'username' => 'yops',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'YOPS',
                'nama_pic' => 'Pengelola YOPS Parepare',
                'bidang_industri' => 'Kuliner & Restoran',
                'deskripsi_perusahaan' => 'YOPS berlokasi di Tanggul Cempae, Watang Soreang, Kec. Soreang, Kota Parepare.',
                'alamat' => 'Tanggul Cempae, Watang Soreang, Kec. Soreang, Kota Parepare',
                'no_whatsapp' => '085295177160',
                'lowongan' => [
                    'judul' => 'Kitchen Staff',
                    'jumlah_kebutuhan' => 2,
                    'deskripsi' => "Bekerja sebagai staf dapur yang bertugas mempersiapkan bahan makanan, membantu proses pengolahan makanan, menjaga kebersihan dan sanitasi dapur, serta mendukung kelancaran kegiatan operasional dapur.\n\nKualifikasi:\n- Laki-laki, usia 18–35 tahun\n- Pendidikan minimal SMA/SMK\n- Tidak sedang berkuliah\n- Memiliki pengalaman di bidang dapur & memahami dasar persiapan makanan\n- Memahami kebersihan dan sanitasi\n- Mampu bekerja cepat, rapi, dan di bawah tekanan\n- Jujur, disiplin, bertanggung jawab, serta bersedia bekerja shift, akhir pekan, dan hari libur",
                    'tanggung_jawab' => "- Melakukan persiapan bahan makanan (food preparation)\n- Membantu proses memasak\n- Menjaga kebersihan dan sanitasi dapur\n- Menyiapkan perlengkapan memasak\n- Bekerja secara cepat, rapi, dan teliti di bawah tekanan bersama tim dapur",
                    'soft_skills' => ['Cepat, Rapi & Teliti', 'Tahan Tekanan Kerja', 'Disiplin'],
                    'jam_kerja' => 'Shift termasuk akhir pekan dan hari libur',
                    'kontak_pendaftaran' => 'Kontak: +62 852-9517-7160',
                    'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/SMK (khusus laki-laki usia 18–35 tahun, tidak sedang berkuliah).',
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Food Preparation', 'Memasak', 'Sanitasi Dapur'],
                ],
            ],
            [
                'username' => 'ayamgepreksaiparepare',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => "Ayam Geprek Sa'i Parepare",
                'nama_pic' => "Pengelola Ayam Geprek Sa'i Parepare",
                'bidang_industri' => 'Restoran & Kuliner',
                'deskripsi_perusahaan' => "Ayam Geprek Sa'i Parepare berlokasi di Jl. H.M. Arsyad, Watang Soreang, Kota Parepare.",
                'alamat' => 'Jl. H.M. Arsyad, Watang Soreang, Kota Parepare',
                'no_whatsapp' => '082189402780',
                'lowongan' => [
                    'judul' => 'Cook (Juru Masak)',
                    'jumlah_kebutuhan' => 1,
                    'deskripsi' => "Bekerja sebagai juru masak yang bertugas menyiapkan bahan makanan, mengolah menu ayam geprek, serta memastikan makanan yang disajikan sesuai standar kebersihan dan kualitas restoran.\n\nKualifikasi:\n- Beragama Islam\n- Pendidikan terakhir minimal SMA/SMK\n- Tinggi badan minimal 150 cm\n- Berpenampilan menarik",
                    'tanggung_jawab' => "- Mempersiapkan bahan makanan\n- Mengolah dan memasak menu restoran\n- Menjaga kebersihan area dapur\n- Menjaga kualitas makanan yang disajikan\n- Membantu kegiatan operasional dapur",
                    'soft_skills' => ['Menjaga Kebersihan', 'Teliti Kualitas Makanan', 'Berpenampilan Menarik'],
                    'kontak_pendaftaran' => 'WhatsApp: 0821-8940-2780',
                    'dokumen_persyaratan' => "- Surat lamaran kerja dan CV\n- Fotokopi ijazah terakhir (min. SMA/SMK)\n- Fotokopi KTP\n- Pas foto berwarna ukuran 3 x 4 cm sebanyak 1 lembar",
                    'min_pendidikan' => 'SMA/SMK',
                    'skill_wajib' => ['Memasak', 'Persiapan Bahan Makanan', 'Kebersihan Dapur'],
                ],
            ],
        ];
    }
}
