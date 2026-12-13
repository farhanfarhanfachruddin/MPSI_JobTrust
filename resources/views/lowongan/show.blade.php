@php
    $isPelamar = auth()->check() && auth()->user()->isPencariKerja();
    $layout = $isPelamar ? 'layouts.pelamar' : 'layouts.public';
    $company = $lowongan->perusahaan;
    $companyWords = preg_split('/\s+/', trim($company->nama_perusahaan ?? 'PT')) ?: ['PT'];
    $companyInit = strtoupper(substr($companyWords[0] ?? 'P', 0, 1).(isset($companyWords[1]) ? substr($companyWords[1], 0, 1) : substr($companyWords[0] ?? 'T', 1, 1)));
    $logoUrl = $company?->logoUrl();
    $activeCv = $pelamarCvs->firstWhere('is_aktif', true) ?? $pelamarCvs->first();
    $selectedCvId = old('cv_id', $activeCv?->id);
    $softSkills = array_values(array_filter((array) ($lowongan->soft_skills ?? []), fn ($s) => trim((string) $s) !== ''));
    $canReapplyNow = $canReapply ?? $lowongan->canBeReappliedBy($existingLamaran ?? null);
@endphp

@extends($layout)

@section('title', $lowongan->judul.' - JobTrust')

@section('topbar_left')
    <a href="{{ route('public.lowongan.index') }}" class="jt-btn-secondary px-3 py-1.5 text-xs">
        <x-icon name="arrow-left" class="size-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('page_title', 'Detail Lowongan')

