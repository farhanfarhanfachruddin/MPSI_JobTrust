<?php

namespace App\Http\Requests\Pelamar;

use Illuminate\Foundation\Http\FormRequest;

class StoreCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPencariKerja() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'max:20480',
            ],
            'ringkasan_teks' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Berkas CV wajib diunggah.',
            'file.mimetypes' => 'Format berkas CV hanya mendukung PDF atau DOCX.',
            'file.max' => 'Ukuran berkas CV maksimal 20 MB.',
        ];
    }
}
