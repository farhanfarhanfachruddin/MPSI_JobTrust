@extends('layouts.perusahaan')

@section('title', 'Profil Perusahaan - JobTrust')
@section('page_title', 'Profil Perusahaan')

@php
    $docLabels = [
        'SK_KEMENKUMHAM' => 'NIB / SK Kemenkumham',
        'ID_CARD_HRD' => 'ID Card HRD / Surat Tugas',
        'KTP_OWNER' => 'KTP Pemilik Usaha',
        'BUKTI_USAHA' => 'Bukti Keberadaan Usaha',
        'NIB' => 'NIB',
        'SIUP' => 'SIUP',
        'NPWP' => 'NPWP',
        'Lainnya' => 'Lainnya',
    ];
    $logoUrl = auth()->user()?->fotoProfilUrl() ?? $perusahaan->logoUrl();
    $sulawesiMap = $sulawesiProvinsi ?? config('sulawesi.provinsi', []);
    $initialProvinsi = (string) old('provinsi', $perusahaan->provinsi ?? '');
    $initialKabupaten = (string) old('kabupaten_kota', $perusahaan->kabupaten_kota ?? '');
    $skalaOptions = [
        'UMKM / Perorangan',
        '1-10 Karyawan',
        '11-50 Karyawan',
        '51-200 Karyawan',
        'Besar (100+ karyawan)',
        '201-500 Karyawan',
        '> 500 Karyawan',
    ];
    $currentSkala = (string) old('skala_perusahaan', $perusahaan->skala_perusahaan ?? '');
    if ($currentSkala !== '' && ! in_array($currentSkala, $skalaOptions, true)) {
        $skalaOptions[] = $currentSkala;
    }

    $badanUsahaOptions = ['PT', 'CV', 'Yayasan', 'BUMN/Instansi Pemerintah', 'Usaha Perorangan / UMKM'];
    $currentBadan = (string) old('bentuk_badan_usaha', $perusahaan->bentuk_badan_usaha ?? '');
    if ($currentBadan !== '' && ! in_array($currentBadan, $badanUsahaOptions, true)) {
        $badanUsahaOptions[] = $currentBadan;
    }
@endphp

