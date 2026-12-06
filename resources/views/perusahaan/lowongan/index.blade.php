@extends('layouts.perusahaan')

@section('title', 'Lowongan Saya - JobTrust')
@section('page_title', 'Lowongan Saya')

@php
    $statuses = [
        '' => 'Semua',
        'Terpublikasi' => 'Terpublikasi',
        'Ditinjau Admin' => 'Ditinjau Admin',
        'Menunggu' => 'Menunggu',
        'Draft' => 'Draft',
        'Ditolak' => 'Ditolak',
        'Ditutup' => 'Ditutup',
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($statuses as $val => $label)
                <a href="{{ route('perusahaan.lowongan.index', $val !== '' ? ['status' => $val] : []) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-all duration-150 {{ $activeStatus === $val ? 'bg-[#1D63ED] text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-[#0B1F4B]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <a href="{{ route('perusahaan.lowongan.create') }}" class="jt-btn-primary py-2 text-xs">
            <x-icon name="plus" class="size-4" />
            <span>Buat Lowongan Baru</span>
        </a>
    </div>

    <section class="jt-card mt-5 overflow-hidden">
        @if ($lowongans->isEmpty())
            <x-empty-state class="border-0 rounded-none shadow-none"
                           icon="briefcase"
                           title="Belum ada lowongan pada status ini"
                           description="Buat lowongan baru dengan kriteria persyaratan terstruktur untuk mengaktifkan Auto-Screening CV."
                           actionLabel="+ Buat Lowongan Baru"
                           :actionHref="route('perusahaan.lowongan.create')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Posisi &amp; Lokasi</th>
                            <th class="px-4 py-3.5">Kriteria Wajib</th>
                            <th class="px-4 py-3.5">Pelamar</th>
                            <th class="px-4 py-3.5">Batas Waktu</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($lowongans as $lowongan)
                            @php
                                $latestVerif = $lowongan->verifikasiLowongans->first();
                            @endphp
                            <tr class="jt-table-row">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-[#0B1F4B]">{{ $lowongan->judul }}</p>
                                    <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <x-icon name="map-pin" class="size-4 text-slate-400" />
                                        <span>{{ $lowongan->lokasi_kerja }}</span>
                                    </p>
                                    @if (in_array($lowongan->status, ['Ditinjau Admin', 'Ditolak'], true) && $latestVerif?->catatan)
                                        <p class="mt-1.5 max-w-md rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] text-amber-900">
                                            <strong>Catatan:</strong> {{ $latestVerif->catatan }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs text-slate-600">
                                    @if ($lowongan->kriteria)
                                        <p class="font-bold text-slate-700">
                                            Min. {{ $lowongan->kriteria->min_pendidikan }} &bull; {{ $lowongan->kriteria->min_pengalaman_tahun }} thn &bull; Skor &ge; {{ (int) round($lowongan->kriteria->batas_skor_minimal) }}%
                                        </p>
                                        <p class="mt-0.5 text-slate-500">{{ implode(', ', array_slice($lowongan->kriteria->skill_wajib ?? [], 0, 3)) }}</p>
                                    @else
                                        <span class="text-slate-400">Belum diatur</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs">
                                    <span class="font-bold text-[#0B1F4B]">{{ $lowongan->lolos_count }} lolos</span>
                                    <span class="text-slate-400">/ {{ $lowongan->lamarans_count }} total</span>
                                </td>
                                <td class="px-4 py-4 text-xs text-slate-500">{{ $lowongan->batas_waktu?->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-4">
                                    <x-status-badge :status="$lowongan->status" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('perusahaan.kandidat.index', ['lowongan_id' => $lowongan->id]) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-[#EFF6FF] px-2.5 py-1.5 text-xs font-bold text-[#103080] transition-colors hover:bg-blue-100">
                                            <x-icon name="users" class="size-4" />
                                            <span>Lihat Kandidat</span>
                                        </a>
                                        <a href="{{ route('perusahaan.lowongan.edit', $lowongan) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                                            <x-icon name="edit" class="size-4" />
                                            <span>Edit</span>
                                        </a>
                                        @if ($lowongan->status !== 'Ditutup')
                                            <form method="POST" action="{{ route('perusahaan.lowongan.tutup', $lowongan) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition-colors hover:bg-amber-100">
                                                    <x-icon name="x-circle" class="size-4" />
                                                    <span>Tutup</span>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST"
                                              action="{{ route('perusahaan.lowongan.destroy', $lowongan) }}"
                                              onsubmit="return confirm('Hapus permanen lowongan {{ addslashes($lowongan->judul) }}? Data pelamar terkait juga akan terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100">
                                                <x-icon name="trash" class="size-4" />
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
