@extends('layouts.perusahaan')

@section('title', 'Kandidat Lolos Screening - JobTrust')
@section('page_title', 'Kandidat Lolos Screening')

@section('page_badge')
    <span class="hidden rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 sm:inline-flex">Terfilter Otomatis</span>
@endsection

@php
    $defaultSelectedId = (int) (old('lamaran_id') ?: request('kandidat') ?: $kandidats->first()?->id ?: 0);
@endphp

@section('content')
    <div x-data="{ selectedId: {{ $defaultSelectedId }}, showRejectFormId: {{ $errors->has('alasan_penolakan') ? $defaultSelectedId : 0 }} }">
        {{-- Filter Pilih Lowongan --}}
        <form method="GET" action="{{ route('perusahaan.kandidat.index') }}"
              class="jt-card flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
            <div class="flex min-w-0 flex-wrap items-center gap-3">
                <label for="lowongan_id" class="text-xs font-bold text-slate-600">Pilih Lowongan:</label>
                <select id="lowongan_id" name="lowongan_id" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-200 bg-[#F8FAFC] px-3.5 py-2 text-xs font-bold text-[#0B1F4B] focus:border-[#1D63ED] focus:bg-white focus:outline-none">
                    <option value="">Semua Lowongan ({{ $totalLolosAll }} Lolos Screening)</option>
                    @foreach ($lowongans as $job)
                        <option value="{{ $job->id }}" @selected((int) $selectedLowonganId === $job->id)>
                            {{ $job->judul }} ({{ $job->lolos_count }} Lolos Screening)
                        </option>
                    @endforeach
                </select>
            </div>
            <p class="text-xs text-slate-500">Klik baris kandidat untuk pratinjau CV &amp; tetapkan keputusan</p>
        </form>

        <div class="mt-5 grid gap-6 lg:grid-cols-12">
            {{-- Tabel Kandidat Kiri --}}
            <section class="jt-card min-w-0 overflow-hidden lg:col-span-8">
                @if ($kandidats->isEmpty())
                    <x-empty-state class="border-0 rounded-none shadow-none"
                                   icon="users"
                                   title="Belum ada kandidat yang lolos screening"
                                   description="Hanya pelamar yang memenuhi kriteria wajib &amp; lolos Auto-Screening yang diteruskan ke daftar ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-[#F8FAFC] text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="px-5 py-3.5">Nama</th>
                                    <th class="px-4 py-3.5">Pend.</th>
                                    <th class="px-4 py-3.5">Peng.</th>
                                    <th class="px-4 py-3.5">Skill</th>
                                    <th class="px-4 py-3.5">Skor</th>
                                    <th class="px-4 py-3.5">Tanggal</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($kandidats as $lamaran)
                                    @php
                                        $pelamar = $lamaran->pencariKerja;
                                        $pelamarPhotoUrl = $pelamar->user?->fotoProfilUrl();
                                        $words = preg_split('/\s+/', trim($pelamar->nama_lengkap ?? 'PL')) ?: ['PL'];
                                        $init = strtoupper(substr($words[0] ?? 'P', 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0] ?? 'L', 1, 1)));
                                        $score = (float) $lamaran->skor_kecocokan;
                                    @endphp
                                    <tr @click="selectedId = {{ $lamaran->id }}; showRejectFormId = 0"
                                        :class="selectedId === {{ $lamaran->id }} ? 'bg-[#EFF6FF]/80' : 'hover:bg-slate-50/90'"
                                        class="cursor-pointer transition-colors duration-150">
                                        <td class="px-5 py-3.5">
                                            <div class="flex min-w-0 items-center gap-3">
                                                @if ($pelamarPhotoUrl)
                                                    <img src="{{ $pelamarPhotoUrl }}" alt="Foto {{ $pelamar->nama_lengkap }}"
                                                         class="size-9 shrink-0 rounded-full border border-slate-200 object-cover">
                                                @else
                                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#1D63ED] text-xs font-bold text-white">
                                                        {{ $init }}
                                                    </span>
                                                @endif
                                                <div class="min-w-0">
                                                    <p class="truncate font-bold text-[#0B1F4B]">{{ $pelamar->nama_lengkap }}</p>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                                        <span class="truncate text-[11px] text-slate-500">{{ $lamaran->lowongan->judul }}</span>
                                                        <x-status-badge :status="$lamaran->status" class="!px-2 !py-0 !text-[10px]" />
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">{{ $pelamar->pendidikan_terakhir ?? '-' }}</td>
                                        <td class="px-4 py-3.5 text-xs text-slate-600">{{ $pelamar->pengalaman_tahun }} thn</td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach (array_slice($pelamar->daftar_skill ?? [], 0, 2) as $skill)
                                                    <span class="max-w-[100px] truncate rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $skill }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 w-14 overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, max(0, $score)) }}%"></div>
                                                </div>
                                                <span class="text-xs font-bold text-[#1D63ED]">{{ (int) round($score) }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-slate-500">{{ $lamaran->tanggal_lamar?->translatedFormat('d M') }}</td>
                                        <td class="px-5 py-3.5 text-right" @click.stop>
                                            <a href="{{ route('berkas.cv.download', $lamaran->cv) }}"
                                               class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 text-xs font-bold text-[#1D63ED] transition-colors hover:bg-[#EFF6FF]">
                                                <x-icon name="download" class="size-4" />
                                                <span>Unduh CV</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Panel Detail Kandidat Kanan --}}
            <aside class="min-w-0 lg:col-span-4">
                @forelse ($kandidats as $lamaran)
                    @php
                        $pelamar = $lamaran->pencariKerja;
                        $pelamarPhotoUrl = $pelamar->user?->fotoProfilUrl();
                        $words = preg_split('/\s+/', trim($pelamar->nama_lengkap ?? 'PL')) ?: ['PL'];
                        $init = strtoupper(substr($words[0] ?? 'P', 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0] ?? 'L', 1, 1)));
                    @endphp
                    <div x-show="selectedId === {{ $lamaran->id }}" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="jt-card sticky top-20 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                @if ($pelamarPhotoUrl)
                                    <img src="{{ $pelamarPhotoUrl }}" alt="Foto {{ $pelamar->nama_lengkap }}"
                                         class="size-11 shrink-0 rounded-full border border-slate-200 object-cover">
                                @else
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[#1D63ED] text-sm font-bold text-white">
                                        {{ $init }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-bold text-[#0B1F4B]">{{ $pelamar->nama_lengkap }}</h3>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $pelamar->pendidikan_terakhir ?? '-' }} &bull; {{ $pelamar->pengalaman_tahun }} tahun &bull; {{ $pelamar->domisili ?? '-' }}
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                                {{ (int) round($lamaran->skor_kecocokan) }}%
                            </span>
                        </div>

                        <div class="mt-3 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Status saat ini:</span>
                            <x-status-badge :status="$lamaran->status" />
                        </div>

                        @if ($lamaran->alasan_penolakan)
                            <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                                <p class="font-bold">Alasan Penolakan Manual</p>
                                <p class="mt-0.5 leading-relaxed">{{ $lamaran->alasan_penolakan }}</p>
                            </div>
                        @endif

                        {{-- Kartu Pratinjau CV --}}
                        <div class="mt-4 rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex min-w-0 items-center gap-1.5 text-xs font-bold text-[#0B1F4B]">
                                    <x-icon name="file-text" class="size-4 text-[#1D63ED]" />
                                    <span class="truncate">{{ $lamaran->cv->nama_file }}</span>
                                </span>
                                <a href="{{ route('berkas.cv.download', $lamaran->cv) }}"
                                   class="shrink-0 text-xs font-bold text-[#1D63ED] hover:underline">
                                    Unduh
                                </a>
                            </div>

                            <div class="mt-3 rounded-lg border border-slate-200/80 bg-white p-3 text-xs leading-relaxed text-slate-600">
                                <p class="font-bold text-slate-500">Ringkasan CV / Surat Pengantar</p>
                                <p class="mt-1">
                                    {{ $lamaran->surat_pengantar ?: ($lamaran->cv->ringkasan_teks ?: 'Pelamar tidak menambahkan surat pengantar. Silakan unduh berkas CV untuk tinjauan lengkap.') }}
                                </p>
                            </div>

                            @if (! empty($pelamar->daftar_skill))
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($pelamar->daftar_skill as $skill)
                                        <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $skill }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Keputusan Akhir (FR-16) --}}
                        <div class="mt-5 space-y-2.5">
                            <form method="POST" action="{{ route('perusahaan.lamaran.keputusan', $lamaran) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Wawancara">
                                <button type="submit" class="jt-btn-primary w-full">
                                    <x-icon name="calendar" class="size-4" />
                                    <span>Panggil Wawancara</span>
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-2.5">
                                <form method="POST" action="{{ route('perusahaan.lamaran.keputusan', $lamaran) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Diterima">
                                    <button type="submit"
                                            class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-100 active:scale-[0.98]">
                                        <x-icon name="check-circle" class="size-4" />
                                        <span>Terima</span>
                                    </button>
                                </form>

                                <button type="button"
                                        @click="showRejectFormId = (showRejectFormId === {{ $lamaran->id }} ? 0 : {{ $lamaran->id }})"
                                        class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition-colors hover:bg-rose-100 active:scale-[0.98]">
                                    <x-icon name="x-circle" class="size-4" />
                                    <span>Tolak</span>
                                </button>
                            </div>

                            {{-- Form Wajib Alasan Penolakan (Ditolak Manual) --}}
                            <form x-show="showRejectFormId === {{ $lamaran->id }}" x-cloak
                                  x-transition:enter="transition ease-out duration-200"
                                  x-transition:enter-start="opacity-0 scale-95"
                                  x-transition:enter-end="opacity-100 scale-100"
                                  method="POST" action="{{ route('perusahaan.lamaran.keputusan', $lamaran) }}"
                                  class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Ditolak Manual">
                                <label class="block text-xs font-bold text-rose-800">Alasan Penolakan (Wajib)</label>
                                <textarea name="alasan_penolakan" rows="3" required
                                          placeholder="Tuliskan alasan profesional untuk pelamar..."
                                          class="mt-1.5 w-full rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-rose-400 focus:ring-2 focus:ring-rose-200 focus:outline-none">{{ old('alasan_penolakan') }}</textarea>
                                <button type="submit" class="jt-btn-danger mt-2.5 w-full py-2 text-xs">
                                    Konfirmasi Ditolak Manual
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="jt-card p-6 text-center text-xs text-slate-500">
                        Pilih kandidat pada daftar untuk melihat rincian profil dan menetapkan keputusan.
                    </div>
                @endforelse
            </aside>
        </div>
    </div>
@endsection
