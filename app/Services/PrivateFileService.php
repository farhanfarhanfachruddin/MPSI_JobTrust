<?php

namespace App\Services;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\Lamaran;
use App\Models\PencariKerja;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileService
{
    public const MAX_FILE_SIZE_BYTES = 5242880; // 5 MB (5120 KB)

    public const MAX_CV_SIZE_BYTES = 20971520; // 20 MB (20480 KB)

    public const MAX_LOGO_SIZE_BYTES = 2097152; // 2 MB (2048 KB)

    /**
     * @var array<string, string>
     */
    public const ALLOWED_CV_MIMES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    /**
     * @var array<string, string>
     */
    public const ALLOWED_LEGALITAS_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * @var array<string, string>
     */
    public const ALLOWED_LOGO_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * @var list<string>
     */
    public const ALLOWED_JENIS_DOKUMEN = [
        'NIB',
        'SIUP',
        'NPWP',
        'SK_KEMENKUMHAM',
        'ID_CARD_HRD',
        'KTP_OWNER',
        'BUKTI_USAHA',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const COMPANY_ACCESSIBLE_APPLICATION_STATUSES = [
        'Lolos Screening',
        'Wawancara',
        'Diterima',
        'Ditolak Manual',
    ];

    public function storeCv(PencariKerja $pelamar, UploadedFile $file, ?string $ringkasanTeks = null): Cv
    {
        $mime = $this->resolveAndValidateFile(
            $file,
            self::ALLOWED_CV_MIMES,
            'file',
            'Format CV wajib PDF atau DOCX.',
            self::MAX_CV_SIZE_BYTES,
            'Ukuran berkas CV maksimal adalah 20 MB.',
        );
        $extension = self::ALLOWED_CV_MIMES[$mime];
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk('local')->putFileAs('cv', $file, $storedName);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file' => 'Gagal menyimpan berkas CV ke penyimpanan privat.',
            ]);
        }

        $safeOriginalName = basename($file->getClientOriginalName());
        $sizeBytes = (int) $file->getSize();

        return DB::transaction(function () use ($pelamar, $safeOriginalName, $storedPath, $mime, $sizeBytes, $ringkasanTeks): Cv {
            $pelamar->cvs()->where('is_aktif', true)->update(['is_aktif' => false]);

            return $pelamar->cvs()->create([
                'nama_file' => $safeOriginalName,
                'file_path' => $storedPath,
                'mime_type' => $mime,
                'ukuran_byte' => $sizeBytes,
                'ringkasan_teks' => $ringkasanTeks,
                'is_aktif' => true,
                'tgl_unggah' => now(),
            ]);
        });
    }

    public function storeLogo(UploadedFile $file, string $field = 'logo'): string
    {
        $mime = $this->resolveAndValidateFile(
            $file,
            self::ALLOWED_LOGO_MIMES,
            $field,
            'Logo / foto usaha wajib berformat JPG atau PNG.',
            self::MAX_LOGO_SIZE_BYTES,
            'Ukuran logo maksimal adalah 2 MB.',
        );

        $extension = self::ALLOWED_LOGO_MIMES[$mime];
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk('public')->putFileAs('logos', $file, $storedName);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                $field => 'Gagal menyimpan logo usaha.',
            ]);
        }

        return $storedPath;
    }

    public function storeAvatar(UploadedFile $file, string $field = 'foto_profil'): string
    {
        $mime = $this->resolveAndValidateFile(
            $file,
            self::ALLOWED_LOGO_MIMES,
            $field,
            'Foto profil wajib berformat JPG atau PNG.',
            self::MAX_LOGO_SIZE_BYTES,
            'Ukuran foto profil maksimal adalah 2 MB.',
        );

        $extension = self::ALLOWED_LOGO_MIMES[$mime];
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk('public')->putFileAs('avatars', $file, $storedName);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                $field => 'Gagal menyimpan foto profil.',
            ]);
        }

        return $storedPath;
    }

    public function deletePublicFile(?string $path): void
    {
        if (! empty($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function deleteLocalFile(?string $path): void
    {
        if (! empty($path) && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function storeLegalitas(Perusahaan $perusahaan, UploadedFile $file, string $jenisDokumen): DokumenPerusahaan
    {
        if (! in_array($jenisDokumen, self::ALLOWED_JENIS_DOKUMEN, true)) {
            throw ValidationException::withMessages([
                'jenis_dokumen' => 'Jenis dokumen legalitas tidak valid.',
            ]);
        }

        $mime = $this->resolveAndValidateFile(
            $file,
            self::ALLOWED_LEGALITAS_MIMES,
            'file',
            'Format dokumen legalitas wajib PDF, JPG, atau PNG.',
        );

        $extension = self::ALLOWED_LEGALITAS_MIMES[$mime];
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk('local')->putFileAs('legalitas', $file, $storedName);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file' => 'Gagal menyimpan dokumen legalitas ke penyimpanan privat.',
            ]);
        }

        return $perusahaan->dokumenPerusahaans()->create([
            'jenis_dokumen' => $jenisDokumen,
            'nama_file' => basename($file->getClientOriginalName()),
            'file_path' => $storedPath,
            'mime_type' => $mime,
            'ukuran_byte' => (int) $file->getSize(),
        ]);
    }

    public function canAccessCv(User $user, Cv $cv): bool
    {
        if (! $user->aktif) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPencariKerja()) {
            $pelamarId = $user->pencariKerja?->id;

            return $pelamarId !== null && $cv->pencari_kerja_id === $pelamarId;
        }

        if ($user->isPerusahaan()) {
            $perusahaanId = $user->perusahaan?->id;

            if ($perusahaanId === null) {
                return false;
            }

            return Lamaran::query()
                ->where('cv_id', $cv->id)
                ->whereIn('status', self::COMPANY_ACCESSIBLE_APPLICATION_STATUSES)
                ->whereHas('lowongan', fn ($query) => $query->where('perusahaan_id', $perusahaanId))
                ->exists();
        }

        return false;
    }

    public function canAccessLegalitas(User $user, DokumenPerusahaan $dokumen): bool
    {
        if (! $user->aktif) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPerusahaan()) {
            $perusahaanId = $user->perusahaan?->id;

            return $perusahaanId !== null && $dokumen->perusahaan_id === $perusahaanId;
        }

        return false;
    }

    public function downloadCv(User $user, Cv $cv): StreamedResponse
    {
        if (! $this->canAccessCv($user, $cv)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses berkas CV ini.');
        }

        if (empty($cv->file_path) || ! Storage::disk('local')->exists($cv->file_path)) {
            abort(404, 'Berkas CV tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $cv->file_path,
            basename($cv->nama_file),
            ['Content-Type' => $cv->mime_type],
        );
    }

    public function downloadLegalitas(User $user, DokumenPerusahaan $dokumen): StreamedResponse
    {
        if (! $this->canAccessLegalitas($user, $dokumen)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen legalitas ini.');
        }

        if (empty($dokumen->file_path) || ! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404, 'Dokumen legalitas tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $dokumen->file_path,
            basename($dokumen->nama_file),
            ['Content-Type' => $dokumen->mime_type],
        );
    }

    /**
     * @param  array<string, string>  $allowedMimes
     */
    private function resolveAndValidateFile(
        UploadedFile $file,
        array $allowedMimes,
        string $field,
        string $mimeErrorMessage,
        int $maxBytes = self::MAX_FILE_SIZE_BYTES,
        string $sizeErrorMessage = 'Ukuran berkas maksimal adalah 5 MB.',
    ): string {
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                $field => $sizeErrorMessage,
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: '');
        if (! array_key_exists($mime, $allowedMimes)) {
            throw ValidationException::withMessages([
                $field => $mimeErrorMessage,
            ]);
        }

        return $mime;
    }
}
