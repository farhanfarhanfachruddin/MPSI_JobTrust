<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function open(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        $user = $request->user();

        if ($notifikasi->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        $target = trim((string) ($notifikasi->tautan ?? ''));
        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            $target = route($user->dashboardRoute());
        }

        $notifikasi->delete();

        return redirect()->to($target);
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->user()->notifikasis()->delete();

        return back();
    }
}
