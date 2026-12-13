@extends('layouts.auth')

@section('title', 'Masuk - JobTrust')
@section('auth_headline', 'Lamar Kerja Langsung, Terseleksi Otomatis')
@section('auth_subheadline', 'Pantau skor kecocokan CV, status lamaran real-time, dan alasan hasil seleksi secara transparan dalam satu platform.')

@section('auth_badges')
    <span class="inline-flex items-center gap-1.5">
        <x-icon name="zap" class="size-4 text-[#1D63ED]" />
        Screening &lt;2 detik
    </span>
    <span class="inline-flex items-center gap-1.5">
        <x-icon name="shield-check" class="size-4 text-emerald-600" />
        Perusahaan Terverifikasi
    </span>
@endsection

@section('content')
    <div x-data="{
            emailInput: @js((string) old('email', '')),
            passwordInput: '',
            showPassword: false,
            submitting: false
        }">
        <h1 class="text-2xl font-bold tracking-tight text-[#0B1F4B]">Masuk ke JobTrust</h1>
        <p class="mt-1 text-sm text-slate-600">
            Masuk untuk memantau lamaran atau mengelola lowongan perusahaan.
        </p>

        <div class="mt-4">
            <x-flash-alert />
        </div>

        <form method="POST" action="{{ route('login.attempt') }}"
              class="mt-4 space-y-4"
              @submit="submitting = true">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700">Email atau Username</label>
                <input id="email" name="email" type="text" x-model="emailInput" required autofocus
                       placeholder="nama@email.com atau username"
                       class="jt-input mt-1.5 transition-all duration-200">
            </div>

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-semibold text-slate-700">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#1D63ED] hover:underline">
                        Lupa kata sandi?
                    </a>
                </div>
                <div class="relative mt-1.5">
                    <input id="password" name="password" x-model="passwordInput" :type="showPassword ? 'text' : 'password'" required
                           placeholder="Masukkan kata sandi"
                           class="jt-input pr-10 transition-all duration-200">
                    <button type="button" @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-700"
                            aria-label="Tampilkan atau sembunyikan kata sandi">
                        <span x-show="!showPassword"><x-icon name="eye" class="size-5" /></span>
                        <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="size-5" /></span>
                    </button>
                </div>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                       class="size-4 rounded border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                <span>Ingat sesi saya</span>
            </label>

            <button type="submit" :disabled="submitting" class="jt-btn-primary w-full">
                <span x-show="submitting" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                <span x-text="submitting ? 'Memproses...' : 'Masuk'">Masuk</span>
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-bold text-[#1D63ED] hover:underline">Daftar sekarang</a>
        </p>
    </div>
@endsection
