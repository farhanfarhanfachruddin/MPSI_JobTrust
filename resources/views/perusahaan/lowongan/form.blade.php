@php
    $isEdit = isset($lowongan) && $lowongan !== null;
    $kriteria = $isEdit ? $lowongan->kriteria : null;
    $company = $perusahaan ?? auth()->user()?->perusahaan;

    $initialSkills = old('skill_wajib', $kriteria?->skill_wajib ?? []);
    if (is_string($initialSkills)) {
        $initialSkills = array_values(array_filter(array_map('trim', explode(',', $initialSkills))));
    }

    $initialSoftSkills = old('soft_skills', $isEdit ? ($lowongan->soft_skills ?? []) : []);
    if (is_string($initialSoftSkills)) {
        $initialSoftSkills = array_values(array_filter(array_map('trim', explode(',', $initialSoftSkills))));
    }

    $initialScore = (int) round((float) old('batas_skor_minimal', $kriteria?->batas_skor_minimal ?? 75));
    $initialJenisKerja = (string) old('jenis_kerja', $isEdit ? ($lowongan->jenis_kerja ?? 'Full-time') : 'Full-time');
    $initialFreshGrad = (bool) old('terbuka_fresh_graduate', $isEdit ? $lowongan->terbuka_fresh_graduate : false);
    $logoUrl = $company?->logoUrl();

    $presetJobdesks = \App\Models\Lowongan::PRESET_JOBDESKS;
    $initialJobdesks = \App\Models\Lowongan::parseJobdesks((string) old('tanggung_jawab', $isEdit ? ($lowongan->tanggung_jawab ?? '') : ''));
    $jobdeskOptions = $presetJobdesks;
    $jobdeskLookup = array_flip(array_map('mb_strtolower', $jobdeskOptions));
    foreach ($initialJobdesks as $existingJobdesk) {
        $lower = mb_strtolower($existingJobdesk);
        if (! isset($jobdeskLookup[$lower])) {
            $jobdeskLookup[$lower] = count($jobdeskOptions);
            $jobdeskOptions[] = $existingJobdesk;
        }
    }

    $ajatapparengMap = config('sulawesi.ajatappareng', []);
    $ajatapparengCities = array_keys($ajatapparengMap);
    $ajatapparengLocations = [];
    foreach ($ajatapparengMap as $kotaKey => $kotaLabel) {
        $ajatapparengLocations[$kotaKey.', Sulawesi Selatan'] = $kotaLabel;
    }
    $defaultAjatapparengLokasi = in_array($company?->kabupaten_kota, $ajatapparengCities, true)
        ? $company->kabupaten_kota.', Sulawesi Selatan'
        : '';
    $initialLokasi = trim((string) old('lokasi_kerja', $isEdit ? $lowongan->lokasi_kerja : $defaultAjatapparengLokasi));
    if ($initialLokasi !== '' && in_array($initialLokasi, $ajatapparengCities, true)) {
        $initialLokasi .= ', Sulawesi Selatan';
    }
    if ($initialLokasi !== '' && ! array_key_exists($initialLokasi, $ajatapparengLocations)) {
        $initialLokasi = '';
    }

    $initialJamKerjaRaw = trim((string) old('jam_kerja', $isEdit ? ($lowongan->jam_kerja ?? '') : ''));
    $defaultHariMulai = 'Senin';
    $defaultHariSelesai = 'Jumat';
    $defaultJamMulai = '08:00';
    $defaultJamSelesai = '17:00';
    $defaultZonaWaktu = 'WITA';
    $hasCustomLegacyJamKerja = false;

    if ($initialJamKerjaRaw !== '') {
        if (preg_match('/^(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)(?:\s*-\s*(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu))?,\s*(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})\s*(WIB|WITA|WIT)$/i', $initialJamKerjaRaw, $jamMatch)) {
            $defaultHariMulai = ucfirst(strtolower($jamMatch[1]));
            $defaultHariSelesai = ! empty($jamMatch[2]) ? ucfirst(strtolower($jamMatch[2])) : $defaultHariMulai;
            $defaultJamMulai = $jamMatch[3];
            $defaultJamSelesai = $jamMatch[4];
            $defaultZonaWaktu = strtoupper($jamMatch[5]);
        } else {
            $hasCustomLegacyJamKerja = true;
        }
    }

    $stepFields = [
        2 => ['judul', 'jumlah_kebutuhan', 'deskripsi', 'tanggung_jawab'],
        3 => ['gaji_min', 'gaji_max', 'tunjangan_fasilitas', 'lokasi_kerja', 'sistem_kerja', 'jenis_kerja', 'jam_kerja', 'masa_kontrak'],
        4 => ['dokumen_persyaratan', 'batas_waktu', 'kontak_pendaftaran', 'tahapan_seleksi'],
        5 => ['min_pendidikan', 'jurusan_pendidikan', 'min_pengalaman_tahun', 'terbuka_fresh_graduate', 'skill_wajib', 'skill_wajib.*', 'soft_skills', 'batas_skor_minimal'],
    ];

    $initialStep = 1;
    if ($errors->any()) {
        foreach ($stepFields as $stepNum => $fields) {
            if ($errors->hasAny($fields)) {
                $initialStep = $stepNum;
                break;
            }
        }
    }

    $initialMaxStep = $isEdit ? 5 : max(1, $initialStep);
@endphp

@extends('layouts.perusahaan')

@section('title', ($isEdit ? 'Edit Lowongan' : 'Buat Lowongan Baru').' - JobTrust')

@section('topbar_left')
    <a href="{{ route('perusahaan.lowongan.index') }}" class="jt-btn-secondary px-3 py-1.5 text-xs">
        <x-icon name="arrow-left" class="size-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('page_title', $isEdit ? 'Edit Lowongan' : 'Buat Lowongan Baru')

