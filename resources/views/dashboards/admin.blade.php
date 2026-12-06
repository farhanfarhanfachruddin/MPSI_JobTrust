@extends('layouts.admin')

@section('title', 'Dashboard Admin - JobTrust')
@section('page_title', 'Dashboard Platform')

@section('content')
    {{-- 4 Kartu KPI Admin --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="jt-card-interactive min-w-0 p-5">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold text-slate-500">Total Pengguna</span>
                <span class="jt-kpi-icon bg-[#EFF6FF] text-[#103080]">
                    <x-icon name="users" class="size-6" />
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B1F4B]">{{ number_format($kpi['total_pengguna'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Seluruh akun terdaftar</p>
        </div>

        <div class="jt-card-interactive min-w-0 p-5">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold text-slate-500">Perusahaan</span>
                <span class="jt-kpi-icon bg-emerald-50 text-emerald-700">
                    <x-icon name="building" class="size-6" />
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B1F4B]">{{ number_format($kpi['total_perusahaan'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Penyedia lowongan kerja</p>
        </div>

        <div class="jt-card-interactive min-w-0 p-5">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold text-slate-500">Lowongan Aktif</span>
                <span class="jt-kpi-icon bg-blue-50 text-[#1D63ED]">
                    <x-icon name="briefcase" class="size-6" />
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B1F4B]">{{ number_format($kpi['lowongan_aktif'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Status Terpublikasi</p>
        </div>

        <div class="jt-card-interactive min-w-0 p-5">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold text-slate-500">Laporan Menunggu</span>
                <span class="jt-kpi-icon bg-amber-50 text-amber-700">
                    <x-icon name="flag" class="size-6" />
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B1F4B]">{{ number_format($kpi['laporan_menunggu'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs font-semibold text-amber-700">Perlu tindak lanjut Admin</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Panel Kiri: Aktivitas Terbaru --}}
        <section class="jt-card min-w-0 p-6 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-[#0B1F4B]">Aktivitas Terbaru</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Ringkasan audit sistem, verifikasi otomatis, dan moderasi platform</p>
                </div>
                <a href="{{ route('admin.log-sistem.index') }}"
                   class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-blue-200 bg-[#EFF6FF] px-3 py-1.5 text-xs font-bold text-[#1D63ED] transition-colors hover:bg-blue-100">
                    <span>Lihat Log Sistem</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            @if ($aktivitasTerbaru->isEmpty())
                <x-empty-state class="border-0 py-10"
                               icon="activity"
                               title="Belum ada aktivitas sistem"
                               description="Aktivitas verifikasi, auto-screening, dan pengaduan akan tampil di sini secara otomatis." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($aktivitasTerbaru as $log)
                        <li class="jt-table-row -mx-3 flex items-start justify-between gap-4 rounded-xl px-3 py-3.5">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl border border-blue-100 bg-[#EFF6FF] text-[#1D63ED]">
                                    <x-icon name="activity" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-[#0B1F4B]">{{ $log->aktivitas_hasil }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        <span class="font-semibold text-slate-700">{{ $log->aktor_modul }}</span> &bull; {{ $log->target }}
                                        @if ($log->durasi_ms !== null)
                                            &bull; {{ $log->durasi_ms >= 1000 ? number_format($log->durasi_ms / 1000, 2).' dtk' : $log->durasi_ms.' ms' }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <x-status-badge :status="$log->status_badge" class="!py-0.5 !text-[11px]" />
                                <span class="text-[11px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Panel Kanan: 2 Kartu Aksi Cepat --}}
        <div class="min-w-0 space-y-4 lg:col-span-4">
            <section class="jt-card-interactive min-w-0 p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#103080]">
                            <x-icon name="clipboard-check" class="size-4" />
                            <span>Moderasi &amp; Status</span>
                        </span>
                        <h3 class="mt-1.5 text-base font-bold text-[#0B1F4B]">Kelola Lowongan</h3>
                    </div>
                    <span class="shrink-0 rounded-xl border border-blue-200 bg-[#EFF6FF] px-3 py-1 text-xl font-bold text-[#103080]">{{ $kpi['antrean_lowongan'] }}</span>
                </div>
                <p class="mt-2.5 text-xs leading-relaxed text-slate-600">
                    {{ $kpi['antrean_lowongan'] }} lowongan menunggu verifikasi. Kelola seluruh lowongan terpublikasi, ubah status, atau hapus lowongan perusahaan.
                </p>
                <a href="{{ route('admin.verifikasi-lowongan.index') }}" class="jt-btn-primary mt-4 w-full py-2.5 text-xs">
                    <span>Buka Kelola Lowongan</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </section>

            <section class="jt-card-interactive min-w-0 p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-600">
                            <x-icon name="flag" class="size-4" />
                            <span>Perlu Tindakan</span>
                        </span>
                        <h3 class="mt-1.5 text-base font-bold text-[#0B1F4B]">Laporan Pengaduan</h3>
                    </div>
                    <span class="shrink-0 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1 text-xl font-bold text-rose-700">{{ $kpi['laporan_menunggu'] }}</span>
                </div>
                <p class="mt-2.5 text-xs leading-relaxed text-slate-600">
                    {{ $kpi['laporan_menunggu'] }} laporan dari pencari kerja terkait dugaan pelanggaran atau lowongan bermasalah.
                </p>
                <a href="{{ route('admin.pengaduan.index') }}"
                   class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700 transition-all duration-200 hover:bg-rose-100 active:scale-[0.98]">
                    <span>Tinjau Laporan Pengaduan</span>
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </section>
        </div>
    </div>
@endsection
