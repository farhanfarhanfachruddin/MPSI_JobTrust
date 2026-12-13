<?php

namespace App\Http\Requests\Pelamar;

use App\Services\AutoScreeningService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilPelamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPencariKerja() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('daftar_skill'))) {
            $skills = array_values(array_filter(
                array_map('trim', explode(',', $this->input('daftar_skill'))),
                fn (string $s): bool => $s !== '',
            ));
            $this->merge(['daftar_skill' => $skills]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'domisili' => ['required', 'string', 'max:255'],
            'pendidikan_terakhir' => ['required', 'string', Rule::in(array_keys(AutoScreeningService::EDUCATION_LEVELS))],
            'pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:60'],
            'daftar_skill' => ['required', 'array', 'min:1'],
            'daftar_skill.*' => ['required', 'string', 'max:100'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto_profil.image' => 'Foto profil harus berupa file gambar.',
            'foto_profil.mimes' => 'Foto profil wajib berformat JPG atau PNG.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}