@section('content')
    {{-- Banner Status Verifikasi & Identitas Tipe Usaha --}}
    <div class="jt-card mb-6 flex flex-wrap items-center justify-between gap-4 p-5">
        <div class="flex min-w-0 items-start gap-3.5">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo {{ $perusahaan->nama_perusahaan }}"
                     class="size-12 shrink-0 rounded-xl border border-slate-200 object-cover">
            @else
                <span class="jt-kpi-icon border-blue-200 bg-[#EFF6FF] text-[#1D63ED]">
                    <x-icon :name="$perusahaan->isUmkm() ? 'store' : 'shield-check'" class="size-6" />
                </span>
            @endif
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-sm font-bold text-[#0B1F4B]">Status Verifikasi Legalitas Usaha</p>
                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $perusahaan->isUmkm() ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-[#EFF6FF] text-[#103080]' }}">
                        <x-icon :name="$perusahaan->isUmkm() ? 'store' : 'building'" class="size-3" />
                        <span>{{ $perusahaan->tipeLabel() }}</span>
                    </span>
                </div>
                <p class="mt-0.5 text-xs text-slate-600">
                    @if ($perusahaan->status_verifikasi === 'Terverifikasi')
                        Akun penyedia kerja Anda terverifikasi.
                    @elseif ($perusahaan->status_verifikasi === 'Ditolak')
                        Verifikasi legalitas ditolak. Silakan perbarui dokumen legalitas pendukung Anda untuk peninjauan ulang Admin.
                    @else
                        Menunggu verifikasi Admin. Pastikan dokumen legalitas dan profil usaha Sulawesi Anda lengkap dan jelas.
                    @endif
                </p>
            </div>
        </div>
        <x-status-badge :status="$perusahaan->status_verifikasi" />
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Form Edit Identitas, Foto, & Detail Registrasi / Lokasi Sulawesi --}}
        <div class="min-w-0 space-y-6 lg:col-span-7">
            <section class="jt-card min-w-0 p-6"
                     x-data="{
                         saving: false,
                         sulawesiMap: @js($sulawesiMap),
                         provinsi: @js($initialProvinsi),
                         kabupatenKota: @js($initialKabupaten),
                         logoPreview: @js($logoUrl),
                         logoName: '',
                         removeLogo: false,
                         get availableKabupaten() {
                             const list = this.sulawesiMap[this.provinsi] || [];
                             if (this.kabupatenKota && !list.includes(this.kabupatenKota) && this.provinsi === @js($initialProvinsi)) {
                                 return [...list, this.kabupatenKota];
                             }
                             return list;
                         },
                         onProvinsiChange() {
                             const list = this.sulawesiMap[this.provinsi] || [];
                             if (!list.includes(this.kabupatenKota)) {
                                 this.kabupatenKota = '';
                             }
                         },
                         handleLogoChange(event) {
                             const file = event.target.files?.[0];
                             if (!file) return;
                             this.logoName = file.name;
                             this.removeLogo = false;
                             const reader = new FileReader();
                             reader.onload = (e) => { this.logoPreview = e.target?.result || null; };
                             reader.readAsDataURL(file);
                         }
                     }">
                <h2 class="border-b border-slate-100 pb-4 text-base font-bold text-[#0B1F4B]">Identitas &amp; Detail Perusahaan</h2>

                <form method="POST"
                      action="{{ route('perusahaan.profil.update') }}"
                      enctype="multipart/form-data"
                      @submit="saving = true"
                      class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Foto / Logo Perusahaan --}}
                    <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4">
                        <label class="block text-xs font-bold text-slate-700">
                            {{ $perusahaan->isUmkm() ? 'Foto Usaha / Logo UMKM' : 'Foto / Logo Perusahaan' }}
                        </label>
                        <div class="mt-2.5 flex flex-wrap items-center gap-4">
                            <template x-if="logoPreview && !removeLogo">
                                <img :src="logoPreview" alt="Preview Logo Perusahaan"
                                     class="size-16 shrink-0 rounded-xl border border-slate-200 bg-white object-cover">
                            </template>
                            <template x-if="!logoPreview || removeLogo">
                                <div class="flex size-16 shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-[#EFF6FF] text-[#1D63ED]">
                                    <x-icon :name="$perusahaan->isUmkm() ? 'store' : 'building'" class="size-7" />
                                </div>
                            </template>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <input id="logo" name="logo" type="file"
                                           accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                           @change="handleLogoChange($event)"
                                           class="sr-only">
                                    <label for="logo" class="jt-btn-secondary cursor-pointer px-3.5 py-1.5 text-xs text-[#1D63ED]">
                                        <x-icon name="upload" class="size-3.5" />
                                        <span x-text="logoPreview && !removeLogo ? 'Ganti Foto / Logo' : 'Pilih Foto / Logo'">Pilih Foto / Logo</span>
                                    </label>

                                    @if ($logoUrl)
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                            <input type="checkbox" name="hapus_logo" value="1" x-model="removeLogo"
                                                   class="size-3.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus Foto</span>
                                        </label>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500">Format JPG atau PNG, ukuran maksimal 2 MB.</p>
                                <p x-show="logoName" x-cloak class="truncate text-xs font-semibold text-[#103080]" x-text="'File dipilih: ' + logoName"></p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="nama_perusahaan" class="block text-xs font-bold text-slate-700">
                            {{ $perusahaan->isUmkm() ? 'Nama Usaha / Brand' : 'Nama Perusahaan' }}
                        </label>
                        <input id="nama_perusahaan" name="nama_perusahaan" type="text" required
                               value="{{ old('nama_perusahaan', $perusahaan->nama_perusahaan) }}"
                               class="jt-input mt-1.5">
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="min-w-0">
                            <label for="bidang_industri" class="block text-xs font-bold text-slate-700">
                                {{ $perusahaan->isUmkm() ? 'Kategori Usaha' : 'Bidang Industri' }}
                            </label>
                            <input id="bidang_industri" name="bidang_industri" type="text" required
                                   value="{{ old('bidang_industri', $perusahaan->bidang_industri) }}"
                                   class="jt-input mt-1.5">
                        </div>

                        <div class="min-w-0">
                            <label for="email_kontak" class="block text-xs font-bold text-slate-700">Email Kontak HR</label>
                            <input id="email_kontak" name="email_kontak" type="email" required
                                   value="{{ old('email_kontak', $perusahaan->email_kontak) }}"
                                   class="jt-input mt-1.5">
                        </div>
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-bold text-slate-700">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" rows="2" required
                                  class="jt-input mt-1.5">{{ old('alamat', $perusahaan->alamat) }}</textarea>
                    </div>

                    {{-- Detail Registrasi & Lokasi Sulawesi (Editable) --}}
                    <div class="border-t border-slate-100 pt-5 space-y-4">
                        <div>
                            <h3 class="text-sm font-bold text-[#0B1F4B]">Detail Registrasi &amp; Lokasi Sulawesi</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Perbarui data PIC/HRD, WhatsApp, wilayah operasional Sulawesi, legalitas usaha, tautan, dan deskripsi.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <label for="nama_pic" class="block text-xs font-bold text-slate-700">
                                    {{ $perusahaan->isUmkm() ? 'Nama Pemilik Usaha (Owner)' : 'Nama PIC / HRD' }}
                                </label>
                                <input id="nama_pic" name="nama_pic" type="text"
                                       value="{{ old('nama_pic', $perusahaan->nama_pic) }}"
                                       placeholder="Andi Pratama"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="jabatan_pic" class="block text-xs font-bold text-slate-700">Jabatan PIC</label>
                                <input id="jabatan_pic" name="jabatan_pic" type="text"
                                       value="{{ old('jabatan_pic', $perusahaan->jabatan_pic) }}"
                                       placeholder="HR Manager / Owner"
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <label for="no_whatsapp" class="block text-xs font-bold text-slate-700">WhatsApp Aktif</label>
                                <input id="no_whatsapp" name="no_whatsapp" type="text"
                                       value="{{ old('no_whatsapp', $perusahaan->no_whatsapp) }}"
                                       placeholder="081241001122"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="bentuk_badan_usaha" class="block text-xs font-bold text-slate-700">Bentuk Badan Usaha</label>
                                <select id="bentuk_badan_usaha" name="bentuk_badan_usaha" class="jt-input mt-1.5">
                                    <option value="">-- Pilih Bentuk Usaha --</option>
                                    @foreach ($badanUsahaOptions as $badan)
                                        <option value="{{ $badan }}" @selected($currentBadan === $badan)>{{ $badan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <label for="provinsi" class="block text-xs font-bold text-slate-700">Provinsi (Sulawesi)</label>
                                <select id="provinsi" name="provinsi" x-model="provinsi" @change="onProvinsiChange()" class="jt-input mt-1.5">
                                    <option value="">-- Pilih Provinsi --</option>
                                    @foreach (array_keys($sulawesiMap) as $provName)
                                        <option value="{{ $provName }}" @selected($initialProvinsi === $provName)>{{ $provName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="min-w-0">
                                <label for="kabupaten_kota" class="block text-xs font-bold text-slate-700">Kabupaten / Kota</label>
                                <select id="kabupaten_kota" name="kabupaten_kota" x-model="kabupatenKota" class="jt-input mt-1.5">
                                    <option value="">-- Pilih Kabupaten / Kota --</option>
                                    <template x-for="kab in availableKabupaten" :key="kab">
                                        <option :value="kab" x-text="kab" :selected="kabupatenKota === kab"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="min-w-0">
                                <label for="skala_perusahaan" class="block text-xs font-bold text-slate-700">Skala Usaha</label>
                                <select id="skala_perusahaan" name="skala_perusahaan" class="jt-input mt-1.5">
                                    <option value="">-- Pilih Skala --</option>
                                    @foreach ($skalaOptions as $skala)
                                        <option value="{{ $skala }}" @selected($currentSkala === $skala)>{{ $skala }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="min-w-0">
                                <label for="nib" class="block text-xs font-bold text-slate-700">NIB (13 Digit)</label>
                                <input id="nib" name="nib" type="text" maxlength="13"
                                       value="{{ old('nib', $perusahaan->nib) }}"
                                       placeholder="9120102345678"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="npwp" class="block text-xs font-bold text-slate-700">NPWP (16 Digit)</label>
                                <input id="npwp" name="npwp" type="text" maxlength="16"
                                       value="{{ old('npwp', $perusahaan->npwp) }}"
                                       placeholder="0123456789012345"
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="min-w-0">
                                <label for="website_url" class="block text-xs font-bold text-slate-700">Website Resmi</label>
                                <input id="website_url" name="website_url" type="url"
                                       value="{{ old('website_url', $perusahaan->website_url) }}"
                                       placeholder="https://perusahaan.id"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="media_sosial" class="block text-xs font-bold text-slate-700">Media Sosial</label>
                                <input id="media_sosial" name="media_sosial" type="text"
                                       value="{{ old('media_sosial', $perusahaan->media_sosial) }}"
                                       placeholder="@akunusaha"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="google_maps_url" class="block text-xs font-bold text-slate-700">Tautan Google Maps</label>
                                <input id="google_maps_url" name="google_maps_url" type="url"
                                       value="{{ old('google_maps_url', $perusahaan->google_maps_url) }}"
                                       placeholder="https://maps.google.com/?q=..."
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div>
                            <label for="deskripsi_perusahaan" class="block text-xs font-bold text-slate-700">Deskripsi Usaha</label>
                            <textarea id="deskripsi_perusahaan" name="deskripsi_perusahaan" rows="3"
                                      placeholder="Ceritakan bidang usaha, produk/layanan, dan budaya kerja perusahaan..."
                                      class="jt-input mt-1.5">{{ old('deskripsi_perusahaan', $perusahaan->deskripsi_perusahaan) }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" :disabled="saving" class="jt-btn-primary px-5">
                            <span x-show="saving" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                            <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Kolom Kanan: Dokumen Legalitas Privat --}}
        <section class="jt-card min-w-0 p-6 lg:col-span-5">
            <h2 class="border-b border-slate-100 pb-4 text-base font-bold text-[#0B1F4B]">Dokumen Legalitas (Privat)</h2>

            <form method="POST" action="{{ route('perusahaan.legalitas.store') }}" enctype="multipart/form-data"
                  x-data="{
                      fileName: '',
                      dragging: false,
                      uploading: false,
                      handleDrop(e) {
                          this.dragging = false;
                          const files = e.dataTransfer?.files;
                          if (files && files.length > 0) {
                              this.$refs.legalitasInput.files = files;
                              this.fileName = files[0].name;
                          }
                      }
                  }"
                  @submit="uploading = true"
                  class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="jenis_dokumen" class="block text-xs font-bold text-slate-700">Jenis Dokumen</label>
                    <select id="jenis_dokumen" name="jenis_dokumen" required class="jt-input mt-1.5 py-2">
                        @foreach ($docLabels as $jenis => $label)
                            <option value="{{ $jenis }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div @dragover.prevent="dragging = true"
                     @dragleave.prevent="dragging = false"
                     @drop.prevent="handleDrop($event)"
                     :class="dragging || fileName ? 'border-[#1D63ED] bg-[#EFF6FF]/70' : ''"
                     class="jt-upload-zone">
                    <div class="mx-auto flex size-10 items-center justify-center rounded-xl border border-blue-200 bg-white text-[#1D63ED]">
                        <x-icon name="upload" class="size-5" />
                    </div>
                    <p class="mt-2.5 text-xs font-bold text-[#0B1F4B]">Seret &amp; lepas berkas atau klik tombol di bawah</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">PDF, JPG, atau PNG &bull; Maksimal 5 MB (Privat)</p>

                    <input id="legalitas_file" x-ref="legalitasInput" name="file" type="file" required
                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                           @change="fileName = $event.target.files[0]?.name || ''"
                           class="sr-only">

                    <div class="mt-3 flex flex-col items-center gap-2">
                        <label for="legalitas_file" class="jt-btn-secondary cursor-pointer px-3.5 py-1.5 text-xs text-[#1D63ED]">
                            Pilih Berkas Legalitas
                        </label>
                        <p x-show="fileName" x-cloak class="max-w-full truncate rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#0B1F4B]" x-text="'File: ' + fileName"></p>
                    </div>
                </div>

                <button type="submit" :disabled="uploading" class="jt-btn-primary w-full py-2.5 text-xs">
                    <span x-show="uploading" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                    <x-icon name="upload" class="size-4" x-show="!uploading" />
                    <span x-text="uploading ? 'Mengunggah...' : 'Unggah Dokumen Legalitas'">Unggah Dokumen Legalitas</span>
                </button>
            </form>

            <div class="mt-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Berkas Terunggah ({{ $dokumens->count() }})</h3>

                @if ($dokumens->isEmpty())
                    <p class="mt-3 rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 text-center text-xs text-slate-500">
                        Belum ada dokumen legalitas diunggah.
                    </p>
                @else
                    <div class="mt-3 space-y-2.5">
                        @foreach ($dokumens as $dok)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5 transition-all duration-150 hover:border-slate-300 hover:shadow-xs">
                                <div class="min-w-0">
                                    <span class="inline-block rounded-md border border-blue-200 bg-[#EFF6FF] px-2 py-0.5 text-[11px] font-bold text-[#103080]">
                                        {{ $docLabels[$dok->jenis_dokumen] ?? $dok->jenis_dokumen }}
                                    </span>
                                    <p class="mt-1 truncate text-xs font-bold text-[#0B1F4B]">{{ $dok->nama_file }}</p>
                                    <p class="text-[11px] text-slate-500">{{ number_format(max($dok->ukuran_byte / 1048576, 0.01), 2) }} MB</p>
                                </div>
                                <a href="{{ route('berkas.legalitas.download', $dok) }}"
                                   class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                                    <x-icon name="download" class="size-4" />
                                    <span>Unduh</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