@section('content')
    <form method="POST"
          novalidate
          action="{{ $isEdit ? route('perusahaan.lowongan.update', $lowongan) : route('perusahaan.lowongan.store') }}"
          x-data="{
              isEdit: @js($isEdit),
              step: @js($initialStep),
              maxReachedStep: @js($initialMaxStep),
              stepError: '',
              skills: @js(array_values($initialSkills)),
              newSkill: '',
              softSkills: @js(array_values($initialSoftSkills)),
              newSoftSkill: '',
              presetJobdesks: @js(array_values($presetJobdesks)),
              jobdeskOptions: @js(array_values($jobdeskOptions)),
              selectedJobdesks: @js(array_values($initialJobdesks)),
              newJobdesk: '',
              jobdeskInputFocused: false,
              get computedTanggungJawab() {
                  return this.selectedJobdesks.join('\n');
              },
              isPresetJobdesk(item) {
                  const target = item.toLowerCase();
                  return this.presetJobdesks.some(j => j.toLowerCase() === target);
              },
              isJobdeskSelected(item) {
                  const target = item.toLowerCase();
                  return this.selectedJobdesks.some(j => j.toLowerCase() === target);
              },
              toggleJobdesk(item) {
                  const target = item.toLowerCase();
                  const idx = this.selectedJobdesks.findIndex(j => j.toLowerCase() === target);
                  if (idx >= 0) {
                      this.selectedJobdesks.splice(idx, 1);
                  } else {
                      this.selectedJobdesks.push(item);
                  }
              },
              removeJobdesk(item) {
                  const target = item.toLowerCase();
                  const idx = this.selectedJobdesks.findIndex(j => j.toLowerCase() === target);
                  if (idx >= 0) {
                      this.selectedJobdesks.splice(idx, 1);
                  }
                  if (!this.isPresetJobdesk(item)) {
                      const optIdx = this.jobdeskOptions.findIndex(j => j.toLowerCase() === target);
                      if (optIdx >= 0) {
                          this.jobdeskOptions.splice(optIdx, 1);
                      }
                  }
              },
              addCustomJobdesk() {
                  const val = this.newJobdesk.trim();
                  if (!val) return;
                  const target = val.toLowerCase();
                  const existingOption = this.jobdeskOptions.find(j => j.toLowerCase() === target);
                  const canonical = existingOption || val;
                  if (!existingOption) {
                      this.jobdeskOptions.push(canonical);
                  }
                  if (!this.isJobdeskSelected(canonical)) {
                      this.selectedJobdesks.push(canonical);
                  }
                  this.newJobdesk = '';
              },
              minScore: {{ $initialScore }},
              jenisKerja: @js($initialJenisKerja),
              freshGrad: @js($initialFreshGrad),
              hariMulai: @js($defaultHariMulai),
              hariSelesai: @js($defaultHariSelesai),
              jamMulai: @js($defaultJamMulai),
              jamSelesai: @js($defaultJamSelesai),
              zonaWaktu: @js($defaultZonaWaktu),
              jamKerjaTouched: @js(! $hasCustomLegacyJamKerja),
              legacyJamKerja: @js($initialJamKerjaRaw),
              get computedJamKerja() {
                  if (!this.jamKerjaTouched && this.legacyJamKerja) {
                      return this.legacyJamKerja;
                  }
                  if (!this.hariMulai || !this.hariSelesai || !this.jamMulai || !this.jamSelesai || !this.zonaWaktu) {
                      return '';
                  }
                  const hariLabel = this.hariMulai === this.hariSelesai
                      ? this.hariMulai
                      : `${this.hariMulai} - ${this.hariSelesai}`;
                  return `${hariLabel}, ${this.jamMulai} - ${this.jamSelesai} ${this.zonaWaktu}`;
              },
              judulSummary: @js((string) old('judul', $isEdit ? $lowongan->judul : '')),
              jumlahSummary: @js((string) old('jumlah_kebutuhan', $isEdit ? ($lowongan->jumlah_kebutuhan ?? 1) : 1)),
              lokasiSummary: @js($initialLokasi),
              sistemSummary: @js((string) old('sistem_kerja', $isEdit ? ($lowongan->sistem_kerja ?? 'WFO') : 'WFO')),
              batasSummary: @js((string) old('batas_waktu', $isEdit ? ($lowongan->batas_waktu?->format('Y-m-d') ?? '') : now()->addDays(30)->format('Y-m-d'))),
              submitting: false,
              addSkill() {
                  const val = this.newSkill.trim();
                  if (!val) return;
                  if (!this.skills.some(s => s.toLowerCase() === val.toLowerCase())) {
                      this.skills.push(val);
                  }
                  this.newSkill = '';
              },
              removeSkill(idx) {
                  this.skills.splice(idx, 1);
              },
              addSoftSkill() {
                  const val = this.newSoftSkill.trim();
                  if (!val) return;
                  if (!this.softSkills.some(s => s.toLowerCase() === val.toLowerCase())) {
                      this.softSkills.push(val);
                  }
                  this.newSoftSkill = '';
              },
              removeSoftSkill(idx) {
                  this.softSkills.splice(idx, 1);
              },
              valOf(id) {
                  return (document.getElementById(id)?.value || '').trim();
              },
              fail(message, focusId) {
                  this.stepError = message;
                  this.$nextTick(() => {
                      const el = document.getElementById(focusId);
                      if (el) {
                          el.focus();
                      }
                  });
                  return false;
              },
              scrollTop() {
                  window.scrollTo({ top: 0, behavior: 'smooth' });
              },
              validateStep(targetStep) {
                  this.stepError = '';

                  if (targetStep === 2) {
                      this.addCustomJobdesk();
                      if (!this.valOf('judul')) {
                          return this.fail('Nama jabatan / judul lowongan wajib diisi.', 'judul');
                      }
                      const qty = Number(this.valOf('jumlah_kebutuhan'));
                      if (!Number.isInteger(qty) || qty < 1 || qty > 500) {
                          return this.fail('Jumlah kebutuhan tenaga kerja minimal 1 orang (maks. 500).', 'jumlah_kebutuhan');
                      }
                      if (this.valOf('deskripsi').length < 30) {
                          return this.fail('Deskripsi pekerjaan minimal 30 karakter agar pelamar memahami konteks peran.', 'deskripsi');
                      }
                      if (this.selectedJobdesks.length === 0) {
                          return this.fail('Pilih minimal 1 tanggung jawab / jobdesk pekerjaan.', 'jobdesk_custom_input');
                      }
                  }

                  if (targetStep === 3) {
                      const gMinRaw = this.valOf('gaji_min');
                      const gMaxRaw = this.valOf('gaji_max');
                      if (gMinRaw !== '' && Number(gMinRaw) < 0) {
                          return this.fail('Gaji minimal tidak boleh bernilai negatif.', 'gaji_min');
                      }
                      if (gMaxRaw !== '' && Number(gMaxRaw) < 0) {
                          return this.fail('Gaji maksimal tidak boleh bernilai negatif.', 'gaji_max');
                      }
                      if (gMinRaw !== '' && gMaxRaw !== '' && Number(gMaxRaw) < Number(gMinRaw)) {
                          return this.fail('Gaji maksimal tidak boleh lebih kecil dari gaji minimal.', 'gaji_max');
                      }
                      if (!this.valOf('lokasi_kerja')) {
                          return this.fail('Lokasi penempatan kerja wajib diisi.', 'lokasi_kerja');
                      }
                      if (!this.valOf('sistem_kerja')) {
                          return this.fail('Sistem kerja (WFO/WFH/Hybrid) wajib dipilih.', 'sistem_kerja');
                      }
                      if (!this.valOf('jenis_kerja')) {
                          return this.fail('Jenis pekerjaan wajib dipilih.', 'jenis_kerja');
                      }
                      if (!this.jamMulai) {
                          return this.fail('Jam mulai kerja wajib dipilih.', 'jam_kerja_mulai');
                      }
                      if (!this.jamSelesai) {
                          return this.fail('Jam selesai kerja wajib dipilih.', 'jam_kerja_selesai');
                      }
                      if (!this.computedJamKerja) {
                          return this.fail('Jam kerja wajib dipilih agar pelamar mengetahui jadwal kerja.', 'jam_kerja_hari_mulai');
                      }
                  }

                  if (targetStep === 4) {
                      if (!this.valOf('dokumen_persyaratan')) {
                          return this.fail('Dokumen persyaratan yang harus disiapkan pelamar wajib diisi.', 'dokumen_persyaratan');
                      }
                      if (!this.valOf('batas_waktu')) {
                          return this.fail('Batas waktu pendaftaran wajib ditentukan.', 'batas_waktu');
                      }
                      if (!this.valOf('tahapan_seleksi')) {
                          return this.fail('Urutan tahapan seleksi wajib diisi.', 'tahapan_seleksi');
                      }
                  }

                  if (targetStep === 5) {
                      this.addSkill();
                      this.addSoftSkill();
                      const exp = Number(this.valOf('min_pengalaman_tahun'));
                      if (this.valOf('min_pengalaman_tahun') === '' || Number.isNaN(exp) || exp < 0) {
                          return this.fail('Minimum pengalaman tahun wajib diisi angka 0 atau lebih.', 'min_pengalaman_tahun');
                      }
                      if (this.skills.length < 1) {
                          return this.fail('Tambahkan minimal 1 Hard Skill wajib untuk sistem Auto-Screening.', 'skill_wajib_input');
                      }
                  }

                  return true;
              },
              nextStep() {
                  if (this.validateStep(this.step) && this.step < 5) {
                      this.step++;
                      if (this.step > this.maxReachedStep) {
                          this.maxReachedStep = this.step;
                      }
                      this.scrollTop();
                  }
              },
              prevStep() {
                  this.stepError = '';
                  if (this.step > 1) {
                      this.step--;
                      this.scrollTop();
                  }
              },
              goToStep(target) {
                  if (target === this.step) return;
                  if (target < this.step || this.isEdit || target <= this.maxReachedStep) {
                      this.stepError = '';
                      this.step = target;
                      this.scrollTop();
                      return;
                  }
                  for (let s = this.step; s < target; s++) {
                      if (!this.validateStep(s)) {
                          this.step = s;
                          return;
                      }
                  }
                  this.step = target;
                  this.maxReachedStep = Math.max(this.maxReachedStep, target);
                  this.scrollTop();
              },
              onSubmitForm(e) {
                  this.addCustomJobdesk();
                  this.addSkill();
                  this.addSoftSkill();
                  for (let s = 2; s <= 5; s++) {
                      if (!this.validateStep(s)) {
                          this.step = s;
                          this.scrollTop();
                          e.preventDefault();
                          return false;
                      }
                  }
                  this.submitting = true;
                  return true;
              }
          }"
          @submit="onSubmitForm($event)">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="form_mode" value="lengkap_v2">

        <div class="mx-auto max-w-4xl space-y-5">
            {{-- =============================================================== --}}
            {{-- STEPPER HORIZONTAL INTERAKTIF 5 TAHAP                           --}}
            {{-- =============================================================== --}}
            <nav aria-label="Tahapan Pembuatan Lowongan" class="jt-card p-3.5 sm:p-4">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                    @foreach ([
                        1 => 'Identitas Perusahaan',
                        2 => 'Informasi Posisi',
                        3 => 'Kompensasi & Kerja',
                        4 => 'Pendaftaran & Seleksi',
                        5 => 'Auto-Screening & Kirim',
                    ] as $idx => $label)
                        <button type="button" @click="goToStep({{ $idx }})"
                                :class="step === {{ $idx }}
                                    ? 'border-[#1D63ED] bg-[#EFF6FF] text-[#0B1F4B] ring-2 ring-[#1D63ED]/15'
                                    : (step > {{ $idx }}
                                        ? 'border-emerald-200 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-50'
                                        : ((isEdit || maxReachedStep >= {{ $idx }})
                                            ? 'border-slate-200 bg-white text-slate-700 hover:border-blue-200 hover:bg-slate-50'
                                            : 'border-slate-100 bg-[#F8FAFC] text-slate-400 cursor-pointer'))"
                                class="flex items-center gap-2 rounded-xl border px-2.5 py-2.5 text-left transition-all duration-150">
                            <span :class="step === {{ $idx }}
                                    ? 'bg-[#1D63ED] text-white'
                                    : (step > {{ $idx }} ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600')"
                                  class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold">
                                <template x-if="step > {{ $idx }}">
                                    <x-icon name="check" class="size-3.5" />
                                </template>
                                <template x-if="step <= {{ $idx }}">
                                    <span>{{ $idx }}</span>
                                </template>
                            </span>
                            <span class="min-w-0 truncate text-xs font-bold">{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </nav>

            {{-- Peringatan Validasi Ringan Per Tahap --}}
            <div x-show="stepError" x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                <x-icon name="alert-triangle" class="mt-0.5 size-4 shrink-0 text-rose-600" />
                <span x-text="stepError"></span>
            </div>

            {{-- =============================================================== --}}
            {{-- KARTU UTAMA WIZARD 5 TAHAP                                      --}}
            {{-- =============================================================== --}}
            <section class="jt-card min-w-0 overflow-hidden">
                <div class="p-6 sm:p-7">
                    {{-- TAHAP 1: Identitas Perusahaan (Otomatis & Read-Only) --}}
                    <div x-show="step === 1"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-xl bg-[#EFF6FF] text-sm font-bold text-[#103080]">1</span>
                                <div>
                                    <h2 class="text-base font-bold text-[#0B1F4B]">Identitas Perusahaan</h2>
                                    <p class="text-xs text-slate-500">Pastikan data perusahaan/UMKM yang akan tampil pada lowongan sudah sesuai.</p>
                                </div>
                            </div>
                            <a href="{{ route('perusahaan.profil.show') }}"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-[#EFF6FF] px-3.5 py-2 text-xs font-bold text-[#1D63ED] transition-colors hover:bg-blue-100">
                                <x-icon name="edit" class="size-4" />
                                <span>Lengkapi Profil</span>
                            </a>
                        </div>

                        <div class="flex flex-wrap items-start gap-4 rounded-2xl border border-slate-200/80 bg-[#F8FAFC] p-5">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Logo {{ $company?->nama_perusahaan }}"
                                     class="size-16 shrink-0 rounded-xl border border-slate-200 bg-white object-cover">
                            @else
                                <div class="flex size-16 shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-white text-[#1D63ED]">
                                    <x-icon :name="$company?->isUmkm() ? 'store' : 'building'" class="size-7" />
                                </div>
                            @endif

                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-bold text-[#0B1F4B]">{{ $company?->nama_perusahaan ?? auth()->user()?->name }}</p>
                                    @if ($company)
                                        <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $company->isUmkm() ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-white text-[#103080]' }}">
                                            {{ $company->tipeLabel() }}
                                        </span>
                                        <x-status-badge :status="$company->status_verifikasi" />
                                    @endif
                                </div>

                                <dl class="grid grid-cols-1 gap-3 pt-1 text-xs sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <dt class="font-semibold text-slate-500">Bidang Usaha</dt>
                                        <dd class="mt-0.5 font-bold text-[#0B1F4B]">{{ $company?->bidang_industri ?? '-' }}</dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="font-semibold text-slate-500">Kontak Resmi</dt>
                                        <dd class="mt-0.5 truncate font-bold text-[#0B1F4B]">{{ $company?->email_kontak ?? auth()->user()?->email }}</dd>
                                    </div>
                                    <div class="min-w-0 sm:col-span-2">
                                        <dt class="font-semibold text-slate-500">Alamat / Wilayah Sulawesi</dt>
                                        <dd class="mt-0.5 text-slate-700">
                                            {{ collect([$company?->kabupaten_kota, $company?->provinsi, $company?->alamat])->filter()->implode(', ') ?: '-' }}
                                        </dd>
                                    </div>
                                    @if ($company?->website_url)
                                        <div class="min-w-0 sm:col-span-2">
                                            <dt class="font-semibold text-slate-500">Website Resmi</dt>
                                            <dd class="mt-0.5">
                                                <a href="{{ $company->website_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-bold text-[#1D63ED] hover:underline">
                                                    <x-icon name="globe" class="size-3.5" />
                                                    <span>{{ $company->website_url }}</span>
                                                </a>
                                            </dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-[#EFF6FF] px-4 py-3 text-xs text-[#0B1F4B]">
                            <x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-[#1D63ED]" />
                            <span>Identitas ini diisi otomatis dari profil akun Anda. Jika sudah benar, klik <strong>Lanjut ke Informasi Posisi</strong> di bawah.</span>
                        </div>
                    </div>

                    {{-- TAHAP 2: Informasi Posisi (Item 2, 3, 4, 5) --}}
                    <div x-show="step === 2" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-4">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-[#EFF6FF] text-sm font-bold text-[#103080]">2</span>
                            <div>
                                <h2 class="text-base font-bold text-[#0B1F4B]">Informasi Posisi &amp; Pekerjaan</h2>
                                <p class="text-xs text-slate-500">Nama jabatan, kuota kebutuhan, gambaran umum peran, dan tanggung jawab utama.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <div class="min-w-0 md:col-span-8">
                                <x-required-field>
                                    <x-slot:label>
                                        <label for="judul" class="block text-xs font-bold text-slate-700">
                                            Nama Jabatan / Judul Lowongan
                                        </label>
                                    </x-slot:label>
                                    <input id="judul" name="judul" type="text" x-model="judulSummary"
                                           value="{{ old('judul', $isEdit ? $lowongan->judul : '') }}"
                                           placeholder="Contoh: Backend Engineer (Laravel / Go)"
                                           class="jt-input">
                                </x-required-field>
                            </div>

                            <div class="min-w-0 md:col-span-4">
                                <x-required-field>
                                    <x-slot:label>
                                        <label for="jumlah_kebutuhan" class="block text-xs font-bold text-slate-700">
                                            Jumlah Kebutuhan (Orang)
                                        </label>
                                    </x-slot:label>
                                    <input id="jumlah_kebutuhan" name="jumlah_kebutuhan" type="number" min="1" max="500" x-model="jumlahSummary"
                                           value="{{ old('jumlah_kebutuhan', $isEdit ? ($lowongan->jumlah_kebutuhan ?? 1) : 1) }}"
                                           class="jt-input">
                                </x-required-field>
                            </div>
                        </div>

                        <div>
                            <x-required-field hint="Min. 30 karakter">
                                <x-slot:label>
                                    <label for="deskripsi" class="block text-xs font-bold text-slate-700">Deskripsi Pekerjaan</label>
                                </x-slot:label>
                                <p class="mb-1.5 text-[11px] text-slate-500">Jelaskan konteks peran, tim, dan tujuan posisi ini. Hindari kalimat permintaan biaya pendaftaran.</p>
                                <textarea id="deskripsi" name="deskripsi" rows="4"
                                          placeholder="Contoh: Mengembangkan layanan backend berkinerja tinggi untuk aplikasi layanan pelanggan di Sulawesi..."
                                          class="jt-input leading-relaxed">{{ old('deskripsi', $isEdit ? $lowongan->deskripsi : '') }}</textarea>
                            </x-required-field>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label class="text-xs font-bold text-slate-700">Tanggung Jawab / Jobdesk Pekerjaan</label>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-semibold text-[#103080]" x-text="selectedJobdesks.length + ' dipilih'">0 dipilih</span>
                                    <span :class="(selectedJobdesks.length === 0 && !jobdeskInputFocused) ? 'opacity-100' : 'opacity-0'"
                                          aria-hidden="true"
                                          class="text-rose-500 font-semibold text-sm leading-none select-none transition-opacity duration-150">*</span>
                                </div>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">Klik tombol jobdesk yang relevan (bisa pilih lebih dari satu), atau tambahkan jobdesk khusus di bawah.</p>

                            <input id="tanggung_jawab" type="hidden" name="tanggung_jawab" :value="computedTanggungJawab">

                            <div class="mt-2 rounded-xl border border-slate-200 bg-[#F8FAFC] p-3.5">
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="(item, idx) in jobdeskOptions" :key="item + '-' + idx">
                                        <div class="contents">
                                            <button type="button"
                                                    x-show="!isJobdeskSelected(item)"
                                                    @click="toggleJobdesk(item)"
                                                    aria-pressed="false"
                                                    class="jt-jobdesk-chip jt-jobdesk-chip--idle">
                                                <x-icon name="plus" class="size-3.5 shrink-0 text-slate-500" />
                                                <span x-text="item"></span>
                                            </button>

                                            <div x-show="isJobdeskSelected(item)"
                                                 x-cloak
                                                 class="jt-jobdesk-chip jt-jobdesk-chip--active">
                                                <button type="button"
                                                        @click="toggleJobdesk(item)"
                                                        aria-pressed="true"
                                                        class="inline-flex items-center gap-1.5 text-left focus-visible:outline-none">
                                                    <x-icon name="check" class="size-3.5 shrink-0 text-white" />
                                                    <span x-text="item"></span>
                                                </button>
                                                <button type="button"
                                                        @click="removeJobdesk(item)"
                                                        title="Hapus jobdesk"
                                                        aria-label="Hapus jobdesk"
                                                        class="ml-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded-full text-white/90 transition-colors hover:bg-white/20 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                                                    <x-icon name="x" class="size-3" />
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-3 flex items-center gap-2 border-t border-slate-200/80 pt-3">
                                    <div class="min-w-0 flex-1">
                                        <input id="jobdesk_custom_input" type="text" x-model="newJobdesk"
                                               @focus="jobdeskInputFocused = true"
                                               @blur="jobdeskInputFocused = false"
                                               @keydown.enter.prevent="addCustomJobdesk()"
                                               placeholder="+ Tambah Jobdesk Lainnya (lalu tekan Enter atau klik Tambah)..."
                                               class="jt-input bg-white py-2 text-xs">
                                    </div>
                                    <button type="button" @click="addCustomJobdesk()"
                                            class="jt-btn-secondary shrink-0 px-3 py-2 text-xs text-[#0060D0]">
                                        <x-icon name="plus" class="size-4" />
                                        <span>Tambah</span>
                                    </button>
                                </div>
                            </div>
                            @error('tanggung_jawab')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- TAHAP 3: Kompensasi & Kerja (Item 9, 10, 11) --}}
                    <div x-show="step === 3" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-4">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-[#EFF6FF] text-sm font-bold text-[#103080]">3</span>
                            <div>
                                <h2 class="text-base font-bold text-[#0B1F4B]">Kompensasi, Lokasi &amp; Waktu Kerja</h2>
                                <p class="text-xs text-slate-500">Transparansi kisaran gaji, tunjangan fasilitas, lokasi penempatan, sistem kerja, dan jam kerja.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <label for="gaji_min" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Gaji Minimal (Rp / Bulan)</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                                </label>
                                <input id="gaji_min" name="gaji_min" type="number" min="0" step="100000"
                                       value="{{ old('gaji_min', $isEdit ? $lowongan->gaji_min : '') }}"
                                       placeholder="Contoh: 5000000"
                                       class="jt-input mt-1.5">
                            </div>

                            <div class="min-w-0">
                                <label for="gaji_max" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Gaji Maksimal (Rp / Bulan)</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                                </label>
                                <input id="gaji_max" name="gaji_max" type="number" min="0" step="100000"
                                       value="{{ old('gaji_max', $isEdit ? $lowongan->gaji_max : '') }}"
                                       placeholder="Contoh: 8500000 (kosongkan = Kompetitif)"
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div>
                            <label for="tunjangan_fasilitas" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                <span>Tunjangan &amp; Fasilitas</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                            </label>
                            <textarea id="tunjangan_fasilitas" name="tunjangan_fasilitas" rows="2"
                                      placeholder="Contoh: BPJS Kesehatan & Ketenagakerjaan, uang makan, bonus kinerja tahunan, tunjangan transportasi"
                                      class="jt-input mt-1.5">{{ old('tunjangan_fasilitas', $isEdit ? $lowongan->tunjangan_fasilitas : '') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <x-required-field show-when="!lokasiSummary">
                                    <x-slot:label>
                                        <label for="lokasi_kerja" class="block text-xs font-bold text-slate-700">
                                            Lokasi Penempatan (6 Wilayah Ajatappareng)
                                        </label>
                                    </x-slot:label>
                                    <select id="lokasi_kerja" name="lokasi_kerja" x-model="lokasiSummary" class="jt-input">
                                        <option value="">Pilih Wilayah Ajatappareng</option>
                                        @foreach ($ajatapparengLocations as $lokasiOption => $lokasiOptionLabel)
                                            <option value="{{ $lokasiOption }}" @selected($initialLokasi === $lokasiOption)>{{ $lokasiOptionLabel }}</option>
                                        @endforeach
                                    </select>
                                </x-required-field>
                                <p class="mt-1 text-[11px] text-slate-500">Cakupan penempatan kerja khusus 6 Wilayah Ajatappareng (Kota Parepare, Kab. Pinrang, Kab. Sidrap, Kab. Barru, Kab. Soppeng, dan Kab. Enrekang).</p>
                            </div>

                            <div class="min-w-0">
                                <x-required-field show-when="!sistemSummary">
                                    <x-slot:label>
                                        <label for="sistem_kerja" class="block text-xs font-bold text-slate-700">
                                            Sistem Kerja
                                        </label>
                                    </x-slot:label>
                                    <select id="sistem_kerja" name="sistem_kerja" x-model="sistemSummary" class="jt-input">
                                        @foreach (\App\Models\Lowongan::SISTEM_KERJA_OPTIONS as $sistem)
                                            <option value="{{ $sistem }}" @selected(old('sistem_kerja', $isEdit ? ($lowongan->sistem_kerja ?? 'WFO') : 'WFO') === $sistem)>{{ $sistem }}</option>
                                        @endforeach
                                    </select>
                                </x-required-field>
                                <p class="mt-1 text-[11px] text-slate-500">Memilih WFH otomatis memberi bobot lokasi 5% pada Auto-Screening.</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="min-w-0 md:max-w-sm">
                                <x-required-field show-when="!jenisKerja">
                                    <x-slot:label>
                                        <label for="jenis_kerja" class="block text-xs font-bold text-slate-700">
                                            Jenis Pekerjaan
                                        </label>
                                    </x-slot:label>
                                    <select id="jenis_kerja" name="jenis_kerja" x-model="jenisKerja" class="jt-input">
                                        @foreach (\App\Models\Lowongan::JENIS_KERJA_OPTIONS as $jenis)
                                            <option value="{{ $jenis }}" @selected($initialJenisKerja === $jenis)>{{ $jenis }}</option>
                                        @endforeach
                                    </select>
                                </x-required-field>
                            </div>

                            <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-700">Jam Kerja</span>
                                </div>
                                <input id="jam_kerja" name="jam_kerja" type="hidden" :value="computedJamKerja">

                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                    <div class="min-w-0">
                                        <label for="jam_kerja_hari_mulai" class="block text-[11px] font-semibold text-slate-500">Hari Mulai</label>
                                        <select id="jam_kerja_hari_mulai" x-model="hariMulai" @change="jamKerjaTouched = true" class="jt-input mt-1 bg-white">
                                            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $hari)
                                                <option value="{{ $hari }}">{{ $hari }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="min-w-0">
                                        <label for="jam_kerja_hari_selesai" class="block text-[11px] font-semibold text-slate-500">Hari Selesai</label>
                                        <select id="jam_kerja_hari_selesai" x-model="hariSelesai" @change="jamKerjaTouched = true" class="jt-input mt-1 bg-white">
                                            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $hari)
                                                <option value="{{ $hari }}">{{ $hari }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="min-w-0">
                                        <label for="jam_kerja_mulai" class="block text-[11px] font-semibold text-slate-500">Jam Mulai</label>
                                        <input id="jam_kerja_mulai" type="time" x-model="jamMulai" @input="jamKerjaTouched = true" @change="jamKerjaTouched = true"
                                               class="jt-input mt-1 bg-white">
                                    </div>

                                    <div class="min-w-0">
                                        <label for="jam_kerja_selesai" class="block text-[11px] font-semibold text-slate-500">Jam Selesai</label>
                                        <input id="jam_kerja_selesai" type="time" x-model="jamSelesai" @input="jamKerjaTouched = true" @change="jamKerjaTouched = true"
                                               class="jt-input mt-1 bg-white">
                                    </div>

                                    <div class="min-w-0">
                                        <label for="jam_kerja_zona" class="block text-[11px] font-semibold text-slate-500">Zona Waktu</label>
                                        <select id="jam_kerja_zona" x-model="zonaWaktu" @change="jamKerjaTouched = true" class="jt-input mt-1 bg-white">
                                            @foreach (['WITA', 'WIB', 'WIT'] as $zona)
                                                <option value="{{ $zona }}">{{ $zona }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-semibold text-slate-500">Pratinjau Jadwal:</span>
                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-white px-2.5 py-1 font-bold text-[#0B1F4B]">
                                        <x-icon name="clock" class="size-3.5 text-[#1D63ED]" />
                                        <span x-text="computedJamKerja || '-'">{{ $initialJamKerjaRaw ?: 'Senin - Jumat, 08:00 - 17:00 WITA' }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div x-show="jenisKerja === 'Kontrak' || jenisKerja === 'Magang' || @js((bool) old('masa_kontrak', $isEdit ? $lowongan->masa_kontrak : false))"
                             x-transition
                             x-cloak
                             class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                            <label for="masa_kontrak" class="flex items-center justify-between text-xs font-bold text-[#0B1F4B]">
                                <span>Masa Kontrak / Durasi Magang</span>
                                <span class="rounded bg-white px-2 py-0.5 text-[10px] font-semibold text-amber-800">Disarankan untuk Kontrak/Magang</span>
                            </label>
                            <input id="masa_kontrak" name="masa_kontrak" type="text"
                                   value="{{ old('masa_kontrak', $isEdit ? $lowongan->masa_kontrak : '') }}"
                                   placeholder="Contoh: Kontrak 12 bulan (dapat diperpanjang) atau Magang 6 bulan"
                                   class="jt-input mt-1.5 bg-white">
                        </div>
                    </div>

                    {{-- TAHAP 4: Pendaftaran & Seleksi (Item 12) --}}
                    <div x-show="step === 4" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-4">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-[#EFF6FF] text-sm font-bold text-[#103080]">4</span>
                            <div>
                                <h2 class="text-base font-bold text-[#0B1F4B]">Informasi Pendaftaran &amp; Seleksi</h2>
                                <p class="text-xs text-slate-500">Dokumen persyaratan pelamar, tenggat lamaran, info tambahan, dan urutan seleksi.</p>
                            </div>
                        </div>

                        <div>
                            <x-required-field>
                                <x-slot:label>
                                    <label for="dokumen_persyaratan" class="block text-xs font-bold text-slate-700">
                                        Dokumen yang Harus Disiapkan Pelamar
                                    </label>
                                </x-slot:label>
                                <textarea id="dokumen_persyaratan" name="dokumen_persyaratan" rows="3"
                                          placeholder="Contoh: CV terbaru (PDF/DOCX), Portofolio proyek/GitHub, Ijazah & Transkrip Nilai"
                                          class="jt-input">{{ old('dokumen_persyaratan', $isEdit ? $lowongan->dokumen_persyaratan : '') }}</textarea>
                            </x-required-field>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <x-required-field show-when="!batasSummary">
                                    <x-slot:label>
                                        <label for="batas_waktu" class="block text-xs font-bold text-slate-700">
                                            Batas Waktu Pendaftaran
                                        </label>
                                    </x-slot:label>
                                    <input id="batas_waktu" name="batas_waktu" type="date" x-model="batasSummary"
                                           value="{{ old('batas_waktu', $isEdit ? $lowongan->batas_waktu?->format('Y-m-d') : now()->addDays(30)->format('Y-m-d')) }}"
                                           class="jt-input">
                                </x-required-field>
                            </div>

                            <div class="min-w-0">
                                <label for="kontak_pendaftaran" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Kontak / Tautan Info Tambahan</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                                </label>
                                <input id="kontak_pendaftaran" name="kontak_pendaftaran" type="text"
                                       value="{{ old('kontak_pendaftaran', $isEdit ? $lowongan->kontak_pendaftaran : '') }}"
                                       placeholder="hr@perusahaan.co.id / halaman karir resmi"
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div class="flex items-start gap-2 rounded-xl border border-blue-200 bg-[#EFF6FF] px-3.5 py-2.5 text-xs text-[#0B1F4B]">
                            <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-[#1D63ED]" />
                            <span>Pengiriman lamaran &amp; berkas CV utama pelamar tetap diproses langsung di dalam sistem <strong>JobTrust</strong> agar Auto-Screening CV berjalan otomatis.</span>
                        </div>

                        <div>
                            <x-required-field>
                                <x-slot:label>
                                    <label for="tahapan_seleksi" class="block text-xs font-bold text-slate-700">
                                        Urutan Tahapan Seleksi
                                    </label>
                                </x-slot:label>
                                <textarea id="tahapan_seleksi" name="tahapan_seleksi" rows="3"
                                          placeholder="Contoh: 1. Auto-Screening CV JobTrust -> 2. Tes Teknis Online -> 3. Wawancara HR & User -> 4. Penawaran Kerja"
                                          class="jt-input">{{ old('tahapan_seleksi', $isEdit ? $lowongan->tahapan_seleksi : '') }}</textarea>
                            </x-required-field>
                        </div>
                    </div>

                    {{-- TAHAP 5: Auto-Screening & Kirim (Item 6, 7, 8 + Ringkasan) --}}
                    <div x-show="step === 5" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-xl bg-[#EFF6FF] text-sm font-bold text-[#103080]">5</span>
                                <div>
                                    <h2 class="text-base font-bold text-[#0B1F4B]">Kriteria Wajib (Auto-Screening)</h2>
                                    <p class="text-xs text-slate-500">Atur syarat wajib pendidikan, pengalaman, hard skills, soft skills, dan batas skor minimal.</p>
                                </div>
                            </div>
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Seleksi Otomatis</span>
                        </div>

                        {{-- Ringkasan Singkat Lowongan --}}
                        <div class="rounded-xl border border-blue-200/80 bg-[#EFF6FF]/60 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#103080]">Ringkasan Lowongan Anda</p>
                            <div class="mt-2 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                                <p class="truncate"><strong class="text-slate-600">Jabatan:</strong> <span class="font-bold text-[#0B1F4B]" x-text="judulSummary || '-'"></span></p>
                                <p class="truncate"><strong class="text-slate-600">Kebutuhan:</strong> <span class="font-bold text-[#0B1F4B]" x-text="(jumlahSummary || 1) + ' orang'"></span></p>
                                <p class="truncate"><strong class="text-slate-600">Lokasi &amp; Sistem:</strong> <span class="font-bold text-[#0B1F4B]" x-text="(lokasiSummary || '-') + ' (' + sistemSummary + ' • ' + jenisKerja + ')'"></span></p>
                                <p class="truncate"><strong class="text-slate-600">Batas Lamaran:</strong> <span class="font-bold text-[#0B1F4B]" x-text="batasSummary || '-'"></span></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <x-required-field>
                                    <x-slot:label>
                                        <label for="min_pendidikan" class="block text-xs font-bold text-slate-700">
                                            Minimum Pendidikan
                                        </label>
                                    </x-slot:label>
                                    <select id="min_pendidikan" name="min_pendidikan" class="jt-input">
                                        @foreach (\App\Services\AutoScreeningService::EDUCATION_LABELS as $val => $label)
                                            <option value="{{ $val }}" @selected(old('min_pendidikan', $kriteria?->min_pendidikan ?? 'S1') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </x-required-field>
                            </div>

                            <div class="min-w-0">
                                <label for="jurusan_pendidikan" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Jurusan / Bidang Ilmu</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                                </label>
                                <input id="jurusan_pendidikan" name="jurusan_pendidikan" type="text"
                                       value="{{ old('jurusan_pendidikan', $isEdit ? $lowongan->jurusan_pendidikan : '') }}"
                                       placeholder="Teknik Informatika / Semua Jurusan"
                                       class="jt-input mt-1.5">
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-center">
                                <div class="min-w-0">
                                    <label for="min_pengalaman_tahun" class="block text-xs font-bold text-slate-700">Minimum Pengalaman (Tahun)</label>
                                    <input id="min_pengalaman_tahun" name="min_pengalaman_tahun" type="number" min="0" max="40"
                                           value="{{ old('min_pengalaman_tahun', $kriteria?->min_pengalaman_tahun ?? 1) }}"
                                           class="jt-input mt-1.5 bg-white">
                                </div>

                                <label for="terbuka_fresh_graduate"
                                       class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 transition-colors hover:border-blue-200 sm:mt-5">
                                    <input id="terbuka_fresh_graduate" name="terbuka_fresh_graduate" type="checkbox" value="1"
                                           x-model="freshGrad"
                                           class="size-4 rounded border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                                    <span class="text-xs font-bold text-[#0B1F4B]">Terbuka untuk Fresh Graduate</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            {{-- Interactive Chips Hard Skills Wajib --}}
                            <div>
                                <label for="skill_wajib_input" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Hard Skills Wajib (Auto-Screening)</span>
                                    <span class="text-[11px] font-medium text-slate-400">Min. 1 keahlian</span>
                                </label>
                                <p class="mt-0.5 text-[11px] text-slate-500">Menentukan bobot 50% perhitungan skor CV.</p>
                                <div class="mt-2 rounded-xl border border-slate-200 bg-white p-3">
                                    <div class="flex flex-wrap gap-2" x-show="skills.length > 0">
                                        <template x-for="(skill, idx) in skills" :key="skill + '-' + idx">
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-[#EFF6FF] px-2.5 py-1 text-xs font-bold text-[#103080]">
                                                <span x-text="skill"></span>
                                                <button type="button" @click="removeSkill(idx)"
                                                        class="rounded text-blue-500 hover:text-rose-600"
                                                        aria-label="Hapus hard skill">
                                                    <x-icon name="x" class="size-3.5" />
                                                </button>
                                                <input type="hidden" name="skill_wajib[]" :value="skill">
                                            </span>
                                        </template>
                                    </div>

                                    <div class="mt-2.5 flex items-center gap-2">
                                        <input id="skill_wajib_input" type="text" x-model="newSkill"
                                               @keydown.enter.prevent="addSkill()"
                                               placeholder="Contoh: Laravel, SQL, Excel..."
                                               class="jt-input bg-[#F8FAFC] py-2 focus:bg-white">
                                        <button type="button" @click="addSkill()" class="jt-btn-secondary shrink-0 px-3 py-2 text-xs text-[#1D63ED]">
                                            <x-icon name="plus" class="size-4" />
                                            <span>Tambah</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Interactive Chips Soft Skills --}}
                            <div>
                                <label for="soft_skill_input" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                    <span>Soft Skills (Nonteknis)</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                                </label>
                                <p class="mt-0.5 text-[11px] text-slate-500">Keterampilan perilaku atau kerja sama tim.</p>
                                <div class="mt-2 rounded-xl border border-slate-200 bg-white p-3">
                                    <div class="flex flex-wrap gap-2" x-show="softSkills.length > 0">
                                        <template x-for="(soft, idx) in softSkills" :key="soft + '-' + idx">
                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">
                                                <span x-text="soft"></span>
                                                <button type="button" @click="removeSoftSkill(idx)"
                                                        class="rounded text-emerald-600 hover:text-rose-600"
                                                        aria-label="Hapus soft skill">
                                                    <x-icon name="x" class="size-3.5" />
                                                </button>
                                                <input type="hidden" name="soft_skills[]" :value="soft">
                                            </span>
                                        </template>
                                    </div>

                                    <div class="mt-2.5 flex items-center gap-2">
                                        <input id="soft_skill_input" type="text" x-model="newSoftSkill"
                                               @keydown.enter.prevent="addSoftSkill()"
                                               placeholder="Contoh: Komunikasi, Kerja Tim..."
                                               class="jt-input bg-[#F8FAFC] py-2 focus:bg-white">
                                        <button type="button" @click="addSoftSkill()" class="jt-btn-secondary shrink-0 px-3 py-2 text-xs text-emerald-700">
                                            <x-icon name="plus" class="size-4" />
                                            <span>Tambah</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Slider Batas Skor Minimal --}}
                        <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <label for="batas_skor_minimal" class="text-xs font-bold text-[#0B1F4B]">Batas Skor Kecocokan Minimum</label>
                                    <p class="text-[11px] text-slate-500">Bobot: Skill 50% &bull; Pendidikan 25% &bull; Pengalaman 20% &bull; Domisili 5%</p>
                                </div>
                                <span class="shrink-0 rounded-lg border border-blue-200 bg-white px-3 py-1 text-lg font-bold text-[#1D63ED]" x-text="minScore + '%'">{{ $initialScore }}%</span>
                            </div>

                            <input id="batas_skor_minimal" name="batas_skor_minimal" type="range" min="0" max="100" step="1"
                                   x-model="minScore"
                                   class="mt-3 h-2 w-full cursor-pointer appearance-none rounded-lg bg-blue-100 accent-[#1D63ED]">

                            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                                <span>0% (Longgar)</span>
                                <span>Kandidat di bawah batas ditolak otomatis</span>
                                <span>100% (Ketat)</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =============================================================== --}}
                {{-- FOOTER NAVIGASI WIZARD (KONSISTEN DI BAWAH KARTU)               --}}
                {{-- =============================================================== --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-[#F8FAFC] px-6 py-4">
                    <div class="min-w-[110px]">
                        <button type="button" x-show="step > 1" x-cloak @click="prevStep()"
                                class="jt-btn-secondary px-4 py-2.5 text-xs">
                            <x-icon name="arrow-left" class="size-4" />
                            <span>Kembali</span>
                        </button>
                    </div>

                    <span class="text-xs font-bold text-slate-500" x-text="'Tahap ' + step + ' dari 5'">Tahap 1 dari 5</span>

                    <div class="flex flex-wrap items-center justify-end gap-2.5">
                        <button type="button" x-show="step < 5" @click="nextStep()"
                                class="jt-btn-primary px-5 py-2.5 text-xs">
                            <span x-text="step === 1 ? 'Lanjut ke Informasi Posisi' : 'Lanjut'">Lanjut</span>
                            <x-icon name="arrow-right" class="size-4" />
                        </button>

                        <div x-show="step === 5" x-cloak class="flex flex-wrap items-center gap-2.5">
                            <button type="submit" name="simpan_draft" value="1" :disabled="submitting" class="jt-btn-secondary px-5 py-2.5 text-xs">
                                Simpan Draft
                            </button>
                            <button type="submit" name="simpan_draft" value="0" :disabled="submitting" class="jt-btn-primary px-6 py-2.5 text-xs">
                                <span x-show="submitting" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                                <span>Kirim &amp; Verifikasi</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </form>
@endsection
