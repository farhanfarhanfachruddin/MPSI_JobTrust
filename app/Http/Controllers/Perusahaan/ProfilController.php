<?php

namespace App\Http\Controllers\Perusahaan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perusahaan\StoreLegalitasRequest;
use App\Http\Requests\Perusahaan\UpdateProfilPerusahaanRequest;
use App\Services\AuditLogService;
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
        private readonly AuditLogService $auditLogService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $perusahaan = $user->perusahaan()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'nama_perusahaan' => $user->name,
                'bidang_industri' => '-',
                'alamat' => '-',
                'email_kontak' => $user->email,
                'status_verifikasi' => 'Menunggu',
            ],
        );

        $dokumens = $perusahaan->dokumenPerusahaans()->latest()->get();

        return view('perusahaan.profil', [
            'perusahaan' => $perusahaan,
            'dokumens' => $dokumens,
            'ajatapparengMap' => config('sulawesi.ajatappareng', []),
        ]);
    }

    public function update(UpdateProfilPerusahaanRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $existingPerusahaan = $user->perusahaan()->first();

        $oldLogoPath = $existingPerusahaan?->logo_path;
        $oldUserAvatarPath = $user->foto_profil_path;
        $newLogoPath = null;

        if ($request->hasFile('logo')) {
            $newLogoPath = $this->privateFileService->storeLogo($request->file('logo'), 'logo');
        }

        $removeLogo = $request->boolean('hapus_logo') && $newLogoPath === null;

        $optionalFields = [
            'nama_pic',
            'jabatan_pic',
            'no_whatsapp',
            'provinsi',
            'kabupaten_kota',
            'bentuk_badan_usaha',
            'skala_perusahaan',
            'nib',
            'npwp',
            'website_url',
            'media_sosial',
            'google_maps_url',
            'deskripsi_perusahaan',
        ];

        $perusahaan = DB::transaction(function () use ($request, $user, $validated, $newLogoPath, $removeLogo, $optionalFields) {
            $userPayload = ['name' => $validated['nama_perusahaan']];
            if ($newLogoPath !== null || $removeLogo) {
                $userPayload['foto_profil_path'] = null;
            }
            $user->update($userPayload);

            $companyPayload = [
                'nama_perusahaan' => $validated['nama_perusahaan'],
                'bidang_industri' => $validated['bidang_industri'],
                'alamat' => $validated['alamat'],
                'email_kontak' => $validated['email_kontak'],
            ];

            if ($newLogoPath !== null) {
                $companyPayload['logo_path'] = $newLogoPath;
            } elseif ($removeLogo) {
                $companyPayload['logo_path'] = null;
            }

            foreach ($optionalFields as $field) {
                if ($request->exists($field)) {
                    $val = $validated[$field] ?? null;
                    $companyPayload[$field] = ($val === '') ? null : $val;
                }
            }

            return $user->perusahaan()->updateOrCreate(
                ['user_id' => $user->id],
                $companyPayload,
            );
        });

        if (($newLogoPath !== null || $removeLogo) && ! empty($oldLogoPath)) {
            $this->privateFileService->deletePublicFile($oldLogoPath);
        }

        if (($newLogoPath !== null || $removeLogo) && ! empty($oldUserAvatarPath)) {
            $this->privateFileService->deletePublicFile($oldUserAvatarPath);
        }

        $user->unsetRelation('perusahaan');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profil perusahaan berhasil diperbarui.',
                'data' => $perusahaan->fresh(),
            ]);
        }

        return back()->with('success', 'Profil perusahaan berhasil diperbarui.');
    }

    public function storeLegalitas(StoreLegalitasRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $perusahaan = $user->perusahaan()->first();
        if ($perusahaan === null) {
            abort(422, 'Profil perusahaan belum tersedia.');
        }

        $dokumen = $this->privateFileService->storeLegalitas(
            $perusahaan,
            $request->file('file'),
            $request->validated('jenis_dokumen'),
        );

        $this->auditLogService->record(
            user: $user,
            aktorModul: $perusahaan->nama_perusahaan,
            aksi: 'unggah_legalitas',
            aktivitasHasil: "Mengunggah dokumen legalitas {$dokumen->jenis_dokumen}: {$dokumen->nama_file}",
            target: $perusahaan->nama_perusahaan,
            entitas: 'dokumen_perusahaans',
            entitasId: $dokumen->id,
            statusBadge: $perusahaan->status_verifikasi,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Dokumen legalitas berhasil diunggah.',
                'data' => $dokumen,
            ], 201);
        }

        return back()->with('success', 'Dokumen legalitas berhasil diunggah.');
    }
}
