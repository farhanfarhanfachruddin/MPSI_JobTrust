<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelamar\UpdateProfilPelamarRequest;
use App\Services\PrivateFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $privateFileService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $pelamar = $user->pencariKerja()->firstOrCreate(
            ['user_id' => $user->id],
            ['nama_lengkap' => $user->name],
        );

        $cvs = $pelamar->cvs()
            ->orderByDesc('is_aktif')
            ->latest('tgl_unggah')
            ->get();

        return view('pelamar.profil', [
            'pelamar' => $pelamar,
            'cvs' => $cvs,
            'profileCompleteness' => DashboardController::calculateCompleteness($pelamar),
        ]);
    }

    public function update(UpdateProfilPelamarRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldPhotoPath = $user->foto_profil_path;
        $newPhotoPath = null;

        if ($request->hasFile('foto_profil')) {
            $newPhotoPath = $this->privateFileService->storeAvatar($request->file('foto_profil'));
        }

        $removePhoto = $request->boolean('hapus_foto') && $newPhotoPath === null;

        $pelamar = DB::transaction(function () use ($user, $validated, $newPhotoPath, $removePhoto) {
            $userPayload = ['name' => $validated['nama_lengkap']];
            if ($newPhotoPath !== null) {
                $userPayload['foto_profil_path'] = $newPhotoPath;
            } elseif ($removePhoto) {
                $userPayload['foto_profil_path'] = null;
            }

            $user->update($userPayload);

            return $user->pencariKerja()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'no_telp' => $validated['no_telp'] ?? null,
                    'domisili' => $validated['domisili'],
                    'pendidikan_terakhir' => $validated['pendidikan_terakhir'],
                    'pengalaman_tahun' => (int) $validated['pengalaman_tahun'],
                    'daftar_skill' => array_values($validated['daftar_skill']),
                ],
            );
        });

        if (($newPhotoPath !== null || $removePhoto) && ! empty($oldPhotoPath)) {
            $this->privateFileService->deletePublicFile($oldPhotoPath);
        }

        $user->unsetRelation('pencariKerja');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profil kualifikasi pelamar berhasil diperbarui.',
                'data' => $pelamar->fresh(),
            ]);
        }

        return back()->with('success', 'Profil kualifikasi pelamar berhasil diperbarui.');
    }
}
