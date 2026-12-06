<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TinjauLowonganRequest;
use App\Http\Requests\Admin\UpdateStatusLowonganRequest;
use App\Models\Lowongan;
use App\Services\AuditLogService;
use App\Services\JobVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiLowonganController extends Controller
{
    public function __construct(
        private readonly JobVerificationService $jobVerificationService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $activeStatus = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $requestedTab = trim((string) $request->query('tab', ''));

        $activeTab = ($requestedTab === 'kelola' || $requestedTab === 'riwayat' || $activeStatus !== '' || $search !== '')
            ? 'kelola'
            : 'antrean';

        $query = Lowongan::query()
            ->with([
                'perusahaan.dokumenPerusahaans',
                'kriteria',
                'verifikasiLowongans' => fn ($q) => $q->latest('waktu'),
            ])
            ->withCount('lamarans')
            ->latest();

        if ($activeTab === 'antrean') {
            $query->whereIn('status', ['Ditinjau Admin', 'Menunggu']);
        } else {
            if ($activeStatus !== '' && in_array($activeStatus, UpdateStatusLowonganRequest::STATUS_OPTIONS, true)) {
                $query->where('status', $activeStatus);
            }

            if ($search !== '') {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhere('lokasi_kerja', 'like', "%{$search}%")
                        ->orWhereHas('perusahaan', fn ($p) => $p->where('nama_perusahaan', 'like', "%{$search}%"));
                });
            }
        }

        $lowongans = $query->paginate(10);

        $totalLowongan = Lowongan::query()->count();
        $publishedCount = Lowongan::query()->where('status', 'Terpublikasi')->count();
        $antreanCount = Lowongan::query()
            ->whereIn('status', ['Ditinjau Admin', 'Menunggu'])
            ->count();

        return view('admin.verifikasi-lowongan.index', [
            'lowongans' => $lowongans,
            'activeStatus' => $activeStatus,
            'activeTab' => $activeTab,
            'totalLowongan' => $totalLowongan,
            'publishedCount' => $publishedCount,
            'antreanCount' => $antreanCount,
        ]);
    }

    public function tinjau(TinjauLowonganRequest $request, Lowongan $lowongan): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $verifikasi = $this->jobVerificationService->reviewManually(
            $lowongan,
            $request->user(),
            $validated['hasil'],
            $validated['catatan'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Tinjauan manual lowongan selesai dengan hasil: {$verifikasi->hasil}.",
                'data' => [
                    'lowongan' => $lowongan->fresh(),
                    'verifikasi' => $verifikasi,
                ],
            ]);
        }

        return back()->with('success', "Status lowongan '{$lowongan->judul}' diperbarui menjadi {$verifikasi->hasil}.");
    }

    public function updateStatus(UpdateStatusLowonganRequest $request, Lowongan $lowongan): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        $validated = $request->validated();
        $newStatus = $validated['status'];
        $catatan = $validated['catatan'] ?? null;

        $lowongan->loadMissing('perusahaan.user');

        DB::transaction(function () use ($admin, $lowongan, $newStatus, $catatan): void {
            $lowongan->update(['status' => $newStatus]);

            if (in_array($newStatus, ['Terpublikasi', 'Ditinjau Admin', 'Ditolak'], true)) {
                $lowongan->verifikasiLowongans()->create([
                    'admin_id' => $admin->id,
                    'metode' => 'Manual',
                    'hasil' => $newStatus,
                    'catatan' => $catatan,
                    'waktu' => now(),
                ]);
            }

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'ubah_status_lowongan',
                aktivitasHasil: "Admin mengubah status lowongan '{$lowongan->judul}' menjadi {$newStatus}."
                    .($catatan ? " Catatan: {$catatan}" : ''),
                target: $lowongan->judul,
                entitas: 'lowongans',
                entitasId: $lowongan->id,
                statusBadge: $newStatus,
                metadata: ['catatan' => $catatan],
            );

            if ($lowongan->perusahaan?->user !== null) {
                $this->auditLogService->notify(
                    user: $lowongan->perusahaan->user,
                    judul: "Status Lowongan: {$newStatus}",
                    pesan: "Admin menetapkan status lowongan '{$lowongan->judul}' menjadi {$newStatus}."
                        .($catatan ? " Catatan: {$catatan}" : ''),
                    tipe: 'verifikasi',
                    tautan: '/perusahaan/lowongan',
                );
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status lowongan berhasil diubah menjadi {$newStatus}.",
                'data' => $lowongan->fresh(),
            ]);
        }

        return back()->with('success', "Status lowongan '{$lowongan->judul}' berhasil diubah menjadi {$newStatus}.");
    }

    public function destroy(Request $request, Lowongan $lowongan): JsonResponse|RedirectResponse
    {
        $admin = $request->user();
        $lowonganId = $lowongan->id;
        $judul = $lowongan->judul;

        DB::transaction(function () use ($admin, $lowongan, $lowonganId, $judul): void {
            $lowongan->delete();

            $this->auditLogService->record(
                user: $admin,
                aktorModul: $admin->name,
                aksi: 'hapus_lowongan_admin',
                aktivitasHasil: "Admin menghapus lowongan '{$judul}'.",
                target: $judul,
                entitas: 'lowongans',
                entitasId: $lowonganId,
                statusBadge: 'Dihapus',
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Lowongan '{$judul}' berhasil dihapus.",
            ]);
        }

        return back()->with('success', "Lowongan '{$judul}' berhasil dihapus.");
    }
}
