@extends('layouts.public')

@section('title', 'JobTrust - Lamar Kerja Langsung, Terseleksi Otomatis')

@section('content')
    {{-- Hero Section dengan Search Bar Terintegrasi (Posisi, Lokasi, Pendidikan) --}}
    <section class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-16">
            <div class="min-w-0 lg:col-span-7 jt-fade-in-up">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-[#EFF6FF] px-3 py-1 text-xs font-semibold text-[#103080]">
                    <x-icon name="shield-check" class="size-4 text-[#1D63ED]" />
                    <span>Platform Rekrutmen Terverifikasi &amp; Transparan</span>
                </div>

                <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-[#0B1F4B] sm:text-5xl">
                    Lamar Kerja Langsung,<br>
                    Terseleksi Otomatis
                </h1>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600">
                    Kirim lamaran langsung di sistem kami tanpa email eksternal. Pelamar yang memenuhi kriteria diteruskan ke perusahaan beserta skor kecocokan, sedangkan yang belum sesuai menerima alasan penolakan yang rinci.
                </p>

                {{-- Search Bar Terintegrasi (Posisi, Lokasi, Pendidikan) --}}
                <form method="GET" action="{{ route('public.lowongan.index') }}"
                      class="mt-7 grid grid-cols-1 gap-2 rounded-2xl border border-slate-200/80 bg-[#F8FAFC] p-2 shadow-sm md:grid-cols-12">
                    <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5 md:col-span-5">
                        <x-icon name="briefcase" class="size-5 text-slate-400" />
                        <label for="hero_q" class="sr-only">Jabatan atau keahlian</label>
                        <input id="hero_q" type="text" name="q" value="{{ request('q') }}"
                               placeholder="Jabatan atau keahlian..."
                               class="w-full min-w-0 border-0 bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    </div>

                    <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5 md:col-span-4">
                        <x-icon name="map-pin" class="size-5 text-slate-400" />
                        <label for="hero_lokasi" class="sr-only">Lokasi kerja</label>
                        <input id="hero_lokasi" type="text" name="lokasi" value="{{ request('lokasi') }}"
                               placeholder="Lokasi"
                               class="w-full min-w-0 border-0 bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    </div>

                    <div class="flex min-w-0 items-center gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2.5 md:col-span-3">
                        <x-icon name="graduation-cap" class="size-5 text-slate-400" />
                        <label for="hero_pendidikan" class="sr-only">Pendidikan minimum</label>
                        <select id="hero_pendidikan" name="min_pendidikan"
                                class="w-full min-w-0 border-0 bg-transparent text-sm font-semibold text-slate-700 focus:outline-none">
                            <option value="">Semua Jenjang</option>
                            @foreach (['SMA/SMK', 'D3', 'S1', 'S2', 'S3'] as $jenjang)
                                <option value="{{ $jenjang }}">{{ $jenjang }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-12 flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="font-semibold text-slate-500">Keahlian populer:</span>
                            @foreach ($popularSkills as $skill)
                                <a href="{{ route('public.lowongan.index', ['q' => $skill]) }}"
                                   class="rounded-full border border-slate-200 bg-white px-2.5 py-0.5 font-semibold text-slate-700 transition-colors hover:border-[#1D63ED] hover:bg-[#EFF6FF] hover:text-[#1D63ED]">
                                    {{ $skill }}
                                </a>
                            @endforeach
                        </div>

                        <button type="submit" class="jt-btn-primary w-full px-6 py-2.5 md:w-auto">
                            <x-icon name="search" class="size-4" />
                            <span>Cari Lowongan</span>
                        </button>
                    </div>
                </form>

                {{-- Strip Ringkas Keunggulan Sistem --}}
                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2.5 border-t border-slate-100 pt-5 text-xs font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="check-circle" class="size-4 text-emerald-600" />
                        Seleksi CV Otomatis
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="zap" class="size-4 text-[#1D63ED]" />
                        Skor Kecocokan Real-Time (&lt;2 dtk)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="eye" class="size-4 text-emerald-600" />
                        Alasan Penolakan Transparan
                    </span>
                </div>
            </div>

            {{-- Kartu Pratinjau Auto-Screening + Bar Statistik Ringkas --}}
            <div class="min-w-0 lg:col-span-5 jt-fade-in-up">
                <div class="rounded-2xl border border-slate-200/80 bg-[#F8FAFC] p-4 shadow-sm sm:p-5">
                    <div class="rounded-xl border border-slate-200/80 bg-white p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#1D63ED]">Pratinjau Hasil Auto-Screening CV</p>
                                <h2 class="mt-1 truncate text-lg font-bold text-[#0B1F4B]">Backend Engineer (Go)</h2>
                                <p class="truncate text-xs text-slate-500">PT Teknologi Nusantara &bull; Jakarta Selatan</p>
                            </div>
                            <x-status-badge status="Lolos Screening" />
                        </div>

                        <div class="mt-4 rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-[#0B1F4B]">Skor Kecocokan Kandidat</span>
                                <span class="text-sm text-emerald-700">93% (Min. 75%)</span>
                            </div>
                            <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-emerald-600" style="width: 93%"></div>
                            </div>
                        </div>

                        <ul class="mt-4 space-y-2 text-xs">
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] px-3 py-2">
                                <span class="flex min-w-0 items-center gap-2 font-medium text-slate-700">
                                    <x-icon name="graduation-cap" class="size-4 text-emerald-600" />
                                    <span class="truncate">Pendidikan Min. S1 &amp; Pengalaman 2+ thn</span>
                                </span>
                                <span class="shrink-0 font-bold text-emerald-700">Sesuai</span>
                            </li>
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] px-3 py-2">
                                <span class="flex min-w-0 items-center gap-2 font-medium text-slate-700">
                                    <x-icon name="award" class="size-4 text-emerald-600" />
                                    <span class="truncate">Skill Wajib (Go, PostgreSQL, REST API)</span>
                                </span>
                                <span class="shrink-0 font-bold text-emerald-700">3/3 Cocok</span>
                            </li>
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] px-3 py-2">
                                <span class="flex min-w-0 items-center gap-2 font-medium text-slate-700">
                                    <x-icon name="shield-check" class="size-4 text-[#1D63ED]" />
                                    <span class="truncate">Validasi Berkas CV PDF Privat</span>
                                </span>
                                <span class="shrink-0 font-bold text-[#1D63ED]">Valid</span>
                            </li>
                        </ul>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3.5 text-xs">
                            <span class="text-slate-500">CV diteruskan otomatis ke dashboard HR</span>
                            <span class="font-bold text-[#1D63ED]">Siap Wawancara</span>
                        </div>
                    </div>

                    {{-- Bar Statistik Ringkas --}}
                    <div class="mt-3 grid grid-cols-3 gap-2.5 text-center">
                        <div class="rounded-xl border border-slate-200/80 bg-white px-3 py-2.5">
                            <p class="text-base font-bold text-[#0B1F4B]">{{ $platformStats['lowongan_aktif'] }}</p>
                            <p class="text-[11px] font-medium text-slate-500">Lowongan Aktif</p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-white px-3 py-2.5">
                            <p class="text-base font-bold text-[#0B1F4B]">{{ $platformStats['perusahaan_terverifikasi'] }}</p>
                            <p class="text-[11px] font-medium text-slate-500">Perusahaan Verified</p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-white px-3 py-2.5">
                            <p class="text-base font-bold text-[#1D63ED]">&lt; 2 dtk</p>
                            <p class="text-[11px] font-medium text-slate-500">Waktu Screening</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Lowongan Terbaru dengan Grid Kartu Kaya Informasi --}}
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-xl font-bold tracking-tight text-[#0B1F4B] sm:text-2xl">
                    Lowongan Terbaru dengan Screening Otomatis
                </h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">Seluruh lowongan menampilkan syarat wajib pendidikan, pengalaman, keahlian, dan ambang skor secara terbuka.</p>
            </div>
            <a href="{{ route('public.lowongan.index') }}"
               class="inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-[#1D63ED] transition-colors hover:text-[#103080]">
                <span>Lihat Semua Lowongan</span>
                <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>

        @if ($lowonganTerbaru->isEmpty())
            <x-empty-state class="mt-6"
                           icon="briefcase"
                           title="Belum ada lowongan terpublikasi saat ini"
                           description="Perusahaan sedang menyiapkan lowongan baru dengan kriteria terstruktur. Silakan periksa kembali secara berkala."
                           actionLabel="Daftar sebagai Perusahaan"
                           :actionHref="route('register', ['role' => 'perusahaan'])" />
        @else
            <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($lowonganTerbaru as $lowongan)
                    @php
                        $companyWords = preg_split('/\s+/', trim($lowongan->perusahaan->nama_perusahaan ?? 'PT')) ?: ['PT'];
                        $companyInit = strtoupper(substr($companyWords[0] ?? 'P', 0, 1).(isset($companyWords[1]) ? substr($companyWords[1], 0, 1) : substr($companyWords[0] ?? 'T', 1, 1)));
                        $logoUrl = $lowongan->perusahaan?->logoUrl();
                        $skills = array_values((array) ($lowongan->kriteria?->skill_wajib ?? []));
                        $visibleSkills = array_slice($skills, 0, 3);
                        $extraSkillCount = max(0, count($skills) - 3);
                    @endphp
                    <article class="jt-card-interactive flex min-w-0 flex-col justify-between p-5">
                        <div class="min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    @if ($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="Logo {{ $lowongan->perusahaan->nama_perusahaan }}"
                                             class="size-10 shrink-0 rounded-xl border border-slate-200 object-cover">
                                    @else
                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-blue-200/80 bg-[#EFF6FF] text-xs font-bold text-[#1D63ED]">
                                            {{ $companyInit }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="truncate text-base font-bold text-[#0B1F4B]">
                                            <a href="{{ route('public.lowongan.show', $lowongan) }}" class="hover:text-[#1D63ED]">
                                                {{ $lowongan->judul }}
                                            </a>
                                        </h3>
                                        <p class="mt-0.5 truncate text-xs text-slate-600">
                                            {{ $lowongan->perusahaan->nama_perusahaan }}
                                        </p>
                                    </div>
                                </div>
                                <x-status-badge status="Terpublikasi" />
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                <span class="rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 text-[#103080]">{{ $lowongan->sistem_kerja ?? 'WFO' }}</span>
                                <span class="rounded-md border border-slate-200 bg-[#F8FAFC] px-2 py-0.5 text-slate-700">{{ $lowongan->jenis_kerja ?? 'Full-time' }}</span>
                                @if ($lowongan->terbuka_fresh_graduate)
                                    <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-emerald-700">Fresh Graduate</span>
                                @endif
                            </div>

                            <p class="mt-2 truncate text-xs font-bold text-[#0B1F4B]">{{ $lowongan->formattedSalary() }}</p>

                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                <span class="inline-flex min-w-0 items-center gap-1">
                                    <x-icon name="map-pin" class="size-4 text-slate-400" />
                                    <span class="truncate">{{ $lowongan->lokasi_kerja }}</span>
                                </span>
                                <span class="inline-flex shrink-0 items-center gap-1">
                                    <x-icon name="calendar" class="size-4 text-slate-400" />
                                    <span>Batas {{ $lowongan->batas_waktu->translatedFormat('d M Y') }}</span>
                                </span>
                            </div>

                            @if ($lowongan->kriteria)
                                <div class="mt-3.5 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">Min. {{ $lowongan->kriteria->min_pendidikan }}</span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">Min. {{ $lowongan->kriteria->min_pengalaman_tahun }} thn</span>
                                    <span class="rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 font-bold text-[#1D63ED]">Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal) }}%</span>
                                </div>

                                @if (! empty($visibleSkills))
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach ($visibleSkills as $skill)
                                            <span class="max-w-[130px] truncate rounded-md border border-slate-200 bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $skill }}</span>
                                        @endforeach
                                        @if ($extraSkillCount > 0)
                                            <span class="rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">+{{ $extraSkillCount }} lainnya</span>
                                        @endif
                                    </div>
                                @endif
                            @endif
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-3.5 text-xs">
                            <span class="font-medium text-slate-500">Auto-Screening Aktif</span>
                            <a href="{{ route('public.lowongan.show', $lowongan) }}"
                               class="inline-flex items-center gap-1 font-bold text-[#1D63ED] transition-colors hover:text-[#103080]">
                                <span>Lamar Langsung</span>
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Aksi Pendaftaran Pelamar & Perusahaan --}}
        <div class="mt-12 flex flex-col items-start justify-between gap-6 rounded-2xl border border-blue-200/80 bg-[#EFF6FF] p-7 sm:flex-row sm:items-center">
            <div class="min-w-0">
                <h3 class="text-lg font-bold text-[#0B1F4B] sm:text-xl">Siap Memulai Rekrutmen yang Cepat dan Transparan?</h3>
                <p class="mt-1 text-sm text-slate-600">Daftar sebagai Pencari Kerja untuk lamar instan, atau Perusahaan untuk menyaring kandidat terbaik otomatis.</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="jt-btn-primary">Daftar Pencari Kerja</a>
                <a href="{{ route('register', ['role' => 'perusahaan']) }}" class="jt-btn-secondary">Daftar Perusahaan</a>
            </div>
        </div>
    </section>
@endsection
