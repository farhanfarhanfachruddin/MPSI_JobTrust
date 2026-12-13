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

class PinrangCompaniesSeeder extends Seeder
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
                    'kabupaten_kota' => $item['kabupaten_kota'] ?? 'Kab. Pinrang',
                    'google_maps_url' => 'https://maps.google.com/?q='.urlencode($item['nama_perusahaan'].' Pinrang Sulawesi Selatan'),
                    'bentuk_badan_usaha' => $isUmkm ? 'Usaha Perorangan / UMKM' : 'PT / Badan Usaha',
                    'nib' => null,
                    'npwp' => null,
                    'pakta_integritas_disetujui' => true,
                    'email_kontak' => $email,
                    'no_whatsapp' => $item['no_whatsapp'] ?? '085200000200',
                    'logo_path' => null,
                    'status_verifikasi' => 'Terverifikasi',
                ],
            );

            $this->seedLegalitas($perusahaan, $isUmkm, str_replace('.', '_', $username));

            foreach ($item['lowongans'] as $job) {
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
                        'lokasi_kerja' => $job['lokasi_kerja'],
                        'sistem_kerja' => 'WFO',
                        'jenis_kerja' => $job['jenis_kerja'] ?? 'Full-time',
                        'jam_kerja' => $job['jam_kerja'] ?? 'Menyesuaikan jadwal operasional usaha',
                        'masa_kontrak' => $job['masa_kontrak'] ?? null,
                        'dokumen_persyaratan' => $job['dokumen_persyaratan'],
                        'kontak_pendaftaran' => $job['kontak_pendaftaran'] ?? 'Melalui platform JobTrust',
                        'tahapan_seleksi' => "1. Auto-Screening CV JobTrust\n2. Verifikasi Kualifikasi & Wawancara\n3. Penempatan Kerja Wilayah Ajatappareng",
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
                        'catatan' => "Lowongan usaha wilayah Ajatappareng ({$item['nama_perusahaan']}) terverifikasi dan dipublikasikan.",
                        'waktu' => now(),
                    ],
                );
            }
        }
    }

    private function seedLegalitas(Perusahaan $perusahaan, bool $isUmkm, string $slug): void
    {
        $docType = $isUmkm ? 'BUKTI_USAHA' : 'SK_KEMENKUMHAM';
        $path = "legalitas/legalitas_{$slug}.pdf";
        $content = "%PDF-1.4\nDokumen Usaha {$perusahaan->nama_perusahaan} Ajatappareng\n%%EOF";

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
                'username' => 'akbarelektronik',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Akbar Elektronik',
                'nama_pic' => 'Pengelola Akbar Elektronik',
                'bidang_industri' => 'Ritel Elektronik',
                'deskripsi_perusahaan' => 'Toko elektronik Akbar Elektronik di Jalan Cempaka No. 19, Kabupaten Pinrang.',
                'alamat' => 'Jalan Cempaka No. 19, Kabupaten Pinrang',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085242212223',
                'lowongans' => [
                    [
                        'judul' => 'Staff Toko',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai staf toko elektronik yang bertugas membantu operasional toko, melayani pelanggan, memberikan informasi mengenai produk elektronik, serta membantu proses penjualan dan menjaga kerapian toko.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Rajin, jujur, dan bertanggung jawab\n- Mampu bekerja di bawah tekanan\n- Usia maksimal 35 tahun\n- Serius bekerja dan tidak sekadar mencoba-coba\n- Diutamakan memiliki pengalaman kerja sebelumnya",
                        'tanggung_jawab' => "- Melayani dan membantu kebutuhan pelanggan\n- Memberikan informasi mengenai produk elektronik\n- Membantu proses penjualan dan transaksi\n- Menata dan menjaga kebersihan produk serta area toko\n- Bertanggung jawab terhadap pekerjaan dan operasional toko",
                        'soft_skills' => ['Rajin & Jujur', 'Tahan Tekanan Kerja', 'Bertanggung Jawab'],
                        'tunjangan_fasilitas' => "- Makan ditanggung\n- Disediakan tempat tinggal\n- Bisa pulang-pergi atau tinggal di tempat kerja",
                        'jam_kerja' => '08.00–22.00 WITA',
                        'kontak_pendaftaran' => 'WhatsApp: 085242212223',
                        'dokumen_persyaratan' => 'CV / Lamaran kerja (usia maksimal 35 tahun, serius bekerja).',
                        'min_pendidikan' => 'SD',
                        'skill_wajib' => ['Pelayanan Pelanggan', 'Penjualan Produk', 'Operasional Toko'],
                    ],
                ],
            ],
            [
                'username' => 'sygmama.project',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Sygmama.Project',
                'nama_pic' => 'Pengelola Sygmama.Project',
                'bidang_industri' => 'Produksi & Laser Cutting',
                'media_sosial' => '@sygmama.project, @asa_projectt',
                'deskripsi_perusahaan' => 'Usaha kreatif dan jasa pemotongan laser cutting Sygmama.Project di Jl. Jend. Sukawati No. 39 (depan Kantor Perikanan), Pinrang.',
                'alamat' => 'Jl. Jend. Sukawati No. 39 (depan Kantor Perikanan), Kabupaten Pinrang',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085200000202',
                'lowongans' => [
                    [
                        'judul' => 'Operator Laser Cutting',
                        'jumlah_kebutuhan' => 1,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai operator mesin laser cutting yang bertugas mengoperasikan mesin pemotong laser untuk memotong atau membentuk bahan sesuai desain dan ukuran yang telah ditentukan.\n\nKualifikasi:\n- Laki-laki, usia 18–28 tahun\n- Pendidikan minimal SMA/SMK\n- Diutamakan mampu menggunakan CorelDRAW\n- Pengalaman tidak wajib & bersedia mengikuti training\n- Diutamakan berdomisili di Pinrang\n- Memiliki kendaraan pribadi menjadi nilai tambah",
                        'tanggung_jawab' => "- Mengoperasikan mesin laser cutting\n- Menyiapkan bahan yang akan dipotong\n- Memastikan hasil pemotongan sesuai desain\n- Memeriksa kualitas hasil pekerjaan\n- Menjaga kebersihan dan kondisi mesin\n- Mengikuti prosedur keselamatan kerja",
                        'soft_skills' => ['Teliti', 'Disiplin Keselamatan Kerja', 'Mau Belajar'],
                        'tunjangan_fasilitas' => "- Kesempatan mendapatkan pelatihan kerja (training)\n- Pengalaman kerja di bidang produksi dan teknologi laser cutting",
                        'kontak_pendaftaran' => 'Instagram: @sygmama.project dan @asa_projectt',
                        'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/SMK (diutamakan menguasai CorelDRAW).',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['CorelDRAW', 'Mesin Laser Cutting', 'Keselamatan Kerja'],
                    ],
                ],
            ],
            [
                'username' => 'optikinayah',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Optik Inayah',
                'nama_pic' => 'Pengelola Optik Inayah',
                'bidang_industri' => 'Ritel Optik & Kacamata',
                'deskripsi_perusahaan' => 'Optik Inayah berlokasi di Jl. Jenderal Sudirman No. 25, Macorawalie, Kec. Watang Sawitto, Kabupaten Pinrang.',
                'alamat' => 'Jl. Jenderal Sudirman No. 25, Macorawalie, Kec. Watang Sawitto, Kabupaten Pinrang',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085200000203',
                'lowongans' => [
                    [
                        'judul' => 'Sales Counter',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai sales counter di toko optik dengan tugas melayani pelanggan, menawarkan produk kacamata, membantu pelanggan memilih produk, serta mendukung kegiatan promosi dan penjualan toko.\n\nKualifikasi:\n- Wanita, usia maksimal 28 tahun\n- Pendidikan minimal SMA/sederajat\n- Menguasai media sosial (Instagram, Facebook, dan TikTok)\n- Jujur, disiplin, dan bertanggung jawab\n- Mampu berkomunikasi dengan baik",
                        'tanggung_jawab' => "- Melayani pelanggan yang datang ke toko\n- Menjelaskan produk dan membantu pemilihan kacamata\n- Menawarkan dan mempromosikan produk\n- Membantu mencapai target penjualan\n- Menjaga kerapian dan kebersihan area toko\n- Membantu mengelola produk yang dipajang",
                        'soft_skills' => ['Komunikasi Baik', 'Jujur & Disiplin', 'Berorientasi Target'],
                        'tunjangan_fasilitas' => "- Bonus penjualan\n- Bonus target",
                        'jam_kerja' => 'Sistem kerja shift',
                        'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/sederajat.',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['Pelayanan Pelanggan', 'Sales & Promosi', 'Media Sosial'],
                    ],
                ],
            ],
            [
                'username' => 'anancoffee',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Anan Coffee',
                'nama_pic' => 'Pengelola Anan Coffee',
                'bidang_industri' => 'Kedai Kopi & Kuliner',
                'deskripsi_perusahaan' => 'Kedai kopi Anan Coffee berlokasi di Jl. Jend. Sukawati No. 40, Macorawalie, Kec. Watang Sawitto, Kabupaten Pinrang.',
                'alamat' => 'Jl. Jend. Sukawati No. 40, Macorawalie, Kec. Watang Sawitto, Kabupaten Pinrang',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085200000204',
                'lowongans' => [
                    [
                        'judul' => 'Barista dan Kitchen Staff',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja di bidang usaha kedai kopi dengan tugas menyiapkan minuman kopi, melayani pelanggan, serta membantu proses persiapan dan pengolahan makanan di bagian dapur.\n\nPenempatan: Kota Pinrang.\nKualifikasi:\n- Laki-laki atau perempuan\n- Pendidikan minimal SMA/SMK atau sederajat\n- Berpenampilan rapi, bersih, dan sopan\n- Ramah serta memiliki kemampuan komunikasi yang baik\n- Jujur, disiplin, dan bertanggung jawab\n- Mampu bekerja dalam tim dan bersedia sistem shift\n- Khusus Barista dan Kitchen Staff diutamakan berpengalaman min. 1 tahun dan memahami dasar pembuatan kopi",
                        'tanggung_jawab' => "- Menyiapkan dan membuat minuman kopi\n- Mengoperasikan peralatan pembuatan kopi\n- Melayani pelanggan dengan ramah\n- Menjaga kebersihan area kerja\n- Menyiapkan bahan dan perlengkapan dapur\n- Bekerja sama dengan anggota tim",
                        'soft_skills' => ['Ramah & Sopan', 'Komunikasi Baik', 'Kerja Sama Tim'],
                        'jam_kerja' => 'Sistem shift (penempatan Kota Pinrang)',
                        'dokumen_persyaratan' => 'CV terbaru dan ijazah minimal SMA/SMK atau sederajat.',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['Barista', 'Pelayanan Pelanggan', 'Persiapan Dapur'],
                    ],
                ],
            ],
            [
                'username' => 'gadaimas',
                'tipe_usaha' => Perusahaan::TIPE_PERUSAHAAN,
                'nama_perusahaan' => 'Gadai MAS (Serba Mulia Group)',
                'nama_pic' => 'HRD Gadai MAS Sulsel',
                'bidang_industri' => 'Lembaga Keuangan & Gadai',
                'deskripsi_perusahaan' => 'Gadai MAS (Serba Mulia Group) dengan cabang penempatan KCP Pekkabata, KCP Pare-Pare, dan KCP Kariango.',
                'alamat' => 'KCP Kariango (Jl. Poros Pinrang–Parepare, Desa Pananrang, Kec. Mattiro Bulu, Kab. Pinrang) & KCP Pare-Pare (Jl. Lasinrang No. 121, Kel. Kampung Pisang, Kec. Soreang, Kota Parepare)',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085200000205',
                'lowongans' => [
                    [
                        'judul' => 'Sales Officer (KCP Pekkabata)',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai Sales Officer yang bertugas memasarkan produk atau layanan perusahaan, mencari calon pelanggan, membangun hubungan dengan pelanggan, serta membantu meningkatkan penjualan dan pencapaian target perusahaan.\n\nPenempatan: KCP Pekkabata, Pinrang (Alamat terkait cabang: Jl. Mr. Muh. Yamin No.90, Madatte, Kec. Polewali, Kab. Polewali Mandar).\nKualifikasi:\n- Pendidikan minimal SMA/SMK semua jurusan\n- Pengalaman di bidang Sales/Marketing menjadi nilai tambah\n- Mampu berkomunikasi, bernegosiasi, dan melakukan presentasi dengan baik\n- Berorientasi pada target & semangat pantang menyerah\n- Memiliki kendaraan roda dua dan SIM C aktif\n- Mengenal wilayah kerja & diutamakan berdomisili sesuai area outlet",
                        'tanggung_jawab' => "- Melakukan pemasaran produk atau layanan perusahaan\n- Mencari dan menawarkan layanan kepada calon pelanggan\n- Menjalin komunikasi dan hubungan baik dengan pelanggan\n- Melakukan negosiasi dan presentasi kepada calon pelanggan\n- Mencapai target penjualan dan melakukan tindak lanjut calon pelanggan",
                        'soft_skills' => ['Negosiasi & Presentasi', 'Orientasi Target', 'Pantang Menyerah'],
                        'tunjangan_fasilitas' => "- Insentif bonus\n- Insentif grading",
                        'dokumen_persyaratan' => 'CV terbaru, ijazah minimal SMA/SMK semua jurusan, serta SIM C aktif.',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['Sales & Marketing', 'Negosiasi', 'Presentasi'],
                    ],
                    [
                        'judul' => 'Sales Officer (KCP Pare-Pare)',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kota Parepare, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai Sales Officer yang bertugas memasarkan produk atau layanan perusahaan, mencari calon pelanggan, membangun hubungan dengan pelanggan, serta membantu meningkatkan penjualan dan pencapaian target perusahaan.\n\nPenempatan: MAS Pare-Pare — Jalan Lasinrang No. 121, Kelurahan Kampung Pisang, Kecamatan Soreang, Kota Parepare.\nKualifikasi:\n- Pendidikan minimal SMA/SMK semua jurusan\n- Pengalaman di bidang Sales/Marketing menjadi nilai tambah\n- Mampu berkomunikasi, bernegosiasi, dan melakukan presentasi dengan baik\n- Berorientasi pada target & semangat pantang menyerah\n- Memiliki kendaraan roda dua dan SIM C aktif\n- Mengenal wilayah kerja Kota Parepare & diutamakan berdomisili sesuai area outlet",
                        'tanggung_jawab' => "- Melakukan pemasaran produk atau layanan perusahaan\n- Mencari dan menawarkan layanan kepada calon pelanggan\n- Menjalin komunikasi dan hubungan baik dengan pelanggan\n- Melakukan negosiasi dan presentasi kepada calon pelanggan\n- Mencapai target penjualan dan melakukan tindak lanjut calon pelanggan",
                        'soft_skills' => ['Negosiasi & Presentasi', 'Orientasi Target', 'Pantang Menyerah'],
                        'tunjangan_fasilitas' => "- Insentif bonus\n- Insentif grading",
                        'dokumen_persyaratan' => 'CV terbaru, ijazah minimal SMA/SMK semua jurusan, serta SIM C aktif.',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['Sales & Marketing', 'Negosiasi', 'Presentasi'],
                    ],
                    [
                        'judul' => 'Sales Officer (KCP Kariango)',
                        'jumlah_kebutuhan' => 2,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja sebagai Sales Officer yang bertugas memasarkan produk atau layanan perusahaan, mencari calon pelanggan, membangun hubungan dengan pelanggan, serta membantu meningkatkan penjualan dan pencapaian target perusahaan.\n\nPenempatan: Jalan Poros Pinrang–Parepare, Desa Pananrang, Kecamatan Mattiro Bulu, Kabupaten Pinrang, Sulawesi Selatan.\nKualifikasi:\n- Pendidikan minimal SMA/SMK semua jurusan\n- Pengalaman di bidang Sales/Marketing menjadi nilai tambah\n- Mampu berkomunikasi, bernegosiasi, dan melakukan presentasi dengan baik\n- Berorientasi pada target & semangat pantang menyerah\n- Memiliki kendaraan roda dua dan SIM C aktif\n- Mengenal wilayah kerja & diutamakan berdomisili sesuai area outlet",
                        'tanggung_jawab' => "- Melakukan pemasaran produk atau layanan perusahaan\n- Mencari dan menawarkan layanan kepada calon pelanggan\n- Menjalin komunikasi dan hubungan baik dengan pelanggan\n- Melakukan negosiasi dan presentasi kepada calon pelanggan\n- Mencapai target penjualan dan melakukan tindak lanjut calon pelanggan",
                        'soft_skills' => ['Negosiasi & Presentasi', 'Orientasi Target', 'Pantang Menyerah'],
                        'tunjangan_fasilitas' => "- Insentif bonus\n- Insentif grading",
                        'dokumen_persyaratan' => 'CV terbaru, ijazah minimal SMA/SMK semua jurusan, serta SIM C aktif.',
                        'min_pendidikan' => 'SMA/SMK',
                        'skill_wajib' => ['Sales & Marketing', 'Negosiasi', 'Presentasi'],
                    ],
                ],
            ],
            [
                'username' => 'tokodianagorden',
                'tipe_usaha' => Perusahaan::TIPE_UMKM,
                'nama_perusahaan' => 'Toko Diana Gorden',
                'nama_pic' => 'Pengelola Toko Diana Gorden',
                'bidang_industri' => 'Ritel Dekorasi & Gorden',
                'deskripsi_perusahaan' => 'Toko Diana Gorden bergerak dalam penjualan gorden dan perlengkapan dekorasi jendela di Jalan Andi Pawelloi Baru / Bau Massepe, Kota Pinrang.',
                'alamat' => 'Jalan Andi Pawelloi Baru / Bau Massepe, Kota Pinrang',
                'kabupaten_kota' => 'Kab. Pinrang',
                'no_whatsapp' => '085377772605',
                'lowongans' => [
                    [
                        'judul' => 'Karyawan Toko',
                        'jumlah_kebutuhan' => 1,
                        'lokasi_kerja' => 'Kab. Pinrang, Sulawesi Selatan',
                        'deskripsi' => "Bekerja di toko yang bergerak dalam penjualan gorden atau perlengkapan dekorasi jendela, membantu pelayanan pelanggan, menawarkan produk, membantu kegiatan penjualan, serta menjaga kerapian toko.\n\nPendidikan minimal: Tidak ada (terbuka untuk semua jenjang pendidikan).\nKualifikasi:\n- Laki-laki, usia 18–25 tahun\n- Jujur dan disiplin\n- Tidak sedang sekolah atau kuliah\n- Belum berkeluarga\n- Bersedia tinggal di tempat kerja (tinggal dalam)",
                        'tanggung_jawab' => "- Membantu melayani pelanggan\n- Menawarkan dan memperkenalkan produk gorden\n- Membantu proses penjualan\n- Menjaga kebersihan dan kerapian toko\n- Membantu menata produk dan perlengkapan toko",
                        'soft_skills' => ['Jujur', 'Disiplin', 'Ramah'],
                        'tunjangan_fasilitas' => 'Fasilitas tinggal di tempat kerja (wajib tinggal dalam).',
                        'kontak_pendaftaran' => 'WhatsApp: +62 853-7777-2605',
                        'dokumen_persyaratan' => 'CV / Lamaran kerja (khusus laki-laki usia 18–25 tahun, belum berkeluarga, bersedia tinggal dalam).',
                        'min_pendidikan' => 'SD',
                        'skill_wajib' => ['Pelayanan Pelanggan', 'Penjualan Produk', 'Kerapian Toko'],
                    ],
                ],
            ],
        ];
    }
}
