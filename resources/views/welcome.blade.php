@extends('layouts.public')

@section('title', 'JobTrust - Lamar Kerja Langsung, Terseleksi Otomatis')
@section('hide_footer', '1')
@section('main_class', 'flex flex-col')

@section('content')
    {{-- Hero Section Ringkas dengan Search Bar Terintegrasi --}}
    <section class="shrink-0 border-b border-slate-200/80 bg-white">
        <div class="mx-auto max-w-5xl px-4 py-5 text-center sm:px-6 lg:px-8 lg:py-6 jt-fade-in-up">
            <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-[#EFF6FF] px-3 py-1 text-xs font-semibold text-[#103080]">
                <x-icon name="shield-check" class="size-3.5 text-[#1D63ED]" />
                <span>Platform Rekrutmen Terverifikasi &amp; Transparan</span>
            </div>

            <h1 class="mt-3 text-2xl font-bold leading-tight tracking-tight text-[#0B1F4B] sm:text-3xl lg:text-4xl">
                Lamar Kerja Langsung, Terseleksi Otomatis
            </h1>

            <p class="mx-auto mt-2 max-w-2xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                Kirim lamaran langsung di sistem kami tanpa email eksternal. Pelamar yang memenuhi kriteria diteruskan ke perusahaan beserta skor kecocokan.
            </p>

            {{-- Search Bar Terintegrasi (Posisi, Lokasi, Pendidikan) --}}
            <form method="GET" action="{{ route('public.lowongan.index') }}"
                  class="mx-auto mt-5 grid max-w-4xl grid-cols-1 gap-2 rounded-2xl border border-slate-200/80 bg-[#F8FAFC] p-2 text-left shadow-sm md:grid-cols-12">
                <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5 md:col-span-4">
                    <x-icon name="briefcase" class="size-4 shrink-0 text-slate-400" />
                    <label for="hero_q" class="sr-only">Jabatan atau keahlian</label>
                    <input id="hero_q" type="text" name="q" value="{{ request('q') }}"
                           placeholder="Jabatan atau keahlian..."
                           class="w-full min-w-0 border-0 bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                </div>

                <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5 md:col-span-3">
                    <x-icon name="map-pin" class="size-4 shrink-0 text-slate-400" />
                    <label for="hero_lokasi" class="sr-only">Lokasi kerja</label>
                    <select id="hero_lokasi" name="lokasi"
                            class="w-full min-w-0 border-0 bg-transparent text-sm font-semibold text-slate-700 focus:outline-none">
                        <option value="">Wilayah Ajatappareng</option>
                        @foreach (config('sulawesi.ajatappareng', []) as $lokasiValue => $lokasiLabel)
                            <option value="{{ $lokasiValue }}" @selected(request('lokasi') === $lokasiValue)>{{ $lokasiLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3 py-2.5 md:col-span-2">
                    <x-icon name="graduation-cap" class="size-4 shrink-0 text-slate-400" />
                    <label for="hero_pendidikan" class="sr-only">Pendidikan minimum</label>
                    <select id="hero_pendidikan" name="min_pendidikan"
                            class="w-full min-w-0 border-0 bg-transparent text-sm font-semibold text-slate-700 focus:outline-none">
                        <option value="">Jenjang</option>
                        @foreach (array_keys(\App\Services\AutoScreeningService::EDUCATION_LEVELS) as $jenjang)
                            <option value="{{ $jenjang }}">{{ $jenjang }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="jt-btn-primary w-full px-4 py-2.5 md:col-span-3">
                    <x-icon name="search" class="size-4" />
                    <span>Cari Lowongan</span>
                </button>
            </form>

            {{-- Strip Ringkas Keunggulan Sistem --}}
            <div class="mt-4 flex flex-wrap items-center justify-center gap-x-6 gap-y-1.5 text-xs font-semibold text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="check-circle" class="size-3.5 text-emerald-600" />
                    Seleksi CV Otomatis
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="zap" class="size-3.5 text-[#1D63ED]" />
                    Skor Kecocokan Real-Time (&lt;2 dtk)
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="eye" class="size-3.5 text-emerald-600" />
                    Alasan Penolakan Transparan
                </span>
            </div>
        </div>
    </section>

    {{-- Ringkasan Daftar Lowongan Kerja (Atas) & Kotak Daftar untuk Perusahaan (Bawah) dalam 1 Layar --}}
    <section class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-4 px-4 py-4 sm:px-6 lg:px-8 lg:py-5">
        {{-- ATAS: Ringkasan Lowongan Terbaru --}}
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold tracking-tight text-[#0B1F4B] sm:text-lg">
                    Lowongan Terbaru dengan Screening Otomatis
                </h2>
                <a href="{{ route('public.lowongan.index') }}"
                   class="inline-flex shrink-0 items-center gap-1.5 text-xs font-bold text-[#1D63ED] transition-colors hover:text-[#103080] sm:text-sm">
                    <span>Daftar Lowongan Kerja</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            @if ($lowonganTerbaru->isEmpty())
                <div class="flex flex-col items-start justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-[#EFF6FF] text-[#1D63ED]">
                            <x-icon name="briefcase" class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0B1F4B]">Belum ada lowongan terpublikasi saat ini</h3>
                            <p class="mt-0.5 text-xs text-slate-600">Perusahaan sedang menyiapkan lowongan baru dengan kriteria terstruktur. Silakan periksa kembali secara berkala.</p>
                        </div>
                    </div>
                    <a href="{{ route('public.lowongan.index') }}" class="jt-btn-secondary shrink-0 px-4 py-2 text-xs">
                        Lihat Daftar Lowongan
                    </a>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($lowonganTerbaru->take(3) as $lowongan)
                        @php
                            $companyWords = preg_split('/\s+/', trim($lowongan->perusahaan->nama_perusahaan ?? 'PT')) ?: ['PT'];
                            $companyInit = strtoupper(substr($companyWords[0] ?? 'P', 0, 1).(isset($companyWords[1]) ? substr($companyWords[1], 0, 1) : substr($companyWords[0] ?? 'T', 1, 1)));
                            $logoUrl = $lowongan->perusahaan?->logoUrl();
                        @endphp
                        <article class="jt-card-interactive flex min-w-0 flex-col justify-between rounded-2xl p-4">
                            <div class="min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 items-start gap-2.5">
                                        @if ($logoUrl)
                                            <img src="{{ $logoUrl }}" alt="Logo {{ $lowongan->perusahaan->nama_perusahaan }}"
                                                 class="size-9 shrink-0 rounded-lg border border-slate-200 object-cover">
                                        @else
                                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-blue-200/80 bg-[#EFF6FF] text-xs font-bold text-[#1D63ED]">
                                                {{ $companyInit }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-[#0B1F4B]">
                                                <a href="{{ route('public.lowongan.show', $lowongan) }}" class="hover:text-[#1D63ED]">
                                                    {{ $lowongan->judul }}
                                                </a>
                                            </h3>
                                            <p class="truncate text-xs text-slate-600">
                                                {{ $lowongan->perusahaan->nama_perusahaan }}
                                            </p>
                                        </div>
                                    </div>
                                    <x-status-badge status="Terpublikasi" />
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 text-[#103080]">{{ $lowongan->sistem_kerja ?? 'WFO' }}</span>
                                    @if ($lowongan->kriteria)
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-700">Min. {{ $lowongan->kriteria->min_pendidikan }}</span>
                                    @endif
                                    @auth
                                        @if ($lowongan->kriteria)
                                            <span class="rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 text-[#103080]">Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal ?? 75) }}%</span>
                                        @endif
                                    @endauth
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <p class="flex min-w-0 items-center gap-1 truncate">
                                        <x-icon name="map-pin" class="size-3.5 shrink-0 text-slate-400" />
                                        <span class="truncate">{{ $lowongan->lokasi_kerja }}</span>
                                    </p>
                                    @if ($lowongan->batas_waktu)
                                        <span class="shrink-0 text-[11px] text-slate-400">s.d. {{ $lowongan->batas_waktu->translatedFormat('d M Y') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                                <span class="truncate font-bold text-[#0B1F4B]">{{ $lowongan->formattedSalary() }}</span>
                                <a href="{{ route('public.lowongan.show', $lowongan) }}"
                                   class="inline-flex shrink-0 items-center gap-1 font-bold text-[#1D63ED] transition-colors hover:text-[#103080]">
                                    <span>Lamar Langsung</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- BAWAH: Kotak Pendaftaran untuk Perusahaan & Pencari Kerja --}}
        <div class="flex flex-col items-start justify-between gap-3 rounded-2xl border border-blue-200/80 bg-[#EFF6FF] px-5 py-4 sm:flex-row sm:items-center">
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-[#0B1F4B] sm:text-base">Siap Memulai Rekrutmen yang Cepat dan Transparan?</h3>
                <p class="mt-0.5 text-xs text-slate-600">Daftar sebagai Pencari Kerja untuk lamar instan, atau daftar untuk Perusahaan menyaring kandidat terbaik otomatis.</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <a href="{{ route('register') }}" class="jt-btn-primary px-4 py-2 text-xs">Daftar Pencari Kerja</a>
                <a href="{{ route('register', ['role' => 'perusahaan']) }}" class="jt-btn-secondary px-4 py-2 text-xs">Daftar untuk Perusahaan</a>
            </div>
        </div>
    </section>
@endsection
