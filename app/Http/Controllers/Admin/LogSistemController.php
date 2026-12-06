<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogSistem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogSistemController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $query = LogSistem::query()
            ->with('user')
            ->latest('created_at')
            ->latest('id');

        if ($aksi = trim((string) $request->query('aksi', ''))) {
            $query->where('aksi', $aksi);
        }

        if ($statusBadge = trim((string) $request->query('status_badge', ''))) {
            $query->where('status_badge', $statusBadge);
        }

        if ($tanggal = trim((string) $request->query('tanggal', ''))) {
            $query->whereDate('created_at', $tanggal);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($search): void {
                $sub->where('aktor_modul', 'like', "%{$search}%")
                    ->orWhere('aktivitas_hasil', 'like', "%{$search}%")
                    ->orWhere('target', 'like', "%{$search}%")
                    ->orWhere('aksi', 'like', "%{$search}%")
                    ->orWhere('entitas', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25);

        if ($request->expectsJson()) {
            return response()->json($logs);
        }

        $aksiOptions = LogSistem::query()->select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');
        $statusOptions = LogSistem::query()->select('status_badge')->distinct()->orderBy('status_badge')->pluck('status_badge');

        return view('admin.log-sistem.index', [
            'logs' => $logs,
            'aksiOptions' => $aksiOptions,
            'statusOptions' => $statusOptions,
        ]);
    }

    public function destroy(Request $request, LogSistem $logSistem): JsonResponse|RedirectResponse
    {
        $logSistem->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Log sistem berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Log sistem berhasil dihapus.');
    }

    public function destroyBulk(Request $request): JsonResponse|RedirectResponse
    {
        $mode = (string) $request->input('mode', 'selected');

        if ($mode === 'all') {
            $deleted = LogSistem::query()->delete();

            $message = $deleted > 0
                ? "Sebanyak {$deleted} log sistem berhasil dihapus."
                : 'Tidak ada log sistem untuk dihapus.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'deleted' => $deleted]);
            }

            return back()->with('success', $message);
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_sistems,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log sistem yang ingin dihapus.',
            'ids.min' => 'Pilih minimal satu log sistem yang ingin dihapus.',
        ]);

        $deleted = LogSistem::query()
            ->whereIn('id', $validated['ids'])
            ->delete();

        $message = "Sebanyak {$deleted} log sistem terpilih berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'deleted' => $deleted]);
        }

        return back()->with('success', $message);
    }
}
