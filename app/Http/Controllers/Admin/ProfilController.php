<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfilAdminRequest;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $privateFileService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function show(Request $request): View
    {
        return view('admin.profil', [
            'admin' => $request->user(),
        ]);
    }

    public function update(UpdateProfilAdminRequest $request): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        $validated = $request->validated();
        $oldPhotoPath = $admin->foto_profil_path;
        $newPhotoPath = null;

        if ($request->hasFile('foto_profil')) {
            $newPhotoPath = $this->privateFileService->storeAvatar($request->file('foto_profil'));
        }

        $removePhoto = $request->boolean('hapus_foto') && $newPhotoPath === null;

        DB::transaction(function () use ($admin, $validated, $newPhotoPath, $removePhoto): void {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }

            if ($newPhotoPath !== null) {
                $payload['foto_profil_path'] = $newPhotoPath;
            } elseif ($removePhoto) {
                $payload['foto_profil_path'] = null;
            }

            $admin->update($payload);

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'update_profil_admin',
                aktivitasHasil: "Admin memperbarui profil akun ({$admin->email}).",
                target: $admin->name,
                entitas: 'users',
                entitasId: $admin->id,
                statusBadge: 'Diperbarui',
            );
        });

        if (($newPhotoPath !== null || $removePhoto) && ! empty($oldPhotoPath)) {
            $this->privateFileService->deletePublicFile($oldPhotoPath);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profil admin berhasil diperbarui.',
                'data' => $admin->fresh(),
            ]);
        }

        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }
}
