<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAkunRequest;
use App\Http\Requests\Admin\VerifikasiPerusahaanRequest;
use App\Models\Lamaran;
use App\Models\LaporanPengaduan;
use App\Models\LogSistem;
use App\Models\Perusahaan;
use App\Models\User;
use App\Models\VerifikasiLowongan;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PrivateFileService $privateFileService,
    ) {}

    public function index(Request $request): View
    {
        $query = User::query()
            ->with(['perusahaan.dokumenPerusahaans'])
            ->latest();

        if ($role = trim((string) $request->query('role', ''))) {
            if (in_array($role, [User::ROLE_PENCARI_KERJA, User::ROLE_PERUSAHAAN, User::ROLE_ADMIN], true)) {
                $query->where('role', $role);
            }
        }

        $status = trim((string) $request->query('status', ''));
        if ($status === 'aktif') {
            $query->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('aktif', false);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('admin.akun.index', [
            'users' => $query->paginate(15),
        ]);
    }

    public function update(UpdateAkunRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        $validated = $request->validated();
        $oldPhotoPath = $user->foto_profil_path;
        $newPhotoPath = null;

        if ($request->hasFile('foto_profil')) {
            $newPhotoPath = $this->privateFileService->storeAvatar($request->file('foto_profil'));
        }

        $removePhoto = $request->boolean('hapus_foto') && $newPhotoPath === null;

        DB::transaction(function () use ($admin, $user, $validated, $newPhotoPath, $removePhoto): void {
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

            $user->update($payload);

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'update_akun',
                aktivitasHasil: "Admin memperbarui data akun {$user->email}.",
                target: $user->name,
                entitas: 'users',
                entitasId: $user->id,
                statusBadge: 'Diperbarui',
                metadata: [
                    'role' => $user->role,
                    'password_diubah' => ! empty($validated['password']),
                ],
            );
        });

        if (($newPhotoPath !== null || $removePhoto) && ! empty($oldPhotoPath)) {
            $this->privateFileService->deletePublicFile($oldPhotoPath);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data akun berhasil diperbarui.',
                'data' => $user->fresh(),
            ]);
        }

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $admin = $request->user();

        if ($user->id === $admin->id) {
            $message = 'Admin tidak diperbolehkan menghapus akun sendiri.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['user' => $message]);
        }

        $deletedName = $user->name;
        $publicFiles = [];
        $localFiles = [];

        if (! empty($user->foto_profil_path)) {
            $publicFiles[] = $user->foto_profil_path;
        }

        $perusahaan = $user->perusahaan()->with('dokumenPerusahaans')->first();
        if ($perusahaan !== null) {
            if (! empty($perusahaan->logo_path)) {
                $publicFiles[] = $perusahaan->logo_path;
            }
            foreach ($perusahaan->dokumenPerusahaans as $dok) {
                if (! empty($dok->file_path)) {
                    $localFiles[] = $dok->file_path;
                }
            }
        }

        $pelamar = $user->pencariKerja()->with('cvs')->first();
        if ($pelamar !== null) {
            foreach ($pelamar->cvs as $cv) {
                if (! empty($cv->file_path)) {
                    $localFiles[] = $cv->file_path;
                }
            }
        }

        DB::transaction(function () use ($user, $perusahaan, $pelamar): void {
            $userId = $user->id;
            $perusahaanId = $perusahaan?->id;
            $dokumenIds = $perusahaan !== null ? $perusahaan->dokumenPerusahaans->pluck('id')->all() : [];
            $lowonganIds = $perusahaan !== null ? $perusahaan->lowongans()->pluck('id')->all() : [];
            $verifIds = ! empty($lowonganIds)
                ? VerifikasiLowongan::query()->whereIn('lowongan_id', $lowonganIds)->pluck('id')->all()
                : [];

            $pelamarId = $pelamar?->id;
            $cvIds = $pelamar !== null ? $pelamar->cvs->pluck('id')->all() : [];

            $lamaranIds = [];
            $laporanIds = [];

            if ($pelamarId !== null || ! empty($lowonganIds)) {
                $lamaranIds = Lamaran::query()
                    ->where(function ($query) use ($pelamarId, $lowonganIds): void {
                        if ($pelamarId !== null) {
                            $query->where('pencari_kerja_id', $pelamarId);
                        }
                        if (! empty($lowonganIds)) {
                            if ($pelamarId !== null) {
                                $query->orWhereIn('lowongan_id', $lowonganIds);
                            } else {
                                $query->whereIn('lowongan_id', $lowonganIds);
                            }
                        }
                    })
                    ->pluck('id')
                    ->all();

                $laporanIds = LaporanPengaduan::query()
                    ->where(function ($query) use ($pelamarId, $lowonganIds): void {
                        if ($pelamarId !== null) {
                            $query->where('pencari_kerja_id', $pelamarId);
                        }
                        if (! empty($lowonganIds)) {
                            if ($pelamarId !== null) {
                                $query->orWhereIn('lowongan_id', $lowonganIds);
                            } else {
                                $query->whereIn('lowongan_id', $lowonganIds);
                            }
                        }
                    })
                    ->pluck('id')
                    ->all();
            }

            if (! empty($lamaranIds)) {
                Lamaran::query()->whereIn('id', $lamaranIds)->delete();
            }

            LogSistem::query()
                ->where(function ($query) use (
                    $userId,
                    $perusahaanId,
                    $dokumenIds,
                    $lowonganIds,
                    $verifIds,
                    $pelamarId,
                    $cvIds,
                    $lamaranIds,
                    $laporanIds,
                ): void {
                    $query->where('user_id', $userId)
                        ->orWhere(function ($q) use ($userId): void {
                            $q->where('entitas', 'users')->where('entitas_id', $userId);
                        });

                    if ($perusahaanId !== null) {
                        $query->orWhere(function ($q) use ($perusahaanId): void {
                            $q->where('entitas', 'perusahaans')->where('entitas_id', $perusahaanId);
                        });
                    }

                    $entityMap = [
                        'dokumen_perusahaans' => $dokumenIds,
                        'lowongans' => $lowonganIds,
                        'verifikasi_lowongans' => $verifIds,
                        'cvs' => $cvIds,
                        'lamarans' => $lamaranIds,
                        'laporan_pengaduans' => $laporanIds,
                    ];

                    if ($pelamarId !== null) {
                        $entityMap['pencari_kerjas'] = [$pelamarId];
                    }

                    foreach ($entityMap as $entitas => $ids) {
                        if (! empty($ids)) {
                            $query->orWhere(function ($q) use ($entitas, $ids): void {
                                $q->where('entitas', $entitas)->whereIn('entitas_id', $ids);
                            });
                        }
                    }
                })
                ->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }

            $user->delete();
        });

        foreach (array_unique($publicFiles) as $path) {
            $this->privateFileService->deletePublicFile($path);
        }

        foreach (array_unique($localFiles) as $path) {
            $this->privateFileService->deleteLocalFile($path);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Akun {$deletedName} beserta seluruh data dan log terkait berhasil dihapus.",
            ]);
        }

        return back()->with('success', "Akun {$deletedName} beserta seluruh data dan log terkait berhasil dihapus.");
    }

    public function toggleAktif(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $admin = $request->user();

        if ($user->id === $admin->id) {
            $message = 'Admin tidak diperbolehkan menonaktifkan akun sendiri.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['user' => $message]);
        }

        $newStatus = ! $user->aktif;

        DB::transaction(function () use ($admin, $user, $newStatus): void {
            $user->update(['aktif' => $newStatus]);

            $badge = $newStatus ? 'Aktif' : 'Dinonaktifkan';

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'toggle_aktif_akun',
                aktivitasHasil: $newStatus
                    ? "Akun {$user->email} diaktifkan kembali oleh Admin."
                    : "Akun {$user->email} dinonaktifkan oleh Admin.",
                target: $user->name,
                entitas: 'users',
                entitasId: $user->id,
                statusBadge: $badge,
                metadata: ['aktif' => $newStatus, 'role' => $user->role],
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $newStatus ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.',
                'data' => $user->fresh(),
            ]);
        }

        return back()->with('success', $newStatus ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }

    public function verifikasiPerusahaan(
        VerifikasiPerusahaanRequest $request,
        Perusahaan $perusahaan,
    ): JsonResponse|RedirectResponse {
        $admin = $request->user();
        $validated = $request->validated();
        $status = $validated['status_verifikasi'];
        $catatan = $validated['catatan'] ?? null;

        $perusahaan->loadMissing('user');

        DB::transaction(function () use ($admin, $perusahaan, $status, $catatan): void {
            $perusahaan->update(['status_verifikasi' => $status]);

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'verifikasi_perusahaan',
                aktivitasHasil: "Verifikasi perusahaan '{$perusahaan->nama_perusahaan}' ditetapkan menjadi {$status}."
                    .($catatan ? " Catatan: {$catatan}" : ''),
                target: $perusahaan->nama_perusahaan,
                entitas: 'perusahaans',
                entitasId: $perusahaan->id,
                statusBadge: $status,
                metadata: ['catatan' => $catatan],
            );

            if ($perusahaan->user !== null) {
                $this->auditLogService->notify(
                    user: $perusahaan->user,
                    judul: $status === 'Terverifikasi'
                        ? 'Akun Perusahaan Terverifikasi'
                        : 'Verifikasi Perusahaan Ditolak',
                    pesan: $status === 'Terverifikasi'
                        ? "Selamat! Akun perusahaan '{$perusahaan->nama_perusahaan}' telah diverifikasi oleh Admin."
                        : "Verifikasi perusahaan '{$perusahaan->nama_perusahaan}' ditolak.".($catatan ? " Catatan: {$catatan}" : ''),
                    tipe: 'verifikasi',
                    tautan: '/perusahaan/dashboard',
                );
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status verifikasi perusahaan diperbarui menjadi {$status}.",
                'data' => $perusahaan->fresh(),
            ]);
        }

        return back()->with('success', "Status verifikasi perusahaan diperbarui menjadi {$status}.");
    }
}
