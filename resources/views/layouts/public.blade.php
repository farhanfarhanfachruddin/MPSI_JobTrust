<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'JobTrust - Lowongan Kerja & Auto-Screening CV')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-800 flex flex-col" x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 8">
    <header class="jt-sticky-nav" :class="scrolled ? 'shadow-sm' : ''" x-data="{ mobileMenu: false }">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D63ED]">
                    <img src="{{ asset('images/logo_jobtrust.png') }}" alt="Logo JobTrust" class="h-8 w-auto">
                    <span class="text-lg font-bold tracking-tight text-[#0B1F4B]">JobTrust</span>
                </a>

                <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi Utama">
                    <a href="{{ route('home') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold transition-colors duration-150 {{ request()->routeIs('home') ? 'bg-[#EFF6FF] text-[#103080]' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0B1F4B]' }}">
                        Beranda
                    </a>
                    <a href="{{ route('public.lowongan.index') }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold transition-colors duration-150 {{ request()->routeIs('public.lowongan.*') ? 'bg-[#EFF6FF] text-[#103080]' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0B1F4B]' }}">
                        Cari Lowongan
                    </a>
                    <a href="{{ route('register', ['role' => 'perusahaan']) }}"
                       class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-[#0B1F4B]">
                        Untuk Perusahaan
                    </a>
                </nav>
            </div>

            <div class="hidden items-center gap-2.5 md:flex">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="jt-btn-primary py-2">
                        <x-icon name="layout-dashboard" class="size-4" />
                        <span>Ke Dashboard</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="jt-btn-secondary py-2">
                            <x-icon name="log-out" class="size-4" />
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="jt-btn-secondary py-2">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="jt-btn-primary py-2">
                        Daftar Gratis
                    </a>
                @endauth
            </div>

            <button type="button" @click="mobileMenu = !mobileMenu"
                    class="flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 md:hidden"
                    aria-label="Buka navigasi">
                <x-icon name="menu" class="size-5" />
            </button>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div x-show="mobileMenu" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="border-t border-slate-200 bg-white px-4 py-4 md:hidden">
            <nav class="space-y-1">
                <a href="{{ route('home') }}" class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('home') ? 'bg-[#EFF6FF] text-[#103080]' : 'text-slate-700 hover:bg-slate-50' }}">Beranda</a>
                <a href="{{ route('public.lowongan.index') }}" class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ request()->routeIs('public.lowongan.*') ? 'bg-[#EFF6FF] text-[#103080]' : 'text-slate-700 hover:bg-slate-50' }}">Cari Lowongan</a>
                <a href="{{ route('register', ['role' => 'perusahaan']) }}" class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Untuk Perusahaan</a>
            </nav>
            <div class="mt-4 grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="jt-btn-primary col-span-2 py-2.5">Ke Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="jt-btn-secondary py-2.5">Masuk</a>
                    <a href="{{ route('register') }}" class="jt-btn-primary py-2.5">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 @yield('main_class')">
        @yield('content')
    </main>

    @unless (View::hasSection('hide_footer'))
        <footer class="mt-16 border-t border-slate-200/80 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-7 text-xs text-slate-600 sm:flex-row sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-center gap-2.5 sm:justify-start">
                    <img src="{{ asset('images/logo_jobtrust.png') }}" alt="Logo JobTrust" class="h-6 w-auto">
                    <span class="font-bold text-[#0B1F4B]">JobTrust</span>
                    <span class="text-slate-400">&bull;</span>
                    <span>Sistem Informasi Lowongan Kerja dengan Auto-Screening CV</span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('public.lowongan.index') }}" class="font-semibold text-slate-600 hover:text-[#1D63ED]">Lowongan</a>
                    <a href="{{ route('register') }}" class="font-semibold text-slate-600 hover:text-[#1D63ED]">Daftar Akun</a>
                    <span class="text-slate-400">&copy; {{ date('Y') }} JobTrust</span>
                </div>
            </div>
        </footer>
    @endunless
</body>
</html>