@section('content')
    <div x-data="{ openApplyModal: @js($errors->has('lamaran') || $errors->has('cv_id') || $errors->has('surat_pengantar')), openReportModal: @js($errors->has('alasan')), selectedCv: @js((string) $selectedCvId), applying: false, reporting: false }"
         x-effect="document.body.classList.toggle('overflow-hidden', openApplyModal || openReportModal)"
         class="{{ $isPelamar ? '' : 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8' }}">

        @unless ($isPelamar)
            <div class="mb-5 flex items-center justify-between">
                <a href="{{ route('public.lowongan.index') }}" class="jt-btn-secondary px-3.5 py-2 text-xs">
                    <x-icon name="arrow-left" class="size-4" />
                    <span>Kembali ke Cari Lowongan</span>
                </a>
                <x-status-badge :status="$lowongan->status" />
            </div>
            <x-flash-alert />
        @endunless

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Panel Kiri: 12 Standar Informasi Lowongan Lengkap --}}
            <div class="min-w-0 space-y-6 lg:col-span-8">
                <div class="jt-card p-6 sm:p-7">
                    {{-- Header Identitas Perusahaan & Judul Posisi --}}
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $company->nama_perusahaan }}"
                                     class="size-14 shrink-0 rounded-xl border border-slate-200 object-cover">
                            @else
                                <div class="flex size-14 shrink-0 items-center justify-center rounded-xl border border-blue-200/80 bg-[#EFF6FF] text-base font-bold text-[#1D63ED]">
                                    {{ $companyInit }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h2 class="text-xl font-bold tracking-tight text-[#0B1F4B] sm:text-2xl">{{ $lowongan->judul }}</h2>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                    <span class="font-bold text-slate-800">{{ $company->nama_perusahaan }}</span>
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $company->isUmkm() ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-[#EFF6FF] text-[#103080]' }}">
                                        {{ $company->isUmkm() ? 'UMKM' : 'Perusahaan/Instansi' }}
                                    </span>
                                    @if ($company->status_verifikasi === 'Terverifikasi')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                            <x-icon name="shield-check" class="size-3.5" />
                                            {{ $company->isUmkm() ? 'UMKM Terverifikasi' : 'Perusahaan Terverifikasi' }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="map-pin" class="size-3.5 text-slate-400" />
                                        {{ $lowongan->lokasi_kerja }}
                                    </span>
                                    <span>&bull;</span>
                                    <span>{{ $company->bidang_industri }}</span>
                                    @if ($company->website_url)
                                        <span>&bull;</span>
                                        <a href="{{ $company->website_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1D63ED] hover:underline">Website</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <x-status-badge :status="$lowongan->status" />
                    </div>

                    {{-- Ringkasan Cepat: Sistem Kerja, Jenis Kerja, Kuota, Fresh Graduate, Gaji --}}
                    <div class="mt-5 grid grid-cols-2 gap-3 rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4 text-xs sm:grid-cols-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-500">Kompensasi / Gaji</p>
                            <p class="mt-0.5 truncate font-bold text-[#0B1F4B]">{{ $lowongan->formattedSalary() }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-500">Sistem Kerja</p>
                            <p class="mt-0.5 font-bold text-[#0B1F4B]">{{ $lowongan->sistem_kerja ?? 'WFO' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-500">Jenis Kerja</p>
                            <p class="mt-0.5 font-bold text-[#0B1F4B]">{{ $lowongan->jenis_kerja ?? 'Full-time' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-500">Kebutuhan</p>
                            <p class="mt-0.5 font-bold text-[#0B1F4B]">{{ $lowongan->jumlah_kebutuhan ?? 1 }} orang</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                        @if ($lowongan->terbuka_fresh_graduate)
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 font-bold text-emerald-700">
                                <x-icon name="sparkles" class="size-3.5" />
                                Terbuka untuk Fresh Graduate
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-3 py-1 font-semibold text-slate-700">
                            <x-icon name="clock" class="size-3.5 text-slate-400" />
                            Batas Pendaftaran: {{ $lowongan->batas_waktu->translatedFormat('d M Y') }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-3 py-1 font-semibold text-slate-600">
                            <x-icon name="calendar" class="size-3.5 text-slate-400" />
                            Diposting {{ $lowongan->created_at?->diffForHumans() }}
                        </span>
                    </div>

                    {{-- Item 4: Deskripsi Pekerjaan --}}
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-base font-bold text-[#0B1F4B]">Deskripsi Pekerjaan</h3>
                        <div class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $lowongan->deskripsi }}</div>
                    </div>

                    {{-- Item 5: Tanggung Jawab / Jobdesk Pekerjaan --}}
                    @php
                        $jobdesks = $lowongan->jobdeskList();
                    @endphp
                    @if (! empty($jobdesks))
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <h3 class="text-base font-bold text-[#0B1F4B]">Tanggung Jawab &amp; Jobdesk Pekerjaan</h3>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($jobdesks as $jobdesk)
                                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-[#EFF6FF] px-3 py-1.5 text-xs font-semibold text-[#0B1F4B]">
                                        <x-icon name="check-circle" class="size-3.5 shrink-0 text-[#0060D0]" />
                                        <span>{{ $jobdesk }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Item 6 & 7: Kualifikasi Pendidikan, Hard Skills & Soft Skills --}}
                    <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                        <h3 class="text-base font-bold text-[#0B1F4B]">Kualifikasi &amp; Keterampilan</h3>

                        @if ($lowongan->jurusan_pendidikan || $lowongan->kriteria)
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 text-xs">
                                    <p class="font-semibold text-slate-500">Kualifikasi Pendidikan</p>
                                    <p class="mt-1 font-bold text-[#0B1F4B]">
                                        Min. {{ $lowongan->kriteria?->min_pendidikan ?? '-' }}
                                        @if ($lowongan->jurusan_pendidikan)
                                            ({{ $lowongan->jurusan_pendidikan }})
                                        @endif
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 text-xs">
                                    <p class="font-semibold text-slate-500">Pengalaman Kerja</p>
                                    <p class="mt-1 font-bold text-[#0B1F4B]">
                                        Min. {{ $lowongan->kriteria?->min_pengalaman_tahun ?? 0 }} tahun
                                        @if ($lowongan->terbuka_fresh_graduate)
                                            &bull; Terbuka Fresh Graduate
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endif

                        @if ($lowongan->kriteria && ! empty($lowongan->kriteria->skill_wajib))
                            <div>
                                <p class="text-xs font-bold text-slate-700">Hard Skills Wajib (Auto-Screening)</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($lowongan->kriteria->skill_wajib as $skill)
                                        <span class="rounded-lg border border-blue-200 bg-[#EFF6FF] px-3 py-1 text-xs font-bold text-[#103080]">{{ $skill }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (! empty($softSkills))
                            <div>
                                <p class="text-xs font-bold text-slate-700">Soft Skills (Kemampuan Nonteknis)</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($softSkills as $soft)
                                        <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $soft }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Item 9, 10, 11: Gaji, Tunjangan, Jam Kerja & Masa Kontrak --}}
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-base font-bold text-[#0B1F4B]">Gaji, Fasilitas &amp; Ketentuan Kerja</h3>
                        <dl class="mt-3 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5">
                                <dt class="font-semibold text-slate-500">Rentang Gaji</dt>
                                <dd class="mt-1 font-bold text-[#0B1F4B]">{{ $lowongan->formattedSalary() }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5">
                                <dt class="font-semibold text-slate-500">Jam &amp; Jadwal Kerja</dt>
                                <dd class="mt-1 font-bold text-[#0B1F4B]">{{ $lowongan->jam_kerja ?: 'Menyesuaikan operasional perusahaan' }}</dd>
                            </div>
                            @if ($lowongan->masa_kontrak)
                                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5">
                                    <dt class="font-semibold text-slate-500">Masa Kontrak / Durasi</dt>
                                    <dd class="mt-1 font-bold text-[#0B1F4B]">{{ $lowongan->masa_kontrak }}</dd>
                                </div>
                            @endif
                            @if ($lowongan->tunjangan_fasilitas)
                                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 {{ $lowongan->masa_kontrak ? '' : 'sm:col-span-2' }}">
                                    <dt class="font-semibold text-slate-500">Tunjangan &amp; Fasilitas</dt>
                                    <dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $lowongan->tunjangan_fasilitas }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    {{-- Item 12: Dokumen Persyaratan, Tahapan Seleksi & Kontak --}}
                    @if ($lowongan->dokumen_persyaratan || $lowongan->tahapan_seleksi || $lowongan->kontak_pendaftaran)
                        <div class="mt-6 border-t border-slate-100 pt-5 space-y-4">
                            <h3 class="text-base font-bold text-[#0B1F4B]">Persyaratan Pendaftaran &amp; Alur Seleksi</h3>

                            @if ($lowongan->dokumen_persyaratan)
                                <div>
                                    <p class="text-xs font-bold text-slate-700">Dokumen yang Harus Disiapkan</p>
                                    <div class="mt-1.5 whitespace-pre-line rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 text-xs leading-relaxed text-slate-700">{{ $lowongan->dokumen_persyaratan }}</div>
                                </div>
                            @endif

                            @if ($lowongan->tahapan_seleksi)
                                <div>
                                    <p class="text-xs font-bold text-slate-700">Urutan Tahapan Seleksi</p>
                                    <div class="mt-1.5 whitespace-pre-line rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5 text-xs leading-relaxed text-slate-700">{{ $lowongan->tahapan_seleksi }}</div>
                                </div>
                            @endif

                            @if ($lowongan->kontak_pendaftaran)
                                <p class="text-xs text-slate-600">
                                    <strong class="text-slate-700">Kontak / Info Tambahan:</strong> {{ $lowongan->kontak_pendaftaran }}
                                    <span class="text-slate-500">(Pengiriman lamaran &amp; CV utama tetap diproses melalui tombol Lamar Sekarang di JobTrust).</span>
                                </p>
                            @endif
                        </div>
                    @endif

                    {{-- Identitas Alamat Perusahaan --}}
                    <div class="mt-6 border-t border-slate-100 pt-5 text-xs text-slate-600">
                        <p class="font-bold text-slate-700">Alamat Perusahaan</p>
                        <p class="mt-1">
                            {{ $company->alamat }}
                            @if ($company->kabupaten_kota || $company->provinsi)
                                &bull; {{ collect([$company->kabupaten_kota, $company->provinsi])->filter()->implode(', ') }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Panel Kanan Sticky: Persyaratan Wajib & Tombol Aksi --}}
            <div class="min-w-0 lg:col-span-4">
                <div class="jt-card sticky top-20 p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-[#0B1F4B]">Persyaratan Wajib</h3>
                        @if ($preview !== null)
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $preview['score'] >= ($lowongan->kriteria->batas_skor_minimal ?? 75) ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                                Kecocokan {{ (int) round($preview['score']) }}%
                            </span>
                        @endif
                    </div>

                    @if ($lowongan->kriteria)
                        <div class="mt-5 divide-y divide-slate-100 text-sm">
                            <div class="flex items-start justify-between gap-3 py-3 first:pt-0">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800">Pendidikan minimal</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Min. {{ $lowongan->kriteria->min_pendidikan }}
                                        @if ($lowongan->jurusan_pendidikan)
                                            &bull; {{ $lowongan->jurusan_pendidikan }}
                                        @endif
                                        @if ($isPelamar && $pelamar?->pendidikan_terakhir)
                                            (Anda: {{ $pelamar->pendidikan_terakhir }})
                                        @endif
                                    </p>
                                </div>
                                @if ($preview !== null)
                                    <span class="shrink-0 text-xs font-bold {{ $preview['edu_ok'] ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $preview['edu_ok'] ? 'Terpenuhi' : 'Belum Sesuai' }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800">Pengalaman minimal</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Min. {{ $lowongan->kriteria->min_pengalaman_tahun }} tahun
                                        @if ($isPelamar && $pelamar)
                                            (Anda: {{ $pelamar->pengalaman_tahun }} tahun)
                                        @endif
                                    </p>
                                </div>
                                @if ($preview !== null)
                                    <span class="shrink-0 text-xs font-bold {{ $preview['exp_ok'] ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $preview['exp_ok'] ? 'Terpenuhi' : 'Kurang' }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800">Keahlian wajib</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ implode(', ', $lowongan->kriteria->skill_wajib ?? []) }}</p>
                                </div>
                                @if ($preview !== null)
                                    <span class="shrink-0 text-xs font-bold {{ $preview['matched_skills'] === $preview['total_skills'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $preview['matched_skills'] }}/{{ $preview['total_skills'] }} Cocok
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800">Domisili / Lokasi</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $lowongan->lokasi_kerja }} ({{ $lowongan->sistem_kerja ?? 'WFO' }})</p>
                                </div>
                                @if ($preview !== null)
                                    <span class="shrink-0 text-xs font-bold {{ $preview['loc_ok'] ? 'text-emerald-700' : 'text-slate-500' }}">
                                        {{ $preview['loc_ok'] ? 'Sesuai' : 'Di Luar Area' }}
                                    </span>
                                @endif
                            </div>

                            @auth
                                <div class="flex items-center justify-between gap-3 py-3 last:pb-0">
                                    <div>
                                        <p class="font-bold text-slate-800">Batas skor minimum</p>
                                        <p class="mt-0.5 text-xs text-slate-500">Ambang lolos auto-screening</p>
                                    </div>
                                    <span class="text-base font-bold text-[#1D63ED]">Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal) }}%</span>
                                </div>
                            @endauth
                        </div>
                    @endif

                    @php
                        $pelamarEdu = (string) ($pelamar?->pendidikan_terakhir ?? '');
                        $minEdu = (string) ($lowongan->kriteria?->min_pendidikan ?? '');
                        $minEduLevel = \App\Services\AutoScreeningService::EDUCATION_LEVELS[$minEdu] ?? 0;
                        $blockedByLowEdu = $isPelamar
                            && in_array($pelamarEdu, ['SD', 'SMP'], true)
                            && $minEduLevel >= \App\Services\AutoScreeningService::EDUCATION_LEVELS['SMA/SMK'];
                    @endphp

                    <div class="mt-6 space-y-2.5">
                        @if ($isPelamar)
                            @if ($existingLamaran && ! $canReapplyNow)
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                                    <p class="text-xs font-bold text-emerald-800">Anda sudah melamar lowongan ini</p>
                                    <div class="mt-2 flex items-center justify-center gap-2">
                                        <x-status-badge :status="$existingLamaran->status" />
                                        <a href="{{ route('pelamar.lamaran.index') }}" class="text-xs font-bold text-[#1D63ED] hover:underline">Lihat Riwayat &rarr;</a>
                                    </div>
                                </div>
                            @else
                                @if ($existingLamaran && $canReapplyNow)
                                    <div class="rounded-xl border border-blue-200 bg-[#EFF6FF] p-3.5 text-center">
                                        <p class="text-xs font-bold text-[#103080]">Lowongan telah diperbarui oleh perusahaan</p>
                                        <p class="mt-0.5 text-[11px] text-slate-600">Anda dapat mengajukan lamaran ulang sesuai kriteria terbaru.</p>
                                        <div class="mt-2 flex items-center justify-center gap-2">
                                            <x-status-badge :status="$existingLamaran->status" />
                                            <a href="{{ route('pelamar.lamaran.index') }}" class="text-xs font-bold text-[#1D63ED] hover:underline">Lihat Riwayat &rarr;</a>
                                        </div>
                                    </div>
                                @endif

                                @if ($lowongan->status === 'Terpublikasi')
                                    @if ($blockedByLowEdu)
                                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-center text-xs font-semibold text-rose-700">
                                            Tidak dapat mendaftar: Pendidikan terakhir Anda ({{ $pelamarEdu }}) tidak memenuhi syarat minimal ({{ $minEdu }}).
                                        </div>
                                    @else
                                        <button type="button" @click="openApplyModal = true" class="jt-btn-primary w-full py-3">
                                            <x-icon name="send" class="size-4" />
                                            <span>{{ $canReapplyNow ? 'Lamar Sekarang (Lamaran Ulang)' : 'Lamar Sekarang' }}</span>
                                        </button>
                                    @endif
                                @endif
                            @endif

                            <button type="button" @click="openReportModal = true" class="jt-btn-secondary w-full">
                                <x-icon name="flag" class="size-4 text-slate-500" />
                                <span>Laporkan Lowongan</span>
                            </button>
                        @elseif (auth()->guest())
                            <a href="{{ route('login') }}" class="jt-btn-primary w-full py-3">
                                <x-icon name="log-in" class="size-4" />
                                <span>Masuk untuk Melamar</span>
                            </a>
                            <a href="{{ route('login') }}" class="jt-btn-secondary w-full">
                                <x-icon name="flag" class="size-4 text-slate-500" />
                                <span>Laporkan Lowongan</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Kirim Lamaran (Teleport ke body agar bebas stacking context) --}}
        @if ($isPelamar && (! $existingLamaran || $canReapplyNow) && $lowongan->status === 'Terpublikasi' && ! $blockedByLowEdu)
            <template x-teleport="body">
                <div x-show="openApplyModal" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 z-[100] overflow-y-auto bg-slate-900/50 backdrop-blur-[2px]"
                     @keydown.escape.window="openApplyModal = false"
                     @click.self="openApplyModal = false"
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="modal_apply_title">
                    <div class="flex min-h-full items-center justify-center p-4 sm:p-6" @click.self="openApplyModal = false">
                        <div @click.stop
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                            {{-- Header Modal --}}
                            <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-200 px-6 py-4">
                                <div class="min-w-0">
                                    <h3 id="modal_apply_title" class="text-lg font-bold text-[#0B1F4B]">Kirim Lamaran</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">Lamaran akan langsung diseleksi oleh sistem auto-screening.</p>
                                </div>
                                <button type="button" @click="openApplyModal = false"
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700"
                                        aria-label="Tutup modal">
                                    <x-icon name="x" class="size-4" />
                                </button>
                            </div>

                            <form method="POST" action="{{ route('pelamar.lamaran.store', $lowongan) }}" @submit="applying = true"
                                  class="flex min-h-0 flex-1 flex-col">
                                @csrf

                                {{-- Body Modal (Scrollable Aman di Layar Laptop) --}}
                                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5">
                                        <div class="flex min-w-0 items-center gap-3">
                                            @if ($logoUrl)
                                                <img src="{{ $logoUrl }}" alt="Logo {{ $company->nama_perusahaan }}"
                                                     class="size-10 shrink-0 rounded-xl border border-slate-200 bg-white object-cover">
                                            @else
                                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-blue-200/80 bg-[#EFF6FF] text-xs font-bold text-[#1D63ED]">
                                                    {{ $companyInit }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-[#0B1F4B]">{{ $lowongan->judul }}</p>
                                                <p class="truncate text-xs text-slate-500">{{ $company->nama_perusahaan }} &bull; {{ $lowongan->lokasi_kerja }}</p>
                                            </div>
                                        </div>
                                        <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                                            Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal ?? 75) }}%
                                        </span>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <label class="text-xs font-bold text-slate-700">Pilih CV untuk Auto-Screening</label>
                                            <a href="{{ route('pelamar.profil.show') }}" class="text-xs font-bold text-[#1D63ED] hover:underline">+ Unggah CV Baru</a>
                                        </div>

                                        @if ($pelamarCvs->isEmpty())
                                            <div class="mt-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                                                Anda belum memiliki berkas CV. Silakan unggah CV PDF/DOCX terlebih dahulu di halaman
                                                <a href="{{ route('pelamar.profil.show') }}" class="font-bold underline">Profil &amp; CV</a>.
                                            </div>
                                        @else
                                            <div class="mt-2 space-y-2">
                                                @foreach ($pelamarCvs as $cv)
                                                    @php
                                                        $isPdf = str_contains(strtolower((string) $cv->mime_type), 'pdf') || str_ends_with(strtolower((string) $cv->nama_file), '.pdf');
                                                    @endphp
                                                    <label :class="selectedCv == '{{ $cv->id }}' ? 'border-[#1D63ED] bg-[#EFF6FF]/60 ring-2 ring-blue-600/15' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                                           class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3 transition-all">
                                                        <div class="flex min-w-0 items-center gap-3">
                                                            <input type="radio" name="cv_id" value="{{ $cv->id }}"
                                                                   x-model="selectedCv"
                                                                   class="size-4 shrink-0 border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border {{ $isPdf ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-blue-200 bg-[#EFF6FF] text-[#1D63ED]' }}">
                                                                <x-icon name="file-text" class="size-4" />
                                                            </span>
                                                            <div class="min-w-0">
                                                                <p class="truncate text-sm font-bold text-[#0B1F4B]">{{ $cv->nama_file }}</p>
                                                                <p class="truncate text-xs text-slate-500">
                                                                    {{ number_format(max($cv->ukuran_byte / 1048576, 0.01), 2) }} MB &bull; Diunggah {{ $cv->tgl_unggah?->translatedFormat('d M Y') }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                        @if ($cv->is_aktif)
                                                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Aktif</span>
                                                        @endif
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div>
                                        <label for="surat_pengantar" class="block text-xs font-bold text-slate-700">Surat Pengantar Singkat (Opsional)</label>
                                        <textarea id="surat_pengantar" name="surat_pengantar" rows="3"
                                                  placeholder="Ceritakan secara singkat pengalaman relevan Anda untuk posisi ini..."
                                                  class="jt-input mt-1.5">{{ old('surat_pengantar') }}</textarea>
                                    </div>

                                    <div class="flex items-center gap-2 rounded-xl border border-blue-200 bg-[#EFF6FF] px-3.5 py-2.5 text-xs font-semibold text-[#103080]">
                                        <x-icon name="zap" class="size-4 shrink-0 text-[#1D63ED]" />
                                        <span>Hasil skor kecocokan dan status seleksi akan muncul dalam &lt;2 detik.</span>
                                    </div>
                                </div>

                                {{-- Footer Modal --}}
                                <div class="flex shrink-0 items-center justify-end gap-3 rounded-b-2xl border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                                    <button type="button" @click="openApplyModal = false" class="jt-btn-secondary">
                                        Batal
                                    </button>
                                    <button type="submit" :disabled="{{ $pelamarCvs->isEmpty() ? 'true' : 'applying' }}" class="jt-btn-primary px-5">
                                        <span x-show="applying" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                                        <span x-text="applying ? 'Menyeleksi CV...' : 'Kirim Lamaran'">Kirim Lamaran</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        @endif

        {{-- Modal Laporkan Lowongan (Teleport ke body agar bebas stacking context) --}}
        @if ($isPelamar)
            <template x-teleport="body">
                <div x-show="openReportModal" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 z-[100] overflow-y-auto bg-slate-900/50 backdrop-blur-[2px]"
                     @keydown.escape.window="openReportModal = false"
                     @click.self="openReportModal = false"
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="modal_report_title">
                    <div class="flex min-h-full items-center justify-center p-4 sm:p-6" @click.self="openReportModal = false">
                        <div @click.stop
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                            <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-200 px-6 py-4">
                                <div class="min-w-0">
                                    <h3 id="modal_report_title" class="text-lg font-bold text-[#0B1F4B]">Laporkan Lowongan</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">Laporan Anda akan ditindaklanjuti oleh Admin Platform.</p>
                                </div>
                                <button type="button" @click="openReportModal = false"
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700"
                                        aria-label="Tutup modal">
                                    <x-icon name="x" class="size-4" />
                                </button>
                            </div>

                            <form method="POST" action="{{ route('pelamar.pengaduan.store', $lowongan) }}" @submit="reporting = true"
                                  class="flex min-h-0 flex-1 flex-col">
                                @csrf

                                <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                                    <label for="alasan_lapor" class="block text-xs font-bold text-slate-700">Alasan Pengaduan (min. 10 karakter)</label>
                                    <textarea id="alasan_lapor" name="alasan" rows="4" required minlength="10"
                                              placeholder="Jelaskan indikasi pelanggaran, pungutan biaya, atau ketidaksesuaian informasi lowongan..."
                                              class="jt-input mt-1.5">{{ old('alasan') }}</textarea>
                                </div>

                                <div class="flex shrink-0 items-center justify-end gap-3 rounded-b-2xl border-t border-slate-200 bg-slate-50/70 px-6 py-4">
                                    <button type="button" @click="openReportModal = false" class="jt-btn-secondary">
                                        Batal
                                    </button>
                                    <button type="submit" :disabled="reporting" class="jt-btn-danger">
                                        <span x-show="reporting" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                                        <span x-text="reporting ? 'Mengirim...' : 'Kirim Laporan'">Kirim Laporan</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>
@endsection
