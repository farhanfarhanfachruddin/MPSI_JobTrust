<?php

use App\Http\Controllers\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LogSistemController as AdminLogSistemController;
use App\Http\Controllers\Admin\PengaduanController as AdminPengaduanController;
use App\Http\Controllers\Admin\ProfilController as AdminProfilController;
use App\Http\Controllers\Admin\VerifikasiLowonganController as AdminVerifikasiLowonganController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\Pelamar\CvController as PelamarCvController;
use App\Http\Controllers\Pelamar\DashboardController as PelamarDashboardController;
use App\Http\Controllers\Pelamar\LamaranController as PelamarLamaranController;
use App\Http\Controllers\Pelamar\PengaduanController as PelamarPengaduanController;
use App\Http\Controllers\Pelamar\ProfilController as PelamarProfilController;
use App\Http\Controllers\Perusahaan\DashboardController as PerusahaanDashboardController;
use App\Http\Controllers\Perusahaan\KandidatController as PerusahaanKandidatController;
use App\Http\Controllers\Perusahaan\LowonganController as PerusahaanLowonganController;
use App\Http\Controllers\Perusahaan\ProfilController as PerusahaanProfilController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicLowonganController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [PublicLowonganController::class, 'home'])->name('home');
Route::get('/lowongan', [PublicLowonganController::class, 'index'])->name('public.lowongan.index');
Route::get('/lowongan/{lowongan}', [PublicLowonganController::class, 'show'])->name('public.lowongan.show');
Route::get('/media/logo/{perusahaan}', [PrivateFileController::class, 'showLogo'])->name('public.perusahaan.logo');
Route::get('/media/avatar/{user}', [PrivateFileController::class, 'showAvatar'])->name('public.user.avatar');

// Autentikasi
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/daftar', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/notifikasi/{notifikasi}/buka', [NotifikasiController::class, 'open'])->name('notifikasi.open');
    Route::delete('/notifikasi', [NotifikasiController::class, 'clear'])->name('notifikasi.clear');
});

// Berkas Privat (Anti-IDOR, NFR-02)
Route::middleware(['auth', 'active'])->prefix('berkas')->name('berkas.')->group(function (): void {
    Route::get('/cv/{cv}', [PrivateFileController::class, 'downloadCv'])->name('cv.download');
    Route::get('/legalitas/{dokumen}', [PrivateFileController::class, 'downloadLegalitas'])->name('legalitas.download');
});

// Admin Platform
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [AdminProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [AdminProfilController::class, 'update'])->name('profil.update');

    Route::get('/akun', [AdminAkunController::class, 'index'])->name('akun.index');
    Route::put('/akun/{user}', [AdminAkunController::class, 'update'])->name('akun.update');
    Route::delete('/akun/{user}', [AdminAkunController::class, 'destroy'])->name('akun.destroy');
    Route::patch('/akun/{user}/toggle-aktif', [AdminAkunController::class, 'toggleAktif'])->name('akun.toggle-aktif');
    Route::patch('/perusahaan/{perusahaan}/verifikasi', [AdminAkunController::class, 'verifikasiPerusahaan'])->name('perusahaan.verifikasi');

    Route::get('/verifikasi-lowongan', [AdminVerifikasiLowonganController::class, 'index'])->name('verifikasi-lowongan.index');
    Route::patch('/lowongan/{lowongan}/tinjau', [AdminVerifikasiLowonganController::class, 'tinjau'])->name('lowongan.tinjau');
    Route::patch('/lowongan/{lowongan}/status', [AdminVerifikasiLowonganController::class, 'updateStatus'])->name('lowongan.status');
    Route::delete('/lowongan/{lowongan}', [AdminVerifikasiLowonganController::class, 'destroy'])->name('lowongan.destroy');

    Route::get('/pengaduan', [AdminPengaduanController::class, 'index'])->name('pengaduan.index');
    Route::patch('/pengaduan/{laporan}', [AdminPengaduanController::class, 'tindak'])->name('pengaduan.tindak');

    Route::get('/log-sistem', [AdminLogSistemController::class, 'index'])->name('log-sistem.index');
    Route::delete('/log-sistem', [AdminLogSistemController::class, 'destroyBulk'])->name('log-sistem.destroy-bulk');
    Route::delete('/log-sistem/{logSistem}', [AdminLogSistemController::class, 'destroy'])->name('log-sistem.destroy');
});

// Perusahaan
Route::middleware(['auth', 'active', 'role:perusahaan'])->prefix('perusahaan')->name('perusahaan.')->group(function (): void {
    Route::get('/dashboard', [PerusahaanDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [PerusahaanProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [PerusahaanProfilController::class, 'update'])->name('profil.update');
    Route::post('/legalitas', [PerusahaanProfilController::class, 'storeLegalitas'])->name('legalitas.store');

    Route::get('/lowongan', [PerusahaanLowonganController::class, 'index'])->name('lowongan.index');
    Route::get('/lowongan/buat', [PerusahaanLowonganController::class, 'create'])->name('lowongan.create');
    Route::post('/lowongan', [PerusahaanLowonganController::class, 'store'])->name('lowongan.store');
    Route::get('/lowongan/{lowongan}/edit', [PerusahaanLowonganController::class, 'edit'])->name('lowongan.edit');
    Route::put('/lowongan/{lowongan}', [PerusahaanLowonganController::class, 'update'])->name('lowongan.update');
    Route::patch('/lowongan/{lowongan}/tutup', [PerusahaanLowonganController::class, 'tutup'])->name('lowongan.tutup');
    Route::delete('/lowongan/{lowongan}', [PerusahaanLowonganController::class, 'destroy'])->name('lowongan.destroy');

    Route::get('/kandidat', [PerusahaanKandidatController::class, 'index'])->name('kandidat.index');
    Route::patch('/lamaran/{lamaran}/keputusan', [PerusahaanKandidatController::class, 'keputusan'])->name('lamaran.keputusan');
});

// Pencari Kerja (Pelamar)
Route::middleware(['auth', 'active', 'role:pencari_kerja'])->prefix('pelamar')->name('pelamar.')->group(function (): void {
    Route::get('/dashboard', [PelamarDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [PelamarProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [PelamarProfilController::class, 'update'])->name('profil.update');

    Route::post('/cv', [PelamarCvController::class, 'store'])->name('cv.store');
    Route::patch('/cv/{cv}/aktif', [PelamarCvController::class, 'setAktif'])->name('cv.aktif');
    Route::delete('/cv/{cv}', [PelamarCvController::class, 'destroy'])->name('cv.destroy');

    Route::get('/lamaran', [PelamarLamaranController::class, 'index'])->name('lamaran.index');
    Route::post('/lowongan/{lowongan}/lamar', [PelamarLamaranController::class, 'store'])->name('lamaran.store');

    Route::post('/lowongan/{lowongan}/lapor', [PelamarPengaduanController::class, 'store'])->name('pengaduan.store');
});
