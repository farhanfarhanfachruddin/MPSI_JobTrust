<?php

namespace App\Http\Requests\Auth;

use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AutoScreeningService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('no_whatsapp')) {
            $cleaned = preg_replace('/[\s\-\.\(\)]+/', '', (string) $this->input('no_whatsapp'));
            $this->merge(['no_whatsapp' => $cleaned]);
        }

        foreach (['nib', 'npwp'] as $numField) {
            if ($this->filled($numField)) {
                $cleaned = preg_replace('/[\s\-\.]+/', '', (string) $this->input($numField));
                $this->merge([$numField => $cleaned]);
            }
        }

        if ($this->filled('kabupaten_kota')) {
            $rawCity = trim((string) $this->input('kabupaten_kota'));
            $cityAliases = [
                'Kabupaten Pinrang' => 'Kab. Pinrang',
                'Kabupaten Sidenreng Rappang' => 'Kab. Sidenreng Rappang',
                'Kabupaten Sidenreng Rappang (Sidrap)' => 'Kab. Sidenreng Rappang',
                'Kabupaten Barru' => 'Kab. Barru',
                'Kabupaten Soppeng' => 'Kab. Soppeng',
                'Kabupaten Enrekang' => 'Kab. Enrekang',
            ];
            if (isset($cityAliases[$rawCity])) {
                $this->merge(['kabupaten_kota' => $cityAliases[$rawCity]]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = (string) $this->input('role', '');
        $isWizardPerusahaan = $role === User::ROLE_PERUSAHAAN && $this->input('form_mode') === 'wizard_v2';
        $tipeUsaha = (string) $this->input('tipe_usaha', '');

        $rules = [
            'role' => [
                'required',
                'string',
                Rule::in([User::ROLE_PENCARI_KERJA, User::ROLE_PERUSAHAAN]),
            ],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => array_filter([
                'required',
                'string',
                'min:8',
                $isWizardPerusahaan ? 'confirmed' : null,
            ]),
            'password_confirmation' => ['sometimes', 'same:password'],

            // Profil Pencari Kerja
            'nama_lengkap' => ['required_if:role,pencari_kerja', 'nullable', 'string', 'max:255'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'domisili' => ['nullable', 'string', 'max:255'],
            'pendidikan_terakhir' => [
                'nullable',
                'string',
                Rule::in(array_keys(AutoScreeningService::EDUCATION_LEVELS)),
            ],
            'pengalaman_tahun' => ['nullable', 'integer', 'min:0', 'max:60'],
            'daftar_skill' => ['nullable', 'array'],
            'daftar_skill.*' => ['string', 'max:100'],
        ];

        if ($isWizardPerusahaan) {
            $ajatapparengCities = array_keys(config('sulawesi.ajatappareng', []));

            $rules = array_merge($rules, [
                'form_mode' => ['required', 'string', Rule::in(['wizard_v2'])],
                'tipe_usaha' => ['required', 'string', Rule::in([Perusahaan::TIPE_PERUSAHAAN, Perusahaan::TIPE_UMKM])],

                // Tahap 1: Akun & PIC/Owner
                'nama_pic' => ['required', 'string', 'max:255'],
                'jabatan_pic' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'string', 'max:150']
                    : ['nullable', 'string', 'max:150'],
                'no_whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)[0-9]{8,15}$/'],

                // Tahap 2: Profil & Identitas
                'nama_perusahaan' => ['required', 'string', 'max:255'],
                'logo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
                'bidang_industri' => ['required', 'string', 'max:255'],
                'skala_perusahaan' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'string', 'max:60']
                    : ['nullable', 'string', 'max:60'],
                'deskripsi_perusahaan' => ['required', 'string', 'min:20', 'max:3000'],
                'website_url' => ['nullable', 'url', 'max:255'],
                'media_sosial' => ['nullable', 'string', 'max:255'],
                'email_kontak' => ['nullable', 'string', 'email', 'max:255'],

                // Tahap 3: Lokasi Wilayah Ajatappareng (Sulawesi Selatan)
                'provinsi' => ['required', 'string', Rule::in(['Sulawesi Selatan'])],
                'kabupaten_kota' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::in($ajatapparengCities),
                ],
                'alamat' => ['required', 'string', 'max:1000'],
                'google_maps_url' => $tipeUsaha === Perusahaan::TIPE_UMKM
                    ? ['required', 'url', 'max:500']
                    : ['nullable', 'url', 'max:500'],

                // Tahap 4: Legalitas & Pakta Integritas
                'bentuk_badan_usaha' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'string', Rule::in(['PT', 'CV', 'Yayasan', 'BUMN/Instansi Pemerintah'])]
                    : ['nullable', 'string', 'max:60'],
                'nib' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'digits:13']
                    : ['nullable', 'digits:13'],
                'npwp' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'digits:16']
                    : ['nullable', 'digits:16'],
                'dokumen_nib_sk' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                    : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'dokumen_id_hrd' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                    ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                    : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'dokumen_ktp_owner' => $tipeUsaha === Perusahaan::TIPE_UMKM
                    ? ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120']
                    : ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'dokumen_bukti_usaha' => $tipeUsaha === Perusahaan::TIPE_UMKM
                    ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                    : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'pakta_integritas' => ['accepted'],
            ]);
        } else {
            // Backward compatibility (Registrasi dasar Fase 1 & Pencari Kerja)
            $rules = array_merge($rules, [
                'nama_perusahaan' => ['required_if:role,perusahaan', 'nullable', 'string', 'max:255'],
                'bidang_industri' => ['required_if:role,perusahaan', 'nullable', 'string', 'max:255'],
                'alamat' => ['required_if:role,perusahaan', 'nullable', 'string'],
                'email_kontak' => ['nullable', 'string', 'email', 'max:255'],
            ]);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Peran akun wajib dipilih.',
            'role.in' => 'Peran akun hanya diperbolehkan untuk Pencari Kerja atau Perusahaan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok.',
            'nama_lengkap.required_if' => 'Nama lengkap wajib diisi untuk Pencari Kerja.',
            'nama_perusahaan.required' => 'Nama perusahaan atau nama usaha wajib diisi.',
            'nama_perusahaan.required_if' => 'Nama perusahaan wajib diisi untuk Perusahaan.',
            'bidang_industri.required' => 'Bidang industri atau kategori usaha wajib diisi.',
            'bidang_industri.required_if' => 'Bidang industri wajib diisi untuk Perusahaan.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'alamat.required_if' => 'Alamat perusahaan wajib diisi untuk Perusahaan.',
            'tipe_usaha.required' => 'Jenis penyedia kerja (Perusahaan/Instansi atau UMKM) wajib dipilih.',
            'tipe_usaha.in' => 'Pilihan jenis usaha tidak valid.',
            'nama_pic.required' => 'Nama PIC / Pemilik usaha wajib diisi.',
            'jabatan_pic.required' => 'Jabatan PIC HRD wajib diisi untuk Perusahaan/Instansi.',
            'no_whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'no_whatsapp.regex' => 'Format nomor WhatsApp tidak valid (gunakan awalan 08/+62 dengan 10-16 digit angka).',
            'logo.required' => 'Logo perusahaan atau foto tampak depan usaha wajib diunggah.',
            'logo.image' => 'Berkas logo wajib berupa gambar.',
            'logo.mimes' => 'Format logo wajib JPG atau PNG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'skala_perusahaan.required' => 'Skala jumlah karyawan wajib dipilih.',
            'deskripsi_perusahaan.required' => 'Deskripsi profil usaha wajib diisi.',
            'deskripsi_perusahaan.min' => 'Deskripsi profil usaha minimal 20 karakter.',
            'website_url.url' => 'Format tautan website resmi tidak valid (awali dengan https:// atau http://).',
            'provinsi.required' => 'Provinsi Sulawesi Selatan wajib dipilih.',
            'provinsi.in' => 'Cakupan lokasi hanya tersedia untuk 6 Wilayah Ajatappareng (Sulawesi Selatan).',
            'kabupaten_kota.required' => 'Wilayah Ajatappareng (Kabupaten / Kota) wajib dipilih.',
            'kabupaten_kota.in' => 'Kabupaten / Kota hanya tersedia untuk 6 Wilayah Ajatappareng (Kota Parepare, Kab. Pinrang, Kab. Sidrap, Kab. Barru, Kab. Soppeng, dan Kab. Enrekang).',
            'google_maps_url.required' => 'Tautan Google Maps wajib diisi untuk verifikasi lokasi UMKM.',
            'google_maps_url.url' => 'Format tautan Google Maps tidak valid.',
            'bentuk_badan_usaha.required' => 'Bentuk badan usaha wajib dipilih.',
            'bentuk_badan_usaha.in' => 'Bentuk badan usaha tidak valid.',
            'nib.required' => 'Nomor Induk Berusaha (NIB) 13 digit wajib diisi untuk Perusahaan/Instansi.',
            'nib.digits' => 'NIB harus terdiri dari tepat 13 digit angka.',
            'npwp.required' => 'NPWP Perusahaan 16 digit wajib diisi.',
            'npwp.digits' => 'NPWP Perusahaan harus terdiri dari tepat 16 digit angka.',
            'dokumen_nib_sk.required' => 'Dokumen Sertifikat NIB / SK Kemenkumham wajib diunggah.',
            'dokumen_nib_sk.mimes' => 'Dokumen NIB / SK Kemenkumham wajib berformat PDF, JPG, atau PNG.',
            'dokumen_nib_sk.max' => 'Ukuran dokumen NIB / SK Kemenkumham maksimal 5 MB.',
            'dokumen_id_hrd.required' => 'Dokumen ID Card HRD / Surat Tugas wajib diunggah.',
            'dokumen_id_hrd.mimes' => 'Dokumen ID Card HRD wajib berformat PDF, JPG, atau PNG.',
            'dokumen_id_hrd.max' => 'Ukuran dokumen ID Card HRD maksimal 5 MB.',
            'dokumen_ktp_owner.required' => 'Foto KTP Pemilik Usaha wajib diunggah untuk verifikasi UMKM.',
            'dokumen_ktp_owner.mimes' => 'Foto KTP Pemilik Usaha wajib berformat JPG atau PNG.',
            'dokumen_ktp_owner.max' => 'Ukuran foto KTP Pemilik Usaha maksimal 5 MB.',
            'dokumen_bukti_usaha.required' => 'Bukti keberadaan usaha (Foto Tempat Usaha/Produk/SKU) wajib diunggah.',
            'dokumen_bukti_usaha.mimes' => 'Bukti keberadaan usaha wajib berformat PDF, JPG, atau PNG.',
            'dokumen_bukti_usaha.max' => 'Ukuran bukti keberadaan usaha maksimal 5 MB.',
            'pakta_integritas.accepted' => 'Anda wajib menyetujui Pakta Integritas Anti-Penipuan Kerja.',
        ];
    }
}
