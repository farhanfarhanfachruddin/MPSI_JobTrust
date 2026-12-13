<?php

namespace App\Http\Requests\Perusahaan;

use App\Models\Lowongan;
use App\Services\AutoScreeningService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLowonganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPerusahaan() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['skill_wajib', 'soft_skills'] as $skillField) {
            if (is_string($this->input($skillField))) {
                $items = array_values(array_filter(
                    array_map('trim', explode(',', (string) $this->input($skillField))),
                    fn (string $s): bool => $s !== '',
                ));
                $this->merge([$skillField => $items]);
            }
        }

        foreach (['gaji_min', 'gaji_max'] as $salaryField) {
            if ($this->input($salaryField) === '' || $this->input($salaryField) === null) {
                $this->merge([$salaryField => null]);
            }
        }

        if ($this->input('form_mode') === 'lengkap_v2') {
            $this->merge([
                'terbuka_fresh_graduate' => $this->boolean('terbuka_fresh_graduate'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isDetailed = $this->input('form_mode') === 'lengkap_v2';

        $gajiMaxRules = ['nullable', 'integer', 'min:0'];
        if ($this->filled('gaji_min')) {
            $gajiMaxRules[] = 'gte:gaji_min';
        }

        if ($isDetailed) {
            $ajatapparengCities = array_keys(config('sulawesi.ajatappareng', []));
            $allowedLokasi = array_merge(
                $ajatapparengCities,
                array_map(fn (string $kota): string => $kota.', Sulawesi Selatan', $ajatapparengCities),
                ['Kabupaten Pinrang', 'Kabupaten Sidenreng Rappang', 'Kabupaten Sidenreng Rappang (Sidrap)', 'Kabupaten Barru', 'Kabupaten Soppeng', 'Kabupaten Enrekang'],
            );

            return [
                'form_mode' => ['required', 'string', Rule::in(['lengkap_v2'])],
                'judul' => ['required', 'string', 'max:255'],
                'jumlah_kebutuhan' => ['required', 'integer', 'min:1', 'max:500'],
                'deskripsi' => ['required', 'string', 'min:30'],
                'tanggung_jawab' => ['required', 'string', 'min:5'],
                'min_pendidikan' => ['required', 'string', Rule::in(array_keys(AutoScreeningService::EDUCATION_LEVELS))],
                'jurusan_pendidikan' => ['nullable', 'string', 'max:150'],
                'skill_wajib' => ['required', 'array', 'min:1'],
                'skill_wajib.*' => ['required', 'string', 'max:100'],
                'soft_skills' => ['nullable', 'array'],
                'soft_skills.*' => ['required', 'string', 'max:100'],
                'min_pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:40'],
                'terbuka_fresh_graduate' => ['boolean'],
                'gaji_min' => ['nullable', 'integer', 'min:0'],
                'gaji_max' => $gajiMaxRules,
                'tunjangan_fasilitas' => ['nullable', 'string', 'max:2000'],
                'lokasi_kerja' => ['required', 'string', 'max:255', Rule::in($allowedLokasi)],
                'sistem_kerja' => ['required', 'string', Rule::in(Lowongan::SISTEM_KERJA_OPTIONS)],
                'jenis_kerja' => ['required', 'string', Rule::in(Lowongan::JENIS_KERJA_OPTIONS)],
                'jam_kerja' => ['required', 'string', 'max:120'],
                'masa_kontrak' => ['nullable', 'string', 'max:80'],
                'dokumen_persyaratan' => ['required', 'string', 'max:2000'],
                'kontak_pendaftaran' => ['nullable', 'string', 'max:255'],
                'batas_waktu' => ['required', 'date', 'after:today'],
                'tahapan_seleksi' => ['required', 'string', 'max:2000'],
                'batas_skor_minimal' => ['required', 'numeric', 'min:0', 'max:100'],
                'simpan_draft' => ['nullable', 'boolean'],
            ];
        }

        // Backward compatibility untuk payload legacy (Fase 2 & 3B tests)
        return [
            'judul' => ['required', 'string', 'max:255'],
            'jumlah_kebutuhan' => ['nullable', 'integer', 'min:1', 'max:500'],
            'deskripsi' => ['required', 'string'],
            'tanggung_jawab' => ['nullable', 'string'],
            'jurusan_pendidikan' => ['nullable', 'string', 'max:150'],
            'soft_skills' => ['nullable', 'array'],
            'soft_skills.*' => ['string', 'max:100'],
            'terbuka_fresh_graduate' => ['nullable', 'boolean'],
            'gaji_min' => ['nullable', 'integer', 'min:0'],
            'gaji_max' => $gajiMaxRules,
            'tunjangan_fasilitas' => ['nullable', 'string', 'max:2000'],
            'lokasi_kerja' => ['required', 'string', 'max:255'],
            'sistem_kerja' => ['nullable', 'string', Rule::in(Lowongan::SISTEM_KERJA_OPTIONS)],
            'jenis_kerja' => ['nullable', 'string', Rule::in(Lowongan::JENIS_KERJA_OPTIONS)],
            'jam_kerja' => ['nullable', 'string', 'max:120'],
            'masa_kontrak' => ['nullable', 'string', 'max:80'],
            'dokumen_persyaratan' => ['nullable', 'string', 'max:2000'],
            'kontak_pendaftaran' => ['nullable', 'string', 'max:255'],
            'tahapan_seleksi' => ['nullable', 'string', 'max:2000'],
            'batas_waktu' => ['required', 'date'],
            'min_pendidikan' => ['required', 'string', Rule::in(array_keys(AutoScreeningService::EDUCATION_LEVELS))],
            'min_pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:60'],
            'skill_wajib' => ['required', 'array', 'min:1'],
            'skill_wajib.*' => ['required', 'string', 'max:100'],
            'batas_skor_minimal' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'simpan_draft' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Nama jabatan / judul lowongan wajib diisi.',
            'jumlah_kebutuhan.required' => 'Jumlah kebutuhan tenaga kerja wajib diisi.',
            'jumlah_kebutuhan.min' => 'Jumlah kebutuhan minimal 1 orang.',
            'deskripsi.required' => 'Deskripsi pekerjaan wajib diisi.',
            'deskripsi.min' => 'Deskripsi pekerjaan minimal 30 karakter.',
            'tanggung_jawab.required' => 'Tanggung jawab / jobdesk pekerjaan wajib dipilih atau diisi.',
            'tanggung_jawab.min' => 'Tanggung jawab / jobdesk pekerjaan minimal 5 karakter.',
            'gaji_max.gte' => 'Gaji maksimal tidak boleh lebih kecil dari gaji minimal.',
            'lokasi_kerja.in' => 'Lokasi kerja hanya tersedia untuk 6 Wilayah Ajatappareng (Kota Parepare, Kab. Pinrang, Kab. Sidrap, Kab. Barru, Kab. Soppeng, dan Kab. Enrekang).',
            'sistem_kerja.in' => 'Sistem kerja harus berupa WFO, WFH, Hybrid, atau Penempatan Luar Kota.',
            'jenis_kerja.in' => 'Jenis kerja harus berupa Full-time, Part-time, Kontrak, atau Magang.',
            'jam_kerja.required' => 'Jam kerja wajib dipilih.',
            'dokumen_persyaratan.required' => 'Dokumen persyaratan yang harus disiapkan pelamar wajib diisi.',
            'batas_waktu.required' => 'Batas waktu pendaftaran wajib diisi.',
            'batas_waktu.after' => 'Batas waktu pendaftaran harus setelah hari ini.',
            'tahapan_seleksi.required' => 'Urutan tahapan seleksi wajib diisi.',
            'skill_wajib.required' => 'Keahlian wajib (Hard Skills) minimal berisi 1 keahlian.',
            'skill_wajib.min' => 'Keahlian wajib (Hard Skills) minimal berisi 1 keahlian.',
        ];
    }
}
