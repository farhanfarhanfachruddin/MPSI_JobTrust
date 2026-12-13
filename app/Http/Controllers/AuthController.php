<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $privateFileService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $loginIdentifier = trim((string) $credentials['email']);

        $user = User::query()
            ->where('email', $loginIdentifier)
            ->orWhere('username', $loginIdentifier)
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email/username atau kata sandi tidak sesuai.',
                ]);
        }

        if (! $user->aktif) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Akun Anda telah dinonaktifkan dan tidak dapat masuk ke sistem.',
                ]);
        }

        Auth::login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()));
    }

    public function showRegisterForm(): View
    {
        return view('auth.register', [
            'ajatapparengMap' => config('sulawesi.ajatappareng', []),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isWizardPerusahaan = $validated['role'] === User::ROLE_PERUSAHAAN
            && ($validated['form_mode'] ?? null) === 'wizard_v2';

        $user = DB::transaction(function () use ($request, $validated, $isWizardPerusahaan): User {
            $role = $validated['role'];
            $displayName = $role === User::ROLE_PERUSAHAAN
                ? $validated['nama_perusahaan']
                : $validated['nama_lengkap'];

            $user = User::query()->create([
                'name' => $displayName,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
                'aktif' => true,
            ]);

            if ($role === User::ROLE_PERUSAHAAN) {
                if ($isWizardPerusahaan) {
                    $tipeUsaha = $validated['tipe_usaha'];
                    $logoPath = $this->privateFileService->storeLogo($request->file('logo'));

                    $perusahaan = $user->perusahaan()->create([
                        'tipe_usaha' => $tipeUsaha,
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'nama_pic' => $validated['nama_pic'],
                        'jabatan_pic' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                            ? ($validated['jabatan_pic'] ?? null)
                            : 'Pemilik Usaha (Owner)',
                        'bidang_industri' => $validated['bidang_industri'],
                        'skala_perusahaan' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                            ? ($validated['skala_perusahaan'] ?? null)
                            : 'UMKM / Perorangan',
                        'deskripsi_perusahaan' => $validated['deskripsi_perusahaan'],
                        'website_url' => $validated['website_url'] ?? null,
                        'media_sosial' => $validated['media_sosial'] ?? null,
                        'alamat' => $validated['alamat'],
                        'provinsi' => $validated['provinsi'],
                        'kabupaten_kota' => $validated['kabupaten_kota'],
                        'google_maps_url' => $validated['google_maps_url'] ?? null,
                        'bentuk_badan_usaha' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                            ? ($validated['bentuk_badan_usaha'] ?? null)
                            : 'Usaha Perorangan / UMKM',
                        'nib' => ($validated['nib'] ?? null) ?: null,
                        'npwp' => $tipeUsaha === Perusahaan::TIPE_PERUSAHAAN
                            ? ($validated['npwp'] ?? null)
                            : null,
                        'pakta_integritas_disetujui' => true,
                        'email_kontak' => $validated['email_kontak'] ?? $validated['email'],
                        'no_whatsapp' => $validated['no_whatsapp'],
                        'logo_path' => $logoPath,
                        'status_verifikasi' => 'Menunggu',
                    ]);

                    if ($tipeUsaha === Perusahaan::TIPE_PERUSAHAAN) {
                        $this->privateFileService->storeLegalitas(
                            $perusahaan,
                            $request->file('dokumen_nib_sk'),
                            'SK_KEMENKUMHAM',
                        );
                        $this->privateFileService->storeLegalitas(
                            $perusahaan,
                            $request->file('dokumen_id_hrd'),
                            'ID_CARD_HRD',
                        );
                    } else {
                        $this->privateFileService->storeLegalitas(
                            $perusahaan,
                            $request->file('dokumen_ktp_owner'),
                            'KTP_OWNER',
                        );
                        $this->privateFileService->storeLegalitas(
                            $perusahaan,
                            $request->file('dokumen_bukti_usaha'),
                            'BUKTI_USAHA',
                        );
                    }

                    $this->auditLogService->record(
                        user: $user,
                        aktorModul: $perusahaan->nama_perusahaan,
                        aksi: 'registrasi_penyedia_kerja',
                        aktivitasHasil: "Akun {$perusahaan->tipeLabel()} baru ({$perusahaan->kabupaten_kota}, {$perusahaan->provinsi}) mendaftar dan menunggu verifikasi Admin.",
                        target: $perusahaan->nama_perusahaan,
                        entitas: 'perusahaans',
                        entitasId: $perusahaan->id,
                        statusBadge: 'Menunggu',
                        metadata: [
                            'tipe_usaha' => $tipeUsaha,
                            'provinsi' => $perusahaan->provinsi,
                            'kabupaten_kota' => $perusahaan->kabupaten_kota,
                        ],
                    );
                } else {
                    $user->perusahaan()->create([
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'bidang_industri' => $validated['bidang_industri'],
                        'alamat' => $validated['alamat'],
                        'email_kontak' => $validated['email_kontak'] ?? $validated['email'],
                        'status_verifikasi' => 'Menunggu',
                    ]);
                }
            } else {
                $user->pencariKerja()->create([
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'no_telp' => $validated['no_telp'] ?? null,
                    'domisili' => $validated['domisili'] ?? null,
                    'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
                    'pengalaman_tahun' => (int) ($validated['pengalaman_tahun'] ?? 0),
                    'daftar_skill' => $validated['daftar_skill'] ?? null,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }
}
