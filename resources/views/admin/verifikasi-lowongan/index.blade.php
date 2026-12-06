@extends('layouts.admin')

@section('title', 'Kelola Lowongan - JobTrust')
@section('page_title', 'Kelola Lowongan')

@section('page_badge')
    <div class="hidden items-center gap-2 sm:inline-flex">
        <span class="rounded-full border border-blue-200 bg-[#EFF6FF] px-3 py-0.5 text-xs font-bold text-[#103080]">
            {{ $antreanCount }} Antrean
        </span>
        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-0.5 text-xs font-bold text-emerald-700">
            {{ $publishedCount }} Terpublikasi
        </span>
    </div>
@endsection

@php
    $statusFilters = [
        '' => 'Semua',
        'Terpublikasi' => 'Terpublikasi',
        'Menunggu' => 'Menunggu',
        'Ditinjau Admin' => 'Ditinjau Admin',
        'Ditolak' => 'Ditolak',
        'Ditutup' => 'Ditutup',
        'Draft' => 'Draft',
    ];
    $statusOptions = \App\Http\Requests\Admin\UpdateStatusLowonganRequest::STATUS_OPTIONS;
@endphp

@section('content')
    {{-- Tab Antrean Tinjau vs Kelola Semua Lowongan --}}
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.verifikasi-lowongan.index', ['tab' => 'antrean']) }}"
           class="rounded-full px-4 py-1.5 text-xs font-bold transition-all duration-150 active:scale-[0.98] {{ $activeTab === 'antrean' ? 'bg-[#1D63ED] text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-200 hover:bg-[#EFF6FF] hover:text-[#0B1F4B]' }}">
            Antrean Tinjau ({{ $antreanCount }})
        </a>
        <a href="{{ route('admin.verifikasi-lowongan.index', ['tab' => 'kelola']) }}"
           class="rounded-full px-4 py-1.5 text-xs font-bold transition-all duration-150 active:scale-[0.98] {{ $activeTab === 'kelola' ? 'bg-[#1D63ED] text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-200 hover:bg-[#EFF6FF] hover:text-[#0B1F4B]' }}">
            Kelola Semua Lowongan ({{ $totalLowongan }})
        </a>
    </div>

    {{-- Filter Bar & Pencarian pada Tab Kelola Semua Lowongan --}}
    @if ($activeTab === 'kelola')
        <div class="jt-card mt-4 space-y-3 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($statusFilters as $val => $label)
                        <a href="{{ route('admin.verifikasi-lowongan.index', array_filter(['tab' => 'kelola', 'status' => $val, 'q' => request('q')], fn ($v) => $v !== null && $v !== '')) }}"
                           class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-all duration-150 active:scale-[0.98] {{ $activeStatus === $val ? 'bg-[#103080] text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:border-blue-200 hover:bg-[#EFF6FF] hover:text-[#0B1F4B]' }}">
                            {{ $label }}
                            @if ($val === 'Terpublikasi')
                                ({{ $publishedCount }})
                            @elseif ($val === '')
                                ({{ $totalLowongan }})
                            @endif
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.verifikasi-lowongan.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="kelola">
                    @if ($activeStatus !== '')
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <div class="relative w-56 sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <x-icon name="search" class="size-4" />
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="Cari judul atau perusahaan..."
                               class="jt-input bg-[#F8FAFC] py-2 pl-9 text-xs focus:bg-white">
                    </div>
                    <button type="submit" class="jt-btn-primary px-3.5 py-2 text-xs">Cari</button>
                </form>
            </div>
        </div>
    @endif

    <div class="mt-5 space-y-4">
        @forelse ($lowongans as $lowongan)
            @php
                $latestVerif = $lowongan->verifikasiLowongans->first();
            @endphp
            <article class="jt-card min-w-0 p-6 transition-all duration-200 hover:border-blue-200/80 hover:shadow-md">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-[#0B1F4B]">{{ $lowongan->judul }}</h2>
                            <x-status-badge :status="$lowongan->status" />
                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                {{ $lowongan->lamarans_count }} pelamar
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-600">
                            <strong class="text-slate-800">{{ $lowongan->perusahaan->nama_perusahaan }}</strong>
                            ({{ $lowongan->perusahaan->status_verifikasi }})
                            &bull; {{ $lowongan->lokasi_kerja }}
                            &bull; Batas: {{ $lowongan->batas_waktu?->translatedFormat('d M Y') }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($lowongan->perusahaan->dokumenPerusahaans->isNotEmpty())
                            @foreach ($lowongan->perusahaan->dokumenPerusahaans as $dok)
                                <a href="{{ route('berkas.legalitas.download', $dok) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-[#EFF6FF] px-3 py-1.5 text-xs font-bold text-[#1D63ED] transition-colors hover:bg-blue-100">
                                    <x-icon name="download" class="size-4" />
                                    <span>{{ $dok->jenis_dokumen }}</span>
                                </a>
                            @endforeach
                        @else
                            <span class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700">Belum Ada Dokumen Legalitas</span>
                        @endif

                        <form method="POST"
                              action="{{ route('admin.lowongan.destroy', $lowongan) }}"
                              onsubmit="return confirm('Hapus permanen lowongan {{ addslashes($lowongan->judul) }} milik {{ addslashes($lowongan->perusahaan->nama_perusahaan) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100">
                                <x-icon name="trash" class="size-4" />
                                <span>Hapus Lowongan</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="min-w-0 space-y-3 lg:col-span-7">
                        <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $lowongan->deskripsi }}</p>

                        @if ($lowongan->kriteria)
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-bold text-slate-700">Min. {{ $lowongan->kriteria->min_pendidikan }}</span>
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-bold text-slate-700">Min. {{ $lowongan->kriteria->min_pengalaman_tahun }} thn</span>
                                <span class="rounded-lg border border-blue-200 bg-[#EFF6FF] px-2.5 py-1 font-bold text-[#1D63ED]">Skor Min. {{ (int) round($lowongan->kriteria->batas_skor_minimal) }}%</span>
                                @foreach ($lowongan->kriteria->skill_wajib ?? [] as $skill)
                                    <span class="rounded-lg border border-slate-200 bg-[#F8FAFC] px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $skill }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($latestVerif?->catatan)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                                <p class="font-bold">Catatan Verifikasi ({{ $latestVerif->metode }}):</p>
                                <p class="mt-0.5">{{ $latestVerif->catatan }}</p>
                            </div>
                        @endif
                    </div>

                    @if ($activeTab === 'antrean')
                        {{-- Tab 1: Antrean Tinjau (Keputusan Tinjauan Manual) --}}
                        <div class="min-w-0 rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 lg:col-span-5">
                            <h3 class="text-xs font-bold text-[#0B1F4B]">Keputusan Tinjauan Manual</h3>

                            <form method="POST" action="{{ route('admin.lowongan.tinjau', $lowongan) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Catatan Admin (Opsional / Alasan Penolakan)</label>
                                    <textarea name="catatan" rows="2"
                                              placeholder="Tuliskan catatan keputusan verifikasi..."
                                              class="jt-input mt-1.5 bg-white py-2 text-xs"></textarea>
                                </div>

                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <button type="submit" name="hasil" value="Terpublikasi" class="jt-btn-primary py-2 text-xs">
                                        <x-icon name="check-circle" class="size-4" />
                                        <span>Setujui &amp; Publikasikan</span>
                                    </button>
                                    <button type="submit" name="hasil" value="Ditolak" class="jt-btn-danger py-2 text-xs">
                                        <x-icon name="x-circle" class="size-4" />
                                        <span>Tolak Lowongan</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        {{-- Tab 2: Kelola Semua Lowongan (Ubah Status Lowongan) --}}
                        <div class="min-w-0 rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 lg:col-span-5">
                            <h3 class="text-xs font-bold text-[#0B1F4B]">Kelola Status Lowongan</h3>

                            <form method="POST" action="{{ route('admin.lowongan.status', $lowongan) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="status_{{ $lowongan->id }}" class="block text-xs font-semibold text-slate-600">Status Lowongan</label>
                                    <select id="status_{{ $lowongan->id }}" name="status" class="jt-input mt-1 bg-white py-2 text-xs font-bold">
                                        @foreach ($statusOptions as $opt)
                                            <option value="{{ $opt }}" @selected($lowongan->status === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="catatan_{{ $lowongan->id }}" class="block text-xs font-semibold text-slate-600">Catatan Admin (Opsional)</label>
                                    <textarea id="catatan_{{ $lowongan->id }}" name="catatan" rows="2"
                                              placeholder="Tuliskan catatan perubahan status atau alasan..."
                                              class="jt-input mt-1 bg-white py-2 text-xs"></textarea>
                                </div>

                                <button type="submit" class="jt-btn-primary w-full py-2 text-xs">
                                    <x-icon name="check-circle" class="size-4" />
                                    <span>Simpan Status</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <x-empty-state icon="clipboard-check"
                           :title="$activeTab === 'antrean' ? 'Tidak ada antrean lowongan yang perlu ditinjau' : 'Belum ada lowongan pada filter ini'"
                           :description="$activeTab === 'antrean' ? 'Lowongan baru atau yang diedit perusahaan dan menunggu verifikasi akan muncul di antrean ini.' : 'Seluruh lowongan yang dibuat oleh perusahaan akan muncul di tab Kelola Semua Lowongan ini.'" />
        @endforelse
    </div>

    @if ($lowongans->hasPages())
        <div class="mt-5">
            {{ $lowongans->withQueryString()->links() }}
        </div>
    @endif
@endsection
