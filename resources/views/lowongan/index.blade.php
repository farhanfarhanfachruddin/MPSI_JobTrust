@php
    $isPelamar = auth()->check() && auth()->user()->isPencariKerja();
    $layout = $isPelamar ? 'layouts.pelamar' : 'layouts.public';
@endphp

@extends($layout)

@section('title', 'Cari Lowongan Pekerjaan - JobTrust')
@section('page_title', 'Cari Lowongan')

@section('content')
    <div class="{{ $isPelamar ? '' : 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8' }}">
        @unless ($isPelamar)
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight text-[#0B1F4B] sm:text-3xl">Cari Lowongan Pekerjaan</h1>
                    <p class="mt-1 text-sm text-slate-600">Temukan lowongan terverifikasi dengan kriteria wajib transparan dan auto-screening real-time.</p>
                </div>
            </div>
        @endunless

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Panel Filter Kiri --}}
            <aside class="min-w-0 lg:col-span-3">
                <form method="GET" action="{{ route('public.lowongan.index') }}"
                      class="jt-card p-4 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:overscroll-contain">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-[#0B1F4B]">
                            <x-icon name="sliders" class="size-4 text-[#1D63ED]" />
                            <span>Filter Lowongan</span>
                        </h2>
                        <a href="{{ route('public.lowongan.index') }}" class="text-xs font-semibold text-[#1D63ED] hover:underline">Reset</a>
                    </div>

                    <div class="mt-3.5 space-y-3.5">
                        <div>
                            <label for="filter_lokasi" class="block text-xs font-bold text-slate-700">Lokasi Kerja</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                    <x-icon name="map-pin" class="size-4" />
                                </span>
                                <select id="filter_lokasi" name="lokasi" onchange="this.form.submit()"
                                        class="jt-input py-2 pl-9 text-xs hover:border-blue-300">
                                    <option value="">Wilayah Ajatappareng</option>
                                    @foreach (config('sulawesi.ajatappareng', []) as $lokasiValue => $lokasiLabel)
                                        <option value="{{ $lokasiValue }}" @selected(request('lokasi') === $lokasiValue)>{{ $lokasiLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Sistem Kerja</p>
                            <select name="sistem_kerja" onchange="this.form.submit()"
                                    class="jt-input mt-1.5 py-2 text-xs hover:border-blue-300">
                                <option value="">Semua Sistem Kerja</option>
                                @foreach (\App\Models\Lowongan::SISTEM_KERJA_OPTIONS as $sistem)
                                    <option value="{{ $sistem }}" @selected(request('sistem_kerja') === $sistem)>{{ $sistem }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Jenis Pekerjaan</p>
                            <select name="jenis_kerja" onchange="this.form.submit()"
                                    class="jt-input mt-1.5 py-2 text-xs hover:border-blue-300">
                                <option value="">Semua Jenis Kerja</option>
                                @foreach (\App\Models\Lowongan::JENIS_KERJA_OPTIONS as $jenis)
                                    <option value="{{ $jenis }}" @selected(request('jenis_kerja') === $jenis)>{{ $jenis }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-slate-700">Pendidikan Minimum</p>
                            <p class="mt-0.5 text-[11px] leading-snug text-slate-500">Menampilkan lowongan sesuai &amp; di bawah jenjang dipilih.</p>
                            <div class="mt-2 space-y-1 text-sm text-slate-700">
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1 transition-colors {{ request('min_pendidikan', '') === '' ? 'bg-[#EFF6FF] font-semibold text-[#103080]' : 'hover:bg-slate-50' }}">
                                    <input type="radio" name="min_pendidikan" value="" onchange="this.form.submit()" @checked(request('min_pendidikan', '') === '')
                                           class="size-4 border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                                    <span>Semua Jenjang</span>
                                </label>
                                @foreach (\App\Services\AutoScreeningService::EDUCATION_LABELS as $val => $label)
                                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1 transition-colors {{ request('min_pendidikan') === $val ? 'bg-[#EFF6FF] font-semibold text-[#103080]' : 'hover:bg-slate-50' }}">
                                        <input type="radio" name="min_pendidikan" value="{{ $val }}" onchange="this.form.submit()" @checked(request('min_pendidikan') === $val)
                                               class="size-4 border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl border border-blue-200 bg-[#EFF6FF] px-4 py-2 text-xs font-bold text-[#103080] transition-colors hover:bg-blue-100">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
            </aside>

            {{-- Panel Daftar Lowongan Kanan --}}
            <div class="min-w-0 lg:col-span-9">
                {{-- Search Bar Atas --}}
                <form method="GET" action="{{ route('public.lowongan.index') }}"
                      class="jt-card flex flex-col gap-2 p-2 sm:flex-row sm:items-center">
                    <input type="hidden" name="lokasi" value="{{ request('lokasi') }}">
                    <input type="hidden" name="min_pendidikan" value="{{ request('min_pendidikan') }}">
                    <input type="hidden" name="sistem_kerja" value="{{ request('sistem_kerja') }}">
                    <input type="hidden" name="jenis_kerja" value="{{ request('jenis_kerja') }}">

                    <div class="flex min-w-0 flex-1 items-center gap-2.5 px-3 py-1.5">
                        <x-icon name="search" class="size-5 text-slate-400" />
                        <label for="search_q" class="sr-only">Kata kunci lowongan</label>
                        <input id="search_q" type="text" name="q" value="{{ request('q') }}"
                               placeholder="Cari jabatan, keahlian, atau nama perusahaan..."
                               class="w-full min-w-0 border-0 bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    </div>

                    <button type="submit" class="jt-btn-primary px-5 py-2.5">
                        Cari Lowongan
                    </button>
                </form>

                {{-- Filter Pills Pendidikan & Info Hasil --}}
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-slate-600">
                            Menampilkan <strong class="text-[#0B1F4B]">{{ $lowongans->total() }}</strong> lowongan
                        </span>
                        <span class="text-slate-300">|</span>
                        @foreach (['' => 'Semua', 'SD' => 'SD', 'SMP' => 'SMP', 'SMA/SMK' => 'SMA/SMK', 'D3' => 'D3', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3'] as $eduVal => $eduLabel)
                            <a href="{{ route('public.lowongan.index', array_filter(['q' => request('q'), 'lokasi' => request('lokasi'), 'min_pendidikan' => $eduVal, 'sistem_kerja' => request('sistem_kerja'), 'jenis_kerja' => request('jenis_kerja')], fn ($v) => $v !== null && $v !== '')) }}"
                               class="rounded-full px-3 py-1 font-semibold transition-colors {{ request('min_pendidikan', '') === $eduVal ? 'bg-[#103080] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-[#0B1F4B]' }}">
                                {{ $eduLabel }}
                            </a>
                        @endforeach
                    </div>

                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                        <x-icon name="shield-check" class="size-4" />
                        Terverifikasi &amp; Auto-Screening Aktif
                    </span>
                </div>

                @if ($lowongans->isEmpty())
                    <x-empty-state class="mt-5"
                                   icon="search"
                                   title="Tidak ada lowongan yang sesuai filter"
                                   description="Coba gunakan kata kunci keahlian yang lebih umum, ubah lokasi kerja, atau reset filter pendidikan."
                                   actionLabel="Tampilkan Semua Lowongan"
                                   :actionHref="route('public.lowongan.index')" />
                @else
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach ($lowongans as $lowongan)
                            @php
                                $companyWords = preg_split('/\s+/', trim($lowongan->perusahaan->nama_perusahaan ?? 'PT')) ?: ['PT'];
                                $companyInit = strtoupper(substr($companyWords[0] ?? 'P', 0, 1).(isset($companyWords[1]) ? substr($companyWords[1], 0, 1) : substr($companyWords[0] ?? 'T', 1, 1)));
                                $logoUrl = $lowongan->perusahaan?->logoUrl();
                                $previewScore = $matchPreviews[$lowongan->id] ?? null;
                                $skills = array_values((array) ($lowongan->kriteria?->skill_wajib ?? []));
                                $visibleSkills = array_slice($skills, 0, 3);
                                $extraSkillCount = max(0, count($skills) - 3);
                                $jobdesks = $lowongan->jobdeskList();
                                $visibleJobdesks = array_slice($jobdesks, 0, 2);
                                $extraJobdeskCount = max(0, count($jobdesks) - 2);
                            @endphp
                            <article class="jt-card-interactive flex min-w-0 flex-col justify-between p-5">
                                <div class="min-w-0">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-start gap-3">
                                            @if ($logoUrl)
                                                <img src="{{ $logoUrl }}" alt="Logo {{ $lowongan->perusahaan->nama_perusahaan }}"
                                                     class="size-11 shrink-0 rounded-xl border border-slate-200 object-cover">
                                            @else
                                                <div class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-blue-200/80 bg-[#EFF6FF] text-sm font-bold text-[#1D63ED]">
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
                                                    {{ $lowongan->perusahaan->nama_perusahaan }} &bull; {{ $lowongan->lokasi_kerja }}
                                                </p>
                                            </div>
                                        </div>

                                        @auth
                                            @if ($previewScore !== null)
                                                @php
                                                    $meetsPreview = $lowongan->kriteria && $previewScore >= $lowongan->kriteria->batas_skor_minimal;
                                                @endphp
                                                <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $meetsPreview ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-blue-200 bg-[#EFF6FF] text-[#1D63ED]' }}">
                                                    {{ (int) round($previewScore) }}% Cocok
                                                </span>
                                            @endif
                                        @endauth
                                    </div>

                                    {{-- Badge Sistem Kerja, Jenis Kerja, Fresh Graduate & Gaji --}}
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                        <span class="rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 text-[#103080]">{{ $lowongan->sistem_kerja ?? 'WFO' }}</span>
                                        <span class="rounded-md border border-slate-200 bg-[#F8FAFC] px-2 py-0.5 text-slate-700">{{ $lowongan->jenis_kerja ?? 'Full-time' }}</span>
                                        @if ($lowongan->terbuka_fresh_graduate)
                                            <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-emerald-700">Fresh Graduate</span>
                                        @endif
                                        <span class="truncate rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[#0B1F4B]">{{ $lowongan->formattedSalary() }}</span>
                                    </div>

                                    @if ($lowongan->kriteria)
                                        <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-slate-600">
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                                <x-icon name="graduation-cap" class="size-4 text-[#1D63ED]" />
                                                Min. {{ $lowongan->kriteria->min_pendidikan }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                                <x-icon name="briefcase" class="size-4 text-[#1D63ED]" />
                                                Min. {{ $lowongan->kriteria->min_pengalaman_tahun }} tahun
                                            </span>
                                        </div>

                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($visibleSkills as $skill)
                                                <span class="max-w-[140px] truncate rounded-md border border-slate-200 bg-[#F8FAFC] px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $skill }}</span>
                                            @endforeach
                                            @if ($extraSkillCount > 0)
                                                <span class="rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">+{{ $extraSkillCount }} lainnya</span>
                                            @endif
                                        </div>
                                    @endif

                                    @if (! empty($visibleJobdesks))
                                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                            @foreach ($visibleJobdesks as $jobdeskItem)
                                                <span class="inline-flex max-w-[180px] items-center gap-1 truncate rounded-md border border-blue-200/80 bg-[#EFF6FF]/70 px-2 py-0.5 text-[11px] font-semibold text-[#103080]">
                                                    <x-icon name="check-circle" class="size-3 shrink-0 text-[#0060D0]" />
                                                    <span class="truncate">{{ $jobdeskItem }}</span>
                                                </span>
                                            @endforeach
                                            @if ($extraJobdeskCount > 0)
                                                <span class="rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">+{{ $extraJobdeskCount }} jobdesk</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-3.5">
                                    <span class="truncate text-xs font-medium text-slate-500">
                                        @auth
                                            Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal ?? 75) }}% &bull;
                                        @endauth
                                        s.d. {{ $lowongan->batas_waktu->translatedFormat('d M Y') }}
                                    </span>
                                    <a href="{{ route('public.lowongan.show', $lowongan) }}"
                                       class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-blue-200 bg-[#EFF6FF] px-3.5 py-1.5 text-xs font-bold text-[#103080] transition-colors hover:bg-blue-100">
                                        <span>Lihat Detail</span>
                                        <x-icon name="chevron-right" class="size-4" />
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($lowongans->hasPages())
                        <div class="mt-6">
                            {{ $lowongans->withQueryString()->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
