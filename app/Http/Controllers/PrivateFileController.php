<?php

namespace App\Http\Controllers;

use App\Models\Cv;
use App\Models\DokumenPerusahaan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\PrivateFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $privateFileService,
    ) {}

    public function downloadCv(Request $request, Cv $cv): StreamedResponse
    {
        return $this->privateFileService->downloadCv($request->user(), $cv);
    }

    public function downloadLegalitas(Request $request, DokumenPerusahaan $dokumen): StreamedResponse
    {
        return $this->privateFileService->downloadLegalitas($request->user(), $dokumen);
    }

    public function showLogo(Perusahaan $perusahaan): StreamedResponse
    {
        if (empty($perusahaan->logo_path) || ! Storage::disk('public')->exists($perusahaan->logo_path)) {
            abort(404, 'Logo usaha tidak ditemukan.');
        }

        return Storage::disk('public')->response($perusahaan->logo_path);
    }

    public function showAvatar(User $user): StreamedResponse
    {
        if (empty($user->foto_profil_path) || ! Storage::disk('public')->exists($user->foto_profil_path)) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return Storage::disk('public')->response($user->foto_profil_path);
    }
}
