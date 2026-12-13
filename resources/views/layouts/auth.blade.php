<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi - JobTrust')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-800">
    <div class="grid min-h-screen lg:grid-cols-12">
        {{-- Panel Kiri: Daylight Clean & Informatif --}}
        <div class="hidden flex-col justify-between border-r border-slate-200/80 bg-[#EFF6FF] p-10 lg:col-span-5 lg:flex xl:p-14">
            <div class="my-auto mx-auto flex w-full max-w-md flex-col items-center text-center jt-fade-in-up">
                <a href="{{ route('home') }}" class="inline-flex flex-col items-center gap-3 rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D63ED]">
                    <img src="{{ asset('images/logo_jobtrust.png') }}" alt="Logo JobTrust" class="h-24 w-auto drop-shadow-xs">
                    <span class="text-3xl font-bold tracking-tight text-[#0B1F4B]">JobTrust</span>
                </a>

                <a href="{{ route('public.lowongan.index') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-4 py-1.5 text-xs font-semibold text-[#1D63ED] shadow-xs transition-colors hover:border-[#1D63ED] hover:bg-blue-50 hover:text-[#103080]">
                    <span>Lihat Lowongan</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>

                <div class="mt-8">
                    <h2 class="text-2xl font-bold tracking-tight text-[#0B1F4B]">
                        @yield('auth_headline', 'Lamar Kerja Langsung, Terseleksi Otomatis')
                    </h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                        @yield('auth_subheadline', 'Pantau skor kecocokan CV, status lamaran real-time, dan alasan hasil seleksi secara transparan dalam satu platform.')
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-5 text-xs font-semibold text-slate-600">
                @yield('auth_badges')
            </div>
        </div>

        {{-- Panel Kanan: Form Auth --}}
        <div class="flex flex-col items-center justify-center px-4 py-10 sm:px-8 lg:col-span-7">
            <div class="mb-6 flex w-full @yield('auth_max_width', 'max-w-md') items-center justify-between lg:hidden">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2">
                    <img src="{{ asset('images/logo_jobtrust.png') }}" alt="Logo JobTrust" class="h-8 w-auto">
                    <span class="text-lg font-bold text-[#0B1F4B]">JobTrust</span>
                </a>
                <a href="{{ route('public.lowongan.index') }}" class="text-xs font-semibold text-[#1D63ED]">Cari Lowongan</a>
            </div>

            <div class="jt-fade-in-up w-full @yield('auth_max_width', 'max-w-md') rounded-2xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                Kembali ke <a href="{{ route('home') }}" class="font-semibold text-[#1D63ED] hover:underline">Beranda JobTrust</a>
            </p>
        </div>
    </div>
</body>
</html>
