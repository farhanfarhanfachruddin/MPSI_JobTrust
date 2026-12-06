<?php

namespace App\Http\Requests\Perusahaan;

use Closure;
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sulawesi = config('sulawesi.provinsi', []);
        $provinsiList = array_keys($sulawesi);

        return [
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'bidang_industri' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:1000'],
            'email_kontak' => ['required', 'string', 'email', 'max:255'],

            // Foto / Logo Perusahaan
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],

            // Detail Registrasi & Lokasi Sulawesi
            'nama_pic' => ['nullable', 'string', 'max:255'],
            'jabatan_pic' => ['nullable', 'string', 'max:150'],
            'no_whatsapp' => ['nullable', 'string', 'regex:/^(\+?62|0)[0-9]{8,15}$/'],
            'provinsi' => ['nullable', 'string', Rule::in($provinsiList)],
            'kabupaten_kota' => [
                'nullable',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($sulawesi): void {
                    $provinsi = (string) $this->input('provinsi', '');
                    if ($provinsi !== '' && isset($sulawesi[$provinsi]) && $value !== null && $value !== '' && ! in_array($value, $sulawesi[$provinsi], true)) {
                        $fail('Kabupaten/Kota yang dipilih tidak termasuk dalam provinsi '.$provinsi.'.');
                    }
                },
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
            'provinsi.in' => 'Cakupan lokasi hanya tersedia untuk 6 provinsi di Pulau Sulawesi.',
            'nib.digits' => 'NIB harus terdiri dari tepat 13 digit angka.',
            'npwp.digits' => 'NPWP harus terdiri dari tepat 16 digit angka.',
            'website_url.url' => 'Format tautan website resmi tidak valid (awali dengan https:// atau http://).',
            'google_maps_url.url' => 'Format tautan Google Maps tidak valid.',
        ];
    }
}
