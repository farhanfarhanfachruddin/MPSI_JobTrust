<?php

namespace App\Http\Requests\Perusahaan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilPerusahaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPerusahaan() ?? false;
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
        $ajatapparengCities = array_keys(config('sulawesi.ajatappareng', []));

        return [
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'bidang_industri' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:1000'],
            'email_kontak' => ['required', 'string', 'email', 'max:255'],

            // Foto / Logo Perusahaan
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],

            // Detail Registrasi & Lokasi Wilayah Ajatappareng
            'nama_pic' => ['nullable', 'string', 'max:255'],
            'jabatan_pic' => ['nullable', 'string', 'max:150'],
            'no_whatsapp' => ['nullable', 'string', 'regex:/^(\+?62|0)[0-9]{8,15}$/'],
            'provinsi' => ['nullable', 'string', Rule::in(['Sulawesi Selatan'])],
            'kabupaten_kota' => [
                'nullable',
                'string',
                'max:100',
                Rule::in($ajatapparengCities),
            ],
            'bentuk_badan_usaha' => ['nullable', 'string', 'max:60'],
            'skala_perusahaan' => ['nullable', 'string', 'max:60'],
            'nib' => ['nullable', 'digits:13'],
            'npwp' => ['nullable', 'digits:16'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'media_sosial' => ['nullable', 'string', 'max:255'],
            'google_maps_url' => ['nullable', 'url', 'max:500'],
            'deskripsi_perusahaan' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.image' => 'Foto/logo perusahaan harus berupa file gambar.',
            'logo.mimes' => 'Foto/logo perusahaan wajib berformat JPG atau PNG.',
            'logo.max' => 'Ukuran foto/logo perusahaan maksimal 2 MB.',
            'no_whatsapp.regex' => 'Format nomor WhatsApp tidak valid (gunakan awalan 08/+62 dengan 10-16 digit angka).',
            'provinsi.in' => 'Cakupan lokasi hanya tersedia untuk 6 Wilayah Ajatappareng (Sulawesi Selatan).',
            'kabupaten_kota.in' => 'Kabupaten / Kota hanya tersedia untuk 6 Wilayah Ajatappareng (Kota Parepare, Kab. Pinrang, Kab. Sidrap, Kab. Barru, Kab. Soppeng, dan Kab. Enrekang).',
            'nib.digits' => 'NIB harus terdiri dari tepat 13 digit angka.',
            'npwp.digits' => 'NPWP harus terdiri dari tepat 16 digit angka.',
            'website_url.url' => 'Format tautan website resmi tidak valid (awali dengan https:// atau http://).',
            'google_maps_url.url' => 'Format tautan Google Maps tidak valid.',
        ];
    }
}
