<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelamar\StorePengaduanRequest;
use App\Models\LaporanPengaduan;
use App\Models\Lowongan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PengaduanController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function store(StorePengaduanRequest $request, Lowongan $lowongan): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $pelamar = $user->pencariKerja;
        if ($pelamar === null) {
            abort(422, 'Profil pencari kerja belum tersedia.');
        }

        $validated = $request->validated();

        $laporan = DB::transaction(function () use ($user, $pelamar, $lowongan, $validated): LaporanPengaduan {
            $laporan = LaporanPengaduan::query()->create([
                'lowongan_id' => $lowongan->id,
                'pencari_kerja_id' => $pelamar->id,
                'alasan' => $validated['alasan'],
                'status' => 'Menunggu',
                'tanggal' => now(),
            ]);

            $this->auditLogService->record(
                user: $user,
                aktorModul: $pelamar->nama_lengkap,
                aksi: 'buat_laporan_pengaduan',
                aktivitasHasil: "Laporan pengaduan baru untuk lowongan '{$lowongan->judul}': {$validated['alasan']}",
                target: $lowongan->judul,
                entitas: 'laporan_pengaduans',
                entitasId: $laporan->id,
                statusBadge: 'Menunggu',
                metadata: ['lowongan_id' => $lowongan->id],
            );

            $this->auditLogService->notifyActiveAdmins(
                judul: "Laporan Pengaduan Baru (#LP-{$laporan->id})",
                pesan: "{$pelamar->nama_lengkap} melaporkan lowongan '{$lowongan->judul}'. Alasan: {$validated['alasan']}",
                tipe: 'pengaduan',
                tautan: '/admin/pengaduan',
            );

            return $laporan;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Laporan pengaduan berhasil dikirim ke Admin.',
                'data' => $laporan,
            ], 201);
        }

        return back()->with('success', 'Laporan pengaduan berhasil dikirim ke Admin.');
    }
}
