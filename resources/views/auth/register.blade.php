@extends('layouts.auth')

@section('title', 'Daftar Akun - JobTrust')
@section('auth_max_width', 'max-w-2xl')
@section('auth_headline', 'Rekrutmen Terverifikasi Wilayah Ajatappareng')
@section('auth_subheadline', 'Daftar sebagai Pencari Kerja untuk Auto-Screening CV instan, atau sebagai Penyedia Kerja (Perusahaan / UMKM) di 6 Wilayah Ajatappareng.')

@section('auth_badges')
    <span class="inline-flex items-center gap-1.5">
        <x-icon name="shield-check" class="size-4 text-emerald-600" />
        Dokumen Legalitas Terproteksi (Privat)
    </span>
    <span class="inline-flex items-center gap-1.5">
        <x-icon name="map-pin" class="size-4 text-[#1D63ED]" />
        Cakupan 6 Wilayah Ajatappareng
    </span>
@endsection

@php
    $initialRole = old('role', request('role') === 'perusahaan' ? 'perusahaan' : 'pencari_kerja');
    if (! in_array($initialRole, ['pencari_kerja', 'perusahaan'], true)) {
        $initialRole = 'pencari_kerja';
    }

    $initialTipe = old('tipe_usaha', request('tipe_usaha') === 'umkm' ? 'umkm' : 'perusahaan');
    if (! in_array($initialTipe, ['perusahaan', 'umkm'], true)) {
        $initialTipe = 'perusahaan';
    }

    $stepFields = [
        1 => ['nama_pic', 'jabatan_pic', 'email', 'no_whatsapp', 'password', 'password_confirmation'],
        2 => ['nama_perusahaan', 'logo', 'bidang_industri', 'skala_perusahaan', 'deskripsi_perusahaan', 'website_url', 'media_sosial', 'email_kontak'],
        3 => ['provinsi', 'kabupaten_kota', 'alamat', 'google_maps_url'],
        4 => ['bentuk_badan_usaha', 'nib', 'npwp', 'dokumen_nib_sk', 'dokumen_id_hrd', 'dokumen_ktp_owner', 'dokumen_bukti_usaha', 'pakta_integritas'],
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

    $ajatapparengOptions = $ajatapparengMap ?? config('sulawesi.ajatappareng', []);
    $oldProvinsi = $errors->has('provinsi') ? '' : (string) old('provinsi', 'Sulawesi Selatan');
    $oldKabKota = $errors->has('kabupaten_kota') ? '' : (string) old('kabupaten_kota', '');
    $errClass = 'border-rose-400 bg-rose-50/30 focus:border-rose-500 focus:ring-rose-500/15';
@endphp

@section('content')
    <div x-data="{
            role: @js($initialRole),
            tipeUsaha: @js($initialTipe),
            step: @js($initialStep),
            showPassword: false,
            showConfirmPassword: false,
            submitting: false,
            stepError: '',
            clientErrors: {},
            ajatapparengOptions: @js($ajatapparengOptions),
            provinsi: @js($oldProvinsi),
            kabupatenKota: @js($oldKabKota),
            logoPreview: null,
            logoName: '',
            docNames: {
                dokumen_nib_sk: '',
                dokumen_id_hrd: '',
                dokumen_ktp_owner: '',
                dokumen_bukti_usaha: '',
            },
            get kotaOptions() {
                if (this.provinsi !== 'Sulawesi Selatan') {
                    return [];
                }
                return Object.entries(this.ajatapparengOptions).map(([value, label]) => ({ value, label }));
            },
            onProvinsiChange() {
                if (!this.kotaOptions.some(item => item.value === this.kabupatenKota)) {
                    this.kabupatenKota = '';
                }
            },
            selectTipe(val) {
                this.tipeUsaha = val;
                this.stepError = '';
                this.clientErrors = {};
            },
            clearClientError(field) {
                if (this.clientErrors[field]) {
                    delete this.clientErrors[field];
                }
            },
            setStepFailure(field, message, focusId) {
                this.stepError = message;
                if (field) {
                    this.clientErrors[field] = message;
                }
                this.$nextTick(() => {
                    const el = focusId ? document.getElementById(focusId) : null;
                    if (el) {
                        el.focus();
                    }
                });
                return false;
            },
            isValidEmail(val) {
                return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val);
            },
            isValidHttpUrl(val) {
                try {
                    const parsed = new URL(val);
                    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
                } catch (e) {
                    return false;
                }
            },
            validateFileInput(id, allowedExts, maxMb) {
                const el = document.getElementById(id);
                const file = el?.files?.[0];
                if (!file) {
                    return { ok: false, reason: 'missing' };
                }
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!allowedExts.includes(ext)) {
                    return { ok: false, reason: 'type' };
                }
                if (file.size > maxMb * 1024 * 1024) {
                    return { ok: false, reason: 'size' };
                }
                return { ok: true };
            },
            handleLogoChange(event) {
                this.clearClientError('logo');
                const file = event.target.files[0];
                if (!file) {
                    this.logoPreview = null;
                    this.logoName = '';
                    return;
                }
                const check = this.validateFileInput('logo_input', ['jpg', 'jpeg', 'png'], 2);
                if (!check.ok) {
                    this.logoPreview = null;
                    this.logoName = '';
                    event.target.value = '';
                    this.clientErrors.logo = check.reason === 'size'
                        ? 'Ukuran logo maksimal 2 MB.'
                        : 'Format logo wajib JPG atau PNG.';
                    return;
                }
                this.logoName = file.name;
                this.logoPreview = URL.createObjectURL(file);
            },
            handleDocChange(key, event, allowedExts) {
                this.clearClientError(key);
                const file = event.target.files[0];
                if (!file) {
                    this.docNames[key] = '';
                    return;
                }
                const check = this.validateFileInput(key, allowedExts, 5);
                if (!check.ok) {
                    this.docNames[key] = '';
                    event.target.value = '';
                    this.clientErrors[key] = check.reason === 'size'
                        ? 'Ukuran dokumen maksimal 5 MB.'
                        : 'Format berkas wajib ' + allowedExts.map(e => e.toUpperCase()).join('/') + '.';
                    return;
                }
                this.docNames[key] = file.name;
            },
            valOf(id) {
                return (document.getElementById(id)?.value || '').trim();
            },
            validateStep(targetStep) {
                this.stepError = '';
                this.clientErrors = {};
                if (this.role !== 'perusahaan') {
                    return true;
                }

                if (targetStep === 1) {
                    if (!this.valOf('nama_pic')) {
                        return this.setStepFailure('nama_pic', this.tipeUsaha === 'perusahaan' ? 'Nama PIC HRD wajib diisi.' : 'Nama Pemilik Usaha (sesuai KTP) wajib diisi.', 'nama_pic');
                    }
                    if (this.tipeUsaha === 'perusahaan' && !this.valOf('jabatan_pic')) {
                        return this.setStepFailure('jabatan_pic', 'Jabatan PIC HRD wajib diisi untuk Perusahaan/Instansi.', 'jabatan_pic');
                    }
                    const email = this.valOf('email_perusahaan');
                    if (!email || !this.isValidEmail(email)) {
                        return this.setStepFailure('email', 'Format email akun tidak valid (contoh: nama@perusahaan.id).', 'email_perusahaan');
                    }
                    const rawWa = this.valOf('no_whatsapp');
                    if (/[a-zA-Z]/.test(rawWa)) {
                        return this.setStepFailure('no_whatsapp', 'Nomor WhatsApp hanya boleh berisi angka (contoh: 081234567890).', 'no_whatsapp');
                    }
                    const wa = rawWa.replace(/[\s\-\.\(\)]+/g, '');
                    if (!/^(\+?62|0)[0-9]{8,15}$/.test(wa)) {
                        return this.setStepFailure('no_whatsapp', 'Nomor WhatsApp aktif wajib 10-16 digit angka (awalan 08 atau +62).', 'no_whatsapp');
                    }
                    const pw = document.getElementById('password_perusahaan')?.value || '';
                    const pwc = document.getElementById('password_confirmation')?.value || '';
                    if (pw.length < 8) {
                        return this.setStepFailure('password', 'Kata sandi minimal 8 karakter.', 'password_perusahaan');
                    }
                    if (pw !== pwc) {
                        return this.setStepFailure('password_confirmation', 'Konfirmasi kata sandi tidak cocok.', 'password_confirmation');
                    }
                }

                if (targetStep === 2) {
                    if (!this.valOf('nama_perusahaan')) {
                        return this.setStepFailure('nama_perusahaan', this.tipeUsaha === 'perusahaan' ? 'Nama Perusahaan/Instansi wajib diisi.' : 'Nama Usaha / Brand wajib diisi.', 'nama_perusahaan');
                    }
                    const logoCheck = this.validateFileInput('logo_input', ['jpg', 'jpeg', 'png'], 2);
                    if (!logoCheck.ok) {
                        const msg = logoCheck.reason === 'size'
                            ? 'Ukuran logo / foto usaha maksimal 2 MB.'
                            : (logoCheck.reason === 'type' ? 'Format logo / foto usaha wajib JPG atau PNG.' : 'Logo perusahaan atau foto tampak depan usaha wajib diunggah.');
                        return this.setStepFailure('logo', msg, 'logo_input');
                    }
                    if (!this.valOf('bidang_industri')) {
                        return this.setStepFailure('bidang_industri', this.tipeUsaha === 'perusahaan' ? 'Bidang industri wajib diisi.' : 'Kategori usaha UMKM wajib diisi.', 'bidang_industri');
                    }
                    if (this.tipeUsaha === 'perusahaan' && !this.valOf('skala_perusahaan')) {
                        return this.setStepFailure('skala_perusahaan', 'Skala jumlah karyawan wajib dipilih.', 'skala_perusahaan');
                    }
                    if (this.valOf('deskripsi_perusahaan').length < 20) {
                        return this.setStepFailure('deskripsi_perusahaan', 'Deskripsi singkat usaha minimal 20 karakter.', 'deskripsi_perusahaan');
                    }
                    if (this.tipeUsaha === 'perusahaan') {
                        const web = this.valOf('website_url');
                        if (web && !this.isValidHttpUrl(web)) {
                            return this.setStepFailure('website_url', 'Format tautan website resmi tidak valid (awali https:// atau http://).', 'website_url');
                        }
                    }
                    const emailKontak = this.valOf('email_kontak_wizard');
                    if (emailKontak && !this.isValidEmail(emailKontak)) {
                        return this.setStepFailure('email_kontak', 'Format email kontak rekrutmen tidak valid.', 'email_kontak_wizard');
                    }
                }

                if (targetStep === 3) {
                    if (!this.provinsi) {
                        return this.setStepFailure('provinsi', 'Provinsi Sulawesi Selatan wajib dipilih.', 'provinsi');
                    }
                    if (!this.kabupatenKota) {
                        return this.setStepFailure('kabupaten_kota', 'Wilayah Ajatappareng (Kabupaten / Kota) wajib dipilih.', 'kabupaten_kota');
                    }
                    if (!this.valOf('alamat_usaha')) {
                        return this.setStepFailure('alamat', 'Alamat lengkap jalan/kecamatan wajib diisi.', 'alamat_usaha');
                    }
                    const gmaps = this.valOf('google_maps_url');
                    if (this.tipeUsaha === 'umkm' && !gmaps) {
                        return this.setStepFailure('google_maps_url', 'Tautan Google Maps wajib diisi untuk verifikasi lokasi UMKM.', 'google_maps_url');
                    }
                    if (gmaps && !this.isValidHttpUrl(gmaps)) {
                        return this.setStepFailure('google_maps_url', 'Format tautan Google Maps tidak valid (awali https:// atau http://).', 'google_maps_url');
                    }
                }

                if (targetStep === 4) {
                    if (this.tipeUsaha === 'perusahaan') {
                        if (!this.valOf('bentuk_badan_usaha')) {
                            return this.setStepFailure('bentuk_badan_usaha', 'Bentuk badan usaha wajib dipilih.', 'bentuk_badan_usaha');
                        }
                        const nib = this.valOf('nib').replace(/[\s\-\.]+/g, '');
                        if (!/^\d{13}$/.test(nib)) {
                            return this.setStepFailure('nib', 'Nomor Induk Berusaha (NIB) wajib tepat 13 digit angka.', 'nib');
                        }
                        const npwp = this.valOf('npwp').replace(/[\s\-\.]+/g, '');
                        if (!/^\d{16}$/.test(npwp)) {
                            return this.setStepFailure('npwp', 'NPWP Perusahaan wajib tepat 16 digit angka.', 'npwp');
                        }
                        const nibDoc = this.validateFileInput('dokumen_nib_sk', ['pdf', 'jpg', 'jpeg', 'png'], 5);
                        if (!nibDoc.ok) {
                            const msg = nibDoc.reason === 'size'
                                ? 'Ukuran dokumen NIB / SK Kemenkumham maksimal 5 MB.'
                                : (nibDoc.reason === 'type' ? 'Dokumen NIB / SK Kemenkumham wajib berformat PDF, JPG, atau PNG.' : 'Sertifikat NIB / SK Kemenkumham wajib diunggah.');
                            return this.setStepFailure('dokumen_nib_sk', msg, 'dokumen_nib_sk');
                        }
                        const hrdDoc = this.validateFileInput('dokumen_id_hrd', ['pdf', 'jpg', 'jpeg', 'png'], 5);
                        if (!hrdDoc.ok) {
                            const msg = hrdDoc.reason === 'size'
                                ? 'Ukuran dokumen ID Card HRD maksimal 5 MB.'
                                : (hrdDoc.reason === 'type' ? 'Dokumen ID Card HRD wajib berformat PDF, JPG, atau PNG.' : 'ID Card HRD / Surat Tugas wajib diunggah.');
                            return this.setStepFailure('dokumen_id_hrd', msg, 'dokumen_id_hrd');
                        }
                    } else {
                        const nibUmkm = this.valOf('nib_umkm').replace(/[\s\-\.]+/g, '');
                        if (nibUmkm && !/^\d{13}$/.test(nibUmkm)) {
                            return this.setStepFailure('nib', 'NIB opsional harus berupa tepat 13 digit angka jika diisi.', 'nib_umkm');
                        }
                        const ktpDoc = this.validateFileInput('dokumen_ktp_owner', ['jpg', 'jpeg', 'png'], 5);
                        if (!ktpDoc.ok) {
                            const msg = ktpDoc.reason === 'size'
                                ? 'Ukuran foto KTP Pemilik Usaha maksimal 5 MB.'
                                : (ktpDoc.reason === 'type' ? 'Foto KTP Pemilik Usaha wajib berformat JPG atau PNG.' : 'Foto KTP Pemilik Usaha wajib diunggah.');
                            return this.setStepFailure('dokumen_ktp_owner', msg, 'dokumen_ktp_owner');
                        }
                        const buktiDoc = this.validateFileInput('dokumen_bukti_usaha', ['pdf', 'jpg', 'jpeg', 'png'], 5);
                        if (!buktiDoc.ok) {
                            const msg = buktiDoc.reason === 'size'
                                ? 'Ukuran bukti keberadaan usaha maksimal 5 MB.'
                                : (buktiDoc.reason === 'type' ? 'Bukti keberadaan usaha wajib berformat PDF, JPG, atau PNG.' : 'Bukti keberadaan usaha wajib diunggah.');
                            return this.setStepFailure('dokumen_bukti_usaha', msg, 'dokumen_bukti_usaha');
                        }
                    }

                    if (!document.getElementById('pakta_integritas')?.checked) {
                        return this.setStepFailure('pakta_integritas', 'Anda wajib menyetujui Pakta Integritas Anti-Penipuan Kerja.', 'pakta_integritas');
                    }
                }

                return true;
            },
            nextStep() {
                if (this.validateStep(this.step) && this.step < 4) {
                    this.step++;
                }
            },
            prevStep() {
                this.stepError = '';
                this.clientErrors = {};
                if (this.step > 1) {
                    this.step--;
                }
            },
            goToStep(target) {
                if (target < this.step) {
                    this.stepError = '';
                    this.clientErrors = {};
                    this.step = target;
                    return;
                }
                if (target === this.step) {
                    return;
                }
                for (let s = this.step; s < target; s++) {
                    if (!this.validateStep(s)) {
                        this.step = s;
                        return;
                    }
                }
                this.step = target;
            },
            onSubmitForm(e) {
                if (this.role === 'perusahaan') {
                    for (let s = 1; s <= 4; s++) {
                        if (!this.validateStep(s)) {
                            this.step = s;
                            e.preventDefault();
                            return false;
                        }
                    }
                }
                this.submitting = true;
                return true;
            }
        }">
        <h1 class="text-2xl font-bold tracking-tight text-[#0B1F4B]">Daftar Akun JobTrust</h1>
        <p class="mt-1 text-sm text-slate-600">Pilih peran akun Anda untuk memulai.</p>

        <div class="mt-4">
            <x-flash-alert />
        </div>

        {{-- Tab Switcher Peran Utama --}}
        <div class="mt-4 grid grid-cols-1 gap-1.5 rounded-xl border border-slate-200 bg-slate-100 p-1 sm:grid-cols-2">
            <button type="button" @click="role = 'pencari_kerja'; stepError = ''; clientErrors = {}"
                    :class="role === 'pencari_kerja' ? 'bg-white text-[#103080] shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="flex items-center justify-center gap-2 rounded-lg py-2.5 text-sm font-bold transition-all duration-150">
                <x-icon name="user" class="size-4" />
                <span>Pencari Kerja</span>
            </button>
            <button type="button" @click="role = 'perusahaan'; stepError = ''; clientErrors = {}"
                    :class="role === 'perusahaan' ? 'bg-white text-[#103080] shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="flex items-center justify-center gap-2 rounded-lg py-2.5 text-sm font-bold transition-all duration-150">
                <x-icon name="building" class="size-4" />
                <span>Penyedia Kerja (Perusahaan / UMKM)</span>
            </button>
        </div>

        <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data"
              @submit="onSubmitForm($event)" :novalidate="role === 'perusahaan'" class="mt-5 space-y-5">
            @csrf
            <input type="hidden" name="role" :value="role">

            {{-- ============================================================= --}}
            {{-- JALUR 1: PENCARI KERJA (TETAP RINGKAS & CEPAT)               --}}
            {{-- ============================================================= --}}
            <div x-show="role === 'pencari_kerja'" class="space-y-4">
                <div>
                    <x-required-field>
                        <x-slot:label>
                            <label for="nama_lengkap" class="block text-sm font-semibold text-slate-700">Nama Lengkap</label>
                        </x-slot:label>
                        <input id="nama_lengkap" name="nama_lengkap" type="text"
                               value="{{ $errors->has('nama_lengkap') ? '' : old('nama_lengkap') }}"
                               :required="role === 'pencari_kerja'" :disabled="role !== 'pencari_kerja'"
                               placeholder="Contoh: Budi Santoso"
                               class="jt-input {{ $errors->has('nama_lengkap') ? $errClass : '' }}">
                    </x-required-field>
                    @error('nama_lengkap')
                        <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="min-w-0">
                        <label for="domisili" class="block text-sm font-semibold text-slate-700">Domisili (6 Wilayah Ajatappareng)</label>
                        <select id="domisili" name="domisili"
                                :disabled="role !== 'pencari_kerja'"
                                class="jt-input mt-1.5 {{ $errors->has('domisili') ? $errClass : '' }}">
                            <option value="">Pilih Wilayah Domisili (Opsional)</option>
                            @foreach ($ajatapparengOptions as $wilayahVal => $wilayahLabel)
                                <option value="{{ $wilayahVal }}" @selected(! $errors->has('domisili') && old('domisili') === $wilayahVal)>{{ $wilayahLabel }}</option>
                            @endforeach
                        </select>
                        @error('domisili')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0">
                        <label for="pendidikan_terakhir" class="block text-sm font-semibold text-slate-700">Pendidikan Terakhir</label>
                        <select id="pendidikan_terakhir" name="pendidikan_terakhir"
                                :disabled="role !== 'pencari_kerja'"
                                class="jt-input mt-1.5 {{ $errors->has('pendidikan_terakhir') ? $errClass : '' }}">
                            <option value="">Pilih jenjang</option>
                            @foreach (\App\Services\AutoScreeningService::EDUCATION_LABELS as $val => $label)
                                <option value="{{ $val }}" @selected(! $errors->has('pendidikan_terakhir') && old('pendidikan_terakhir') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('pendidikan_terakhir')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <x-required-field>
                        <x-slot:label>
                            <label for="email_pelamar" class="block text-sm font-semibold text-slate-700">Email Akun</label>
                        </x-slot:label>
                        <input id="email_pelamar" name="email" type="email"
                               value="{{ ($initialRole === 'pencari_kerja' && ! $errors->has('email')) ? old('email') : '' }}"
                               :required="role === 'pencari_kerja'" :disabled="role !== 'pencari_kerja'"
                               placeholder="budi.santoso@email.com"
                               class="jt-input {{ ($initialRole === 'pencari_kerja' && $errors->has('email')) ? $errClass : '' }}">
                    </x-required-field>
                    @if ($initialRole === 'pencari_kerja')
                        @error('email')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div>
                    <x-required-field>
                        <x-slot:label>
                            <label for="password_pelamar" class="block text-sm font-semibold text-slate-700">Kata Sandi</label>
                        </x-slot:label>
                        <div class="relative">
                            <input id="password_pelamar" name="password" :type="showPassword ? 'text' : 'password'"
                                   minlength="8" :required="role === 'pencari_kerja'" :disabled="role !== 'pencari_kerja'"
                                   placeholder="Minimal 8 karakter"
                                   class="jt-input pr-10 {{ ($initialRole === 'pencari_kerja' && $errors->has('password')) ? $errClass : '' }}">
                            <button type="button" @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition-colors hover:text-slate-700"
                                    aria-label="Tampilkan atau sembunyikan kata sandi">
                                <span x-show="!showPassword"><x-icon name="eye" class="size-5" /></span>
                                <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="size-5" /></span>
                            </button>
                        </div>
                    </x-required-field>
                    @if ($initialRole === 'pencari_kerja')
                        @error('password')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    @endif
                    <p class="mt-1 text-[11px] text-slate-500">Gunakan minimal 8 karakter agar akun aman.</p>
                </div>

                <button type="submit" :disabled="submitting" class="jt-btn-primary w-full">
                    <span x-show="submitting" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                    <span x-text="submitting ? 'Mendaftarkan...' : 'Daftar sebagai Pencari Kerja'">Daftar sebagai Pencari Kerja</span>
                </button>
            </div>

            {{-- ============================================================= --}}
            {{-- JALUR 2: PENYEDIA KERJA (4-STEP WIZARD PERUSAHAAN VS UMKM)    --}}
            {{-- ============================================================= --}}
            <div x-show="role === 'perusahaan'" x-cloak class="space-y-5">
                <input type="hidden" name="form_mode" value="wizard_v2" :disabled="role !== 'perusahaan'">
                <input type="hidden" name="tipe_usaha" :value="tipeUsaha" :disabled="role !== 'perusahaan'">

                {{-- Pilihan Tipe Usaha yang Tegas & Anti-Ambigu --}}
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Pilih Jenis Penyedia Kerja
                    </p>
                    <div class="mt-2 grid grid-cols-1 gap-3 md:grid-cols-2">
                        <button type="button" @click="selectTipe('perusahaan')"
                                :class="tipeUsaha === 'perusahaan' ? 'border-[#1D63ED] bg-[#EFF6FF]/80 ring-2 ring-[#1D63ED]/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition-all duration-150">
                            <span :class="tipeUsaha === 'perusahaan' ? 'border-[#1D63ED] bg-[#1D63ED] text-white' : 'border-slate-300 bg-white text-transparent'"
                                  class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border">
                                <x-icon name="check" class="size-3.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <x-icon name="building" class="size-4 text-[#103080]" />
                                    <span class="text-sm font-bold text-[#0B1F4B]">Perusahaan / Instansi</span>
                                </div>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                                    PT, CV, Yayasan, BUMN, atau instansi berbadan hukum (NIB, NPWP, SK Kemenkumham &amp; ID Card HRD).
                                </p>
                            </div>
                        </button>

                        <button type="button" @click="selectTipe('umkm')"
                                :class="tipeUsaha === 'umkm' ? 'border-[#1D63ED] bg-[#EFF6FF]/80 ring-2 ring-[#1D63ED]/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition-all duration-150">
                            <span :class="tipeUsaha === 'umkm' ? 'border-[#1D63ED] bg-[#1D63ED] text-white' : 'border-slate-300 bg-white text-transparent'"
                                  class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border">
                                <x-icon name="check" class="size-3.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <x-icon name="store" class="size-4 text-amber-700" />
                                    <span class="text-sm font-bold text-[#0B1F4B]">UMKM / Usaha Perorangan</span>
                                </div>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                                    Kedai kopi, toko ritel, restoran, bengkel, atau usaha lokal Sulawesi (NIB opsional, cukup KTP Owner &amp; bukti usaha).
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                {{-- 4-Step Visual Progress Stepper --}}
                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-3">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ([
                            1 => 'Akun & PIC',
                            2 => 'Profil Usaha',
                            3 => 'Wilayah Ajatappareng',
                            4 => 'Legalitas',
                        ] as $idx => $label)
                            <button type="button" @click="goToStep({{ $idx }})"
                                    :class="step === {{ $idx }}
                                        ? 'border-[#1D63ED] bg-white text-[#0B1F4B] shadow-xs'
                                        : (step > {{ $idx }} ? 'border-emerald-200 bg-emerald-50/70 text-emerald-800' : 'border-transparent bg-transparent text-slate-500 hover:text-slate-800')"
                                    class="flex items-center gap-2 rounded-lg border px-2.5 py-2 text-left transition-all">
                                <span :class="step === {{ $idx }}
                                        ? 'bg-[#1D63ED] text-white'
                                        : (step > {{ $idx }} ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600')"
                                      class="flex size-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">
                                    <template x-if="step > {{ $idx }}">
                                        <x-icon name="check" class="size-3" />
                                    </template>
                                    <template x-if="step <= {{ $idx }}">
                                        <span>{{ $idx }}</span>
                                    </template>
                                </span>
                                <span class="truncate text-xs font-bold">{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Peringatan Validasi Client-Side Per Tahap --}}
                <div x-show="stepError" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    <x-icon name="alert-triangle" class="mt-0.5 size-4 shrink-0 text-rose-600" />
                    <span x-text="stepError"></span>
                </div>

                {{-- ================= TAHAP 1: AKUN & PIC / PEMILIK ================= --}}
                <div x-show="step === 1" class="space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-[#0B1F4B]"
                            x-text="tipeUsaha === 'perusahaan' ? 'Tahap 1: Informasi Akun & PIC HRD' : 'Tahap 1: Informasi Akun & Pemilik Usaha'">
                            Tahap 1: Informasi Akun &amp; PIC
                        </h2>
                        <p class="text-xs text-slate-500">Digunakan untuk login dan verifikasi kontak penanggung jawab.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0" :class="tipeUsaha === 'umkm' ? 'md:col-span-2' : ''">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="nama_pic" class="block text-xs font-bold text-slate-700">
                                        <span x-text="tipeUsaha === 'perusahaan' ? 'Nama Lengkap PIC / HRD' : 'Nama Pemilik Usaha (Sesuai KTP)'">Nama PIC</span>
                                    </label>
                                </x-slot:label>
                                <input id="nama_pic" name="nama_pic" type="text"
                                       value="{{ $errors->has('nama_pic') ? '' : old('nama_pic') }}"
                                       @input="clearClientError('nama_pic')"
                                       :disabled="role !== 'perusahaan'"
                                       :placeholder="tipeUsaha === 'perusahaan' ? 'Contoh: Andi Pratama' : 'Contoh: Muh. Rizal (Sesuai KTP)'"
                                       :class="clientErrors.nama_pic ? 'border-rose-400 bg-rose-50/30' : ''"
                                       class="jt-input {{ $errors->has('nama_pic') ? $errClass : '' }}">
                            </x-required-field>
                            @error('nama_pic')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.nama_pic" x-cloak x-text="clientErrors.nama_pic" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0" x-show="tipeUsaha === 'perusahaan'" x-cloak>
                            <x-required-field>
                                <x-slot:label>
                                    <label for="jabatan_pic" class="block text-xs font-bold text-slate-700">Jabatan PIC HRD</label>
                                </x-slot:label>
                                <input id="jabatan_pic" name="jabatan_pic" type="text"
                                       value="{{ $errors->has('jabatan_pic') ? '' : old('jabatan_pic') }}"
                                       @input="clearClientError('jabatan_pic')"
                                       :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                       placeholder="Contoh: HRD Manager / Talent Acquisition"
                                       :class="clientErrors.jabatan_pic ? 'border-rose-400 bg-rose-50/30' : ''"
                                       class="jt-input {{ $errors->has('jabatan_pic') ? $errClass : '' }}">
                            </x-required-field>
                            @error('jabatan_pic')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.jabatan_pic" x-cloak x-text="clientErrors.jabatan_pic" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="email_perusahaan" class="block text-xs font-bold text-slate-700">Email Akun / Bisnis</label>
                                </x-slot:label>
                                <input id="email_perusahaan" name="email" type="email"
                                       value="{{ ($initialRole === 'perusahaan' && ! $errors->has('email')) ? old('email') : '' }}"
                                       @input="clearClientError('email')"
                                       :disabled="role !== 'perusahaan'"
                                       :placeholder="tipeUsaha === 'perusahaan' ? 'hr@perusahaan.id' : 'usaha@email.com'"
                                       :class="clientErrors.email ? 'border-rose-400 bg-rose-50/30' : ''"
                                       class="jt-input {{ ($initialRole === 'perusahaan' && $errors->has('email')) ? $errClass : '' }}">
                            </x-required-field>
                            @if ($initialRole === 'perusahaan')
                                @error('email')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                            <p x-show="clientErrors.email" x-cloak x-text="clientErrors.email" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="no_whatsapp" class="block text-xs font-bold text-slate-700">No. WhatsApp Aktif</label>
                                </x-slot:label>
                                <input id="no_whatsapp" name="no_whatsapp" type="text" inputmode="tel"
                                       value="{{ $errors->has('no_whatsapp') ? '' : old('no_whatsapp') }}"
                                       @input="clearClientError('no_whatsapp')"
                                       :disabled="role !== 'perusahaan'"
                                       placeholder="081234567890"
                                       :class="clientErrors.no_whatsapp ? 'border-rose-400 bg-rose-50/30' : ''"
                                       class="jt-input {{ $errors->has('no_whatsapp') ? $errClass : '' }}">
                            </x-required-field>
                            @error('no_whatsapp')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.no_whatsapp" x-cloak x-text="clientErrors.no_whatsapp" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="password_perusahaan" class="block text-xs font-bold text-slate-700">Kata Sandi</label>
                                </x-slot:label>
                                <div class="relative">
                                    <input id="password_perusahaan" name="password" :type="showPassword ? 'text' : 'password'"
                                           @input="clearClientError('password')"
                                           :disabled="role !== 'perusahaan'"
                                           placeholder="Minimal 8 karakter"
                                           :class="clientErrors.password ? 'border-rose-400 bg-rose-50/30' : ''"
                                           class="jt-input pr-10 {{ ($initialRole === 'perusahaan' && $errors->has('password')) ? $errClass : '' }}">
                                    <button type="button" @click="showPassword = !showPassword"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                                            aria-label="Toggle kata sandi">
                                        <span x-show="!showPassword"><x-icon name="eye" class="size-5" /></span>
                                        <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="size-5" /></span>
                                    </button>
                                </div>
                            </x-required-field>
                            @if ($initialRole === 'perusahaan')
                                @error('password')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                            <p x-show="clientErrors.password" x-cloak x-text="clientErrors.password" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700">Konfirmasi Kata Sandi</label>
                                </x-slot:label>
                                <div class="relative">
                                    <input id="password_confirmation" name="password_confirmation"
                                           :type="showConfirmPassword ? 'text' : 'password'"
                                           @input="clearClientError('password_confirmation')"
                                           :disabled="role !== 'perusahaan'"
                                           placeholder="Ulangi kata sandi"
                                           :class="clientErrors.password_confirmation ? 'border-rose-400 bg-rose-50/30' : ''"
                                           class="jt-input pr-10 {{ $errors->has('password_confirmation') ? $errClass : '' }}">
                                    <button type="button" @click="showConfirmPassword = !showConfirmPassword"
                                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                                            aria-label="Toggle konfirmasi kata sandi">
                                        <span x-show="!showConfirmPassword"><x-icon name="eye" class="size-5" /></span>
                                        <span x-show="showConfirmPassword" x-cloak><x-icon name="eye-off" class="size-5" /></span>
                                    </button>
                                </div>
                            </x-required-field>
                            @error('password_confirmation')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.password_confirmation" x-cloak x-text="clientErrors.password_confirmation" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>
                </div>

                {{-- ================= TAHAP 2: PROFIL & IDENTITAS ================= --}}
                <div x-show="step === 2" x-cloak class="space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-[#0B1F4B]">Tahap 2: Profil &amp; Identitas Usaha</h2>
                        <p class="text-xs text-slate-500">Logo / foto usaha dan profil akan ditampilkan pada halaman lowongan publik.</p>
                    </div>

                    <div>
                        <x-required-field>
                            <x-slot:label>
                                <label for="nama_perusahaan" class="block text-xs font-bold text-slate-700">
                                    <span x-text="tipeUsaha === 'perusahaan' ? 'Nama Resmi Perusahaan / Instansi' : 'Nama Usaha / Brand UMKM'">Nama Usaha</span>
                                </label>
                            </x-slot:label>
                            <input id="nama_perusahaan" name="nama_perusahaan" type="text"
                                   value="{{ $errors->has('nama_perusahaan') ? '' : old('nama_perusahaan') }}"
                                   @input="clearClientError('nama_perusahaan')"
                                   :disabled="role !== 'perusahaan'"
                                   :placeholder="tipeUsaha === 'perusahaan' ? 'Contoh: PT Celebes Teknologi Nusantara' : 'Contoh: Kopi Daeng Makassar'"
                                   :class="clientErrors.nama_perusahaan ? 'border-rose-400 bg-rose-50/30' : ''"
                                   class="jt-input {{ $errors->has('nama_perusahaan') ? $errClass : '' }}">
                        </x-required-field>
                        @error('nama_perusahaan')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.nama_perusahaan" x-cloak x-text="clientErrors.nama_perusahaan" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>

                    {{-- Unggah Logo / Foto Usaha + Preview --}}
                    <div>
                        <x-required-field hint="JPG/PNG maks. 2 MB" show-when="!logoName">
                            <x-slot:label>
                                <label for="logo_input" class="block text-xs font-bold text-slate-700">
                                    <span x-text="tipeUsaha === 'perusahaan' ? 'Logo Perusahaan (Publik)' : 'Logo atau Foto Tampak Depan Usaha (Publik)'">Logo Usaha</span>
                                </label>
                            </x-slot:label>
                            <div class="flex flex-wrap items-center gap-4 rounded-xl border border-dashed bg-[#F8FAFC] p-3.5 {{ $errors->has('logo') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300' }}"
                                 :class="clientErrors.logo ? 'border-rose-400 bg-rose-50/30' : ''">
                                <div class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <template x-if="logoPreview">
                                        <img :src="logoPreview" alt="Preview Logo" class="size-full object-cover">
                                    </template>
                                    <template x-if="!logoPreview">
                                        <x-icon name="building" class="size-6 text-slate-400" />
                                    </template>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <input id="logo_input" name="logo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                           :disabled="role !== 'perusahaan'"
                                           @change="handleLogoChange($event)"
                                           class="sr-only">
                                    <label for="logo_input" class="jt-btn-secondary inline-flex cursor-pointer px-3 py-1.5 text-xs text-[#1D63ED]">
                                        <x-icon name="upload" class="size-4" />
                                        <span x-text="logoName ? 'Ganti Logo / Foto' : 'Pilih Logo / Foto'">Pilih Logo / Foto</span>
                                    </label>
                                    <p class="mt-1 truncate text-[11px] text-slate-500" x-text="logoName ? 'Terpilih: ' + logoName : 'Format JPG atau PNG, ukuran maksimal 2 MB.'"></p>
                                </div>
                            </div>
                        </x-required-field>
                        @error('logo')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.logo" x-cloak x-text="clientErrors.logo" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0" :class="tipeUsaha === 'umkm' ? 'md:col-span-2' : ''">
                            <x-required-field>
                                <x-slot:label>
                                    <label for="bidang_industri" class="block text-xs font-bold text-slate-700">
                                        <span x-text="tipeUsaha === 'perusahaan' ? 'Bidang Industri' : 'Kategori Usaha UMKM'">Bidang Industri</span>
                                    </label>
                                </x-slot:label>
                                <input id="bidang_industri" name="bidang_industri" type="text"
                                       value="{{ $errors->has('bidang_industri') ? '' : old('bidang_industri') }}"
                                       @input="clearClientError('bidang_industri')"
                                       :disabled="role !== 'perusahaan'"
                                       :placeholder="tipeUsaha === 'perusahaan' ? 'Contoh: Teknologi Informasi / Pertambangan / Perbankan' : 'Contoh: Kuliner & F&B / Toko Ritel / Bengkel'"
                                       :class="clientErrors.bidang_industri ? 'border-rose-400 bg-rose-50/30' : ''"
                                       class="jt-input {{ $errors->has('bidang_industri') ? $errClass : '' }}">
                            </x-required-field>
                            @error('bidang_industri')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.bidang_industri" x-cloak x-text="clientErrors.bidang_industri" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0" x-show="tipeUsaha === 'perusahaan'" x-cloak>
                            <x-required-field>
                                <x-slot:label>
                                    <label for="skala_perusahaan" class="block text-xs font-bold text-slate-700">Skala Karyawan</label>
                                </x-slot:label>
                                <select id="skala_perusahaan" name="skala_perusahaan"
                                        @change="clearClientError('skala_perusahaan')"
                                        :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                        :class="clientErrors.skala_perusahaan ? 'border-rose-400 bg-rose-50/30' : ''"
                                        class="jt-input {{ $errors->has('skala_perusahaan') ? $errClass : '' }}">
                                    <option value="">Pilih skala perusahaan</option>
                                    @foreach (['1-10 Karyawan', '11-50 Karyawan', '51-200 Karyawan', '201-500 Karyawan', '> 500 Karyawan'] as $skala)
                                        <option value="{{ $skala }}" @selected(! $errors->has('skala_perusahaan') && old('skala_perusahaan') === $skala)>{{ $skala }}</option>
                                    @endforeach
                                </select>
                            </x-required-field>
                            @error('skala_perusahaan')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.skala_perusahaan" x-cloak x-text="clientErrors.skala_perusahaan" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div>
                        <x-required-field hint="Min. 20 karakter">
                            <x-slot:label>
                                <label for="deskripsi_perusahaan" class="block text-xs font-bold text-slate-700">Deskripsi Singkat Usaha</label>
                            </x-slot:label>
                            <textarea id="deskripsi_perusahaan" name="deskripsi_perusahaan" rows="3"
                                      @input="clearClientError('deskripsi_perusahaan')"
                                      :disabled="role !== 'perusahaan'"
                                      placeholder="Jelaskan profil usaha, layanan/produk utama, dan lingkungan kerja Anda..."
                                      :class="clientErrors.deskripsi_perusahaan ? 'border-rose-400 bg-rose-50/30' : ''"
                                      class="jt-input {{ $errors->has('deskripsi_perusahaan') ? $errClass : '' }}">{{ $errors->has('deskripsi_perusahaan') ? '' : old('deskripsi_perusahaan') }}</textarea>
                        </x-required-field>
                        @error('deskripsi_perusahaan')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.deskripsi_perusahaan" x-cloak x-text="clientErrors.deskripsi_perusahaan" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0" x-show="tipeUsaha === 'perusahaan'" x-cloak>
                            <label for="website_url" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                <span>Website Resmi</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                            </label>
                            <input id="website_url" name="website_url" type="url"
                                   value="{{ $errors->has('website_url') ? '' : old('website_url') }}"
                                   @input="clearClientError('website_url')"
                                   :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                   placeholder="https://perusahaan.co.id"
                                   :class="clientErrors.website_url ? 'border-rose-400 bg-rose-50/30' : ''"
                                   class="jt-input mt-1.5 {{ $errors->has('website_url') ? $errClass : '' }}">
                            @error('website_url')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.website_url" x-cloak x-text="clientErrors.website_url" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0" x-show="tipeUsaha === 'umkm'" x-cloak>
                            <label for="media_sosial" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                <span>Instagram / TikTok / Katalog</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                            </label>
                            <input id="media_sosial" name="media_sosial" type="text"
                                   value="{{ $errors->has('media_sosial') ? '' : old('media_sosial') }}"
                                   :disabled="role !== 'perusahaan' || tipeUsaha !== 'umkm'"
                                   placeholder="@kopidaeng.mks atau https://instagram.com/..."
                                   class="jt-input mt-1.5 {{ $errors->has('media_sosial') ? $errClass : '' }}">
                            @error('media_sosial')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="email_kontak_wizard" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                <span>Email Kontak Rekrutmen</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                            </label>
                            <input id="email_kontak_wizard" name="email_kontak" type="email"
                                   value="{{ $errors->has('email_kontak') ? '' : old('email_kontak') }}"
                                   @input="clearClientError('email_kontak')"
                                   :disabled="role !== 'perusahaan'"
                                   placeholder="Kosongkan jika sama dengan email akun"
                                   :class="clientErrors.email_kontak ? 'border-rose-400 bg-rose-50/30' : ''"
                                   class="jt-input mt-1.5 {{ $errors->has('email_kontak') ? $errClass : '' }}">
                            @error('email_kontak')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.email_kontak" x-cloak x-text="clientErrors.email_kontak" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>
                </div>

                {{-- ================= TAHAP 3: LOKASI WILAYAH AJATAPPARENG ================= --}}
                <div x-show="step === 3" x-cloak class="space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-[#0B1F4B]">Tahap 3: Lokasi Operasional (6 Wilayah Ajatappareng)</h2>
                        <p class="text-xs text-slate-500">Pilih wilayah Ajatappareng (Kota Parepare, Pinrang, Sidrap, Barru, Soppeng, atau Enrekang) tempat usaha Anda beroperasi.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="min-w-0">
                            <x-required-field show-when="!provinsi">
                                <x-slot:label>
                                    <label for="provinsi" class="block text-xs font-bold text-slate-700">Provinsi (Sulawesi Selatan)</label>
                                </x-slot:label>
                                <select id="provinsi" name="provinsi" x-model="provinsi" @change="onProvinsiChange(); clearClientError('provinsi')"
                                        :disabled="role !== 'perusahaan'"
                                        :class="clientErrors.provinsi ? 'border-rose-400 bg-rose-50/30' : ''"
                                        class="jt-input {{ $errors->has('provinsi') ? $errClass : '' }}">
                                    <option value="">Pilih Provinsi</option>
                                    <option value="Sulawesi Selatan" @selected($oldProvinsi === 'Sulawesi Selatan')>Sulawesi Selatan</option>
                                </select>
                            </x-required-field>
                            @error('provinsi')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.provinsi" x-cloak x-text="clientErrors.provinsi" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="min-w-0">
                            <x-required-field show-when="!kabupatenKota">
                                <x-slot:label>
                                    <label for="kabupaten_kota" class="block text-xs font-bold text-slate-700">Kabupaten / Kota (Ajatappareng)</label>
                                </x-slot:label>
                                <select id="kabupaten_kota" name="kabupaten_kota" x-model="kabupatenKota"
                                        @change="clearClientError('kabupaten_kota')"
                                        :disabled="role !== 'perusahaan' || !provinsi"
                                        :class="clientErrors.kabupaten_kota ? 'border-rose-400 bg-rose-50/30' : ''"
                                        class="jt-input disabled:bg-slate-100 disabled:text-slate-400 {{ $errors->has('kabupaten_kota') ? $errClass : '' }}">
                                    <option value="">Wilayah Ajatappareng</option>
                                    <template x-for="kota in kotaOptions" :key="kota.value">
                                        <option :value="kota.value" x-text="kota.label" :selected="kota.value === kabupatenKota"></option>
                                    </template>
                                </select>
                            </x-required-field>
                            @error('kabupaten_kota')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.kabupaten_kota" x-cloak x-text="clientErrors.kabupaten_kota" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div>
                        <x-required-field>
                            <x-slot:label>
                                <label for="alamat_usaha" class="block text-xs font-bold text-slate-700">Alamat Lengkap (Jalan, Nomor, Kecamatan)</label>
                            </x-slot:label>
                            <textarea id="alamat_usaha" name="alamat" rows="2"
                                      @input="clearClientError('alamat')"
                                      :disabled="role !== 'perusahaan'"
                                      placeholder="Contoh: Jl. Bau Massepe No. 18, Kec. Bacukiki Barat"
                                      :class="clientErrors.alamat ? 'border-rose-400 bg-rose-50/30' : ''"
                                      class="jt-input {{ $errors->has('alamat') ? $errClass : '' }}">{{ $errors->has('alamat') ? '' : old('alamat') }}</textarea>
                        </x-required-field>
                        @error('alamat')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.alamat" x-cloak x-text="clientErrors.alamat" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>

                    <div>
                        <x-required-field optional-when="tipeUsaha === 'perusahaan'">
                            <x-slot:label>
                                <label for="google_maps_url" class="block text-xs font-bold text-slate-700">Tautan Google Maps Lokasi Usaha</label>
                            </x-slot:label>
                            <input id="google_maps_url" name="google_maps_url" type="url"
                                   value="{{ $errors->has('google_maps_url') ? '' : old('google_maps_url') }}"
                                   @input="clearClientError('google_maps_url')"
                                   :disabled="role !== 'perusahaan'"
                                   placeholder="https://maps.google.com/?q=-4.0096,119.6236"
                                   :class="clientErrors.google_maps_url ? 'border-rose-400 bg-rose-50/30' : ''"
                                   class="jt-input {{ $errors->has('google_maps_url') ? $errClass : '' }}">
                        </x-required-field>
                        @error('google_maps_url')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.google_maps_url" x-cloak x-text="clientErrors.google_maps_url" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        <p class="mt-1 text-[11px] text-slate-500">Salin tautan "Bagikan Lokasi" dari Google Maps agar lokasi usaha dapat diverifikasi Admin.</p>
                    </div>
                </div>

                {{-- ================= TAHAP 4: LEGALITAS & PAKTA INTEGRITAS ================= --}}
                <div x-show="step === 4" x-cloak class="space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-[#0B1F4B]">Tahap 4: Legalitas &amp; Pakta Integritas</h2>
                        <p class="text-xs text-slate-500">Langkah terakhir sebelum akun Anda diverifikasi oleh Admin JobTrust.</p>
                    </div>

                    {{-- Notice Privasi Berkas (NFR-02) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-blue-200 bg-[#EFF6FF] p-3.5 text-xs text-[#0B1F4B]">
                        <x-icon name="lock" class="mt-0.5 size-4 shrink-0 text-[#1D63ED]" />
                        <div>
                            <p class="font-bold">Kerahasiaan Dokumen Terjamin (Privat)</p>
                            <p class="mt-0.5 leading-relaxed text-slate-700">
                                Berkas KTP Pemilik, NIB/SK Kemenkumham, ID Card HRD, dan bukti usaha disimpan di direktori privat yang terproteksi dan <strong>hanya dapat dilihat oleh Admin JobTrust</strong> untuk keperluan verifikasi.
                            </p>
                        </div>
                    </div>

                    {{-- Form Legalitas Perusahaan / Instansi --}}
                    <div x-show="tipeUsaha === 'perusahaan'" class="space-y-4">
                        <div>
                            <x-required-field>
                                <x-slot:label>
                                    <label for="bentuk_badan_usaha" class="block text-xs font-bold text-slate-700">Bentuk Badan Usaha / Instansi</label>
                                </x-slot:label>
                                <select id="bentuk_badan_usaha" name="bentuk_badan_usaha"
                                        @change="clearClientError('bentuk_badan_usaha')"
                                        :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                        :class="clientErrors.bentuk_badan_usaha ? 'border-rose-400 bg-rose-50/30' : ''"
                                        class="jt-input {{ $errors->has('bentuk_badan_usaha') ? $errClass : '' }}">
                                    <option value="">Pilih bentuk badan usaha</option>
                                    @foreach (['PT', 'CV', 'Yayasan', 'BUMN/Instansi Pemerintah'] as $badan)
                                        <option value="{{ $badan }}" @selected(! $errors->has('bentuk_badan_usaha') && old('bentuk_badan_usaha') === $badan)>{{ $badan }}</option>
                                    @endforeach
                                </select>
                            </x-required-field>
                            @error('bentuk_badan_usaha')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.bentuk_badan_usaha" x-cloak x-text="clientErrors.bentuk_badan_usaha" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div class="min-w-0">
                                <x-required-field hint="13 digit angka">
                                    <x-slot:label>
                                        <label for="nib" class="block text-xs font-bold text-slate-700">Nomor Induk Berusaha (NIB)</label>
                                    </x-slot:label>
                                    <input id="nib" name="nib" type="text" maxlength="13" inputmode="numeric"
                                           value="{{ $errors->has('nib') ? '' : old('nib') }}"
                                           @input="clearClientError('nib')"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                           placeholder="1234567890123"
                                           :class="clientErrors.nib ? 'border-rose-400 bg-rose-50/30' : ''"
                                           class="jt-input {{ $errors->has('nib') ? $errClass : '' }}">
                                </x-required-field>
                                @error('nib')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.nib" x-cloak x-text="clientErrors.nib" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>

                            <div class="min-w-0">
                                <x-required-field hint="16 digit angka">
                                    <x-slot:label>
                                        <label for="npwp" class="block text-xs font-bold text-slate-700">NPWP Perusahaan</label>
                                    </x-slot:label>
                                    <input id="npwp" name="npwp" type="text" maxlength="16" inputmode="numeric"
                                           value="{{ $errors->has('npwp') ? '' : old('npwp') }}"
                                           @input="clearClientError('npwp')"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                           placeholder="1234567890123456"
                                           :class="clientErrors.npwp ? 'border-rose-400 bg-rose-50/30' : ''"
                                           class="jt-input {{ $errors->has('npwp') ? $errClass : '' }}">
                                </x-required-field>
                                @error('npwp')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.npwp" x-cloak x-text="clientErrors.npwp" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div class="min-w-0 rounded-xl border bg-[#F8FAFC] p-3 {{ $errors->has('dokumen_nib_sk') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}"
                                 :class="clientErrors.dokumen_nib_sk ? 'border-rose-400 bg-rose-50/30' : ''">
                                <x-required-field show-when="!docNames.dokumen_nib_sk">
                                    <x-slot:label>
                                        <label for="dokumen_nib_sk" class="block text-xs font-bold text-slate-700">Sertifikat NIB / SK Kemenkumham</label>
                                    </x-slot:label>
                                    <p class="text-[11px] text-slate-500">PDF/JPG/PNG &bull; Maks 5 MB (Privat)</p>
                                    <input id="dokumen_nib_sk" name="dokumen_nib_sk" type="file"
                                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                           @change="handleDocChange('dokumen_nib_sk', $event, ['pdf', 'jpg', 'jpeg', 'png'])"
                                           class="mt-2 block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border file:border-blue-200 file:bg-white file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#1D63ED] hover:file:bg-[#EFF6FF]">
                                </x-required-field>
                                @error('dokumen_nib_sk')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.dokumen_nib_sk" x-cloak x-text="clientErrors.dokumen_nib_sk" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>

                            <div class="min-w-0 rounded-xl border bg-[#F8FAFC] p-3 {{ $errors->has('dokumen_id_hrd') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}"
                                 :class="clientErrors.dokumen_id_hrd ? 'border-rose-400 bg-rose-50/30' : ''">
                                <x-required-field show-when="!docNames.dokumen_id_hrd">
                                    <x-slot:label>
                                        <label for="dokumen_id_hrd" class="block text-xs font-bold text-slate-700">ID Card HRD / Surat Tugas</label>
                                    </x-slot:label>
                                    <p class="text-[11px] text-slate-500">PDF/JPG/PNG &bull; Maks 5 MB (Privat)</p>
                                    <input id="dokumen_id_hrd" name="dokumen_id_hrd" type="file"
                                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'perusahaan'"
                                           @change="handleDocChange('dokumen_id_hrd', $event, ['pdf', 'jpg', 'jpeg', 'png'])"
                                           class="mt-2 block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border file:border-blue-200 file:bg-white file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#1D63ED] hover:file:bg-[#EFF6FF]">
                                </x-required-field>
                                @error('dokumen_id_hrd')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.dokumen_id_hrd" x-cloak x-text="clientErrors.dokumen_id_hrd" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Form Legalitas UMKM / Usaha Perorangan --}}
                    <div x-show="tipeUsaha === 'umkm'" x-cloak class="space-y-4">
                        <div>
                            <label for="nib_umkm" class="flex items-center justify-between text-xs font-bold text-slate-700">
                                <span>Nomor Induk Berusaha (NIB)</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                            </label>
                            <input id="nib_umkm" name="nib" type="text" maxlength="13" inputmode="numeric"
                                   value="{{ $errors->has('nib') ? '' : old('nib') }}"
                                   @input="clearClientError('nib')"
                                   :disabled="role !== 'perusahaan' || tipeUsaha !== 'umkm'"
                                   placeholder="Isi 13 digit jika sudah memiliki NIB OSS"
                                   :class="clientErrors.nib ? 'border-rose-400 bg-rose-50/30' : ''"
                                   class="jt-input mt-1.5 {{ $errors->has('nib') ? $errClass : '' }}">
                            @error('nib')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p x-show="clientErrors.nib" x-cloak x-text="clientErrors.nib" class="mt-1 text-xs font-semibold text-rose-600"></p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div class="min-w-0 rounded-xl border bg-[#F8FAFC] p-3 {{ $errors->has('dokumen_ktp_owner') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}"
                                 :class="clientErrors.dokumen_ktp_owner ? 'border-rose-400 bg-rose-50/30' : ''">
                                <x-required-field show-when="!docNames.dokumen_ktp_owner">
                                    <x-slot:label>
                                        <label for="dokumen_ktp_owner" class="block text-xs font-bold text-slate-700">Foto KTP Pemilik Usaha</label>
                                    </x-slot:label>
                                    <p class="text-[11px] text-slate-500">JPG/PNG &bull; Maks 5 MB (Hanya Admin)</p>
                                    <input id="dokumen_ktp_owner" name="dokumen_ktp_owner" type="file"
                                           accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'umkm'"
                                           @change="handleDocChange('dokumen_ktp_owner', $event, ['jpg', 'jpeg', 'png'])"
                                           class="mt-2 block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border file:border-blue-200 file:bg-white file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#1D63ED] hover:file:bg-[#EFF6FF]">
                                </x-required-field>
                                @error('dokumen_ktp_owner')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.dokumen_ktp_owner" x-cloak x-text="clientErrors.dokumen_ktp_owner" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>

                            <div class="min-w-0 rounded-xl border bg-[#F8FAFC] p-3 {{ $errors->has('dokumen_bukti_usaha') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}"
                                 :class="clientErrors.dokumen_bukti_usaha ? 'border-rose-400 bg-rose-50/30' : ''">
                                <x-required-field show-when="!docNames.dokumen_bukti_usaha">
                                    <x-slot:label>
                                        <label for="dokumen_bukti_usaha" class="block text-xs font-bold text-slate-700">Bukti Keberadaan Usaha</label>
                                    </x-slot:label>
                                    <p class="text-[11px] text-slate-500">Foto Lokasi/Produk/SKU (PDF/JPG/PNG)</p>
                                    <input id="dokumen_bukti_usaha" name="dokumen_bukti_usaha" type="file"
                                           accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                           :disabled="role !== 'perusahaan' || tipeUsaha !== 'umkm'"
                                           @change="handleDocChange('dokumen_bukti_usaha', $event, ['pdf', 'jpg', 'jpeg', 'png'])"
                                           class="mt-2 block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border file:border-blue-200 file:bg-white file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#1D63ED] hover:file:bg-[#EFF6FF]">
                                </x-required-field>
                                @error('dokumen_bukti_usaha')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                                <p x-show="clientErrors.dokumen_bukti_usaha" x-cloak x-text="clientErrors.dokumen_bukti_usaha" class="mt-1 text-xs font-semibold text-rose-600"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Pakta Integritas Anti-Penipuan Kerja --}}
                    <div>
                        <label for="pakta_integritas"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border bg-white p-3.5 transition-colors hover:border-blue-200 {{ $errors->has('pakta_integritas') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}"
                               :class="clientErrors.pakta_integritas ? 'border-rose-400 bg-rose-50/30' : ''">
                            <input id="pakta_integritas" name="pakta_integritas" type="checkbox" value="1"
                                   @checked(! $errors->has('pakta_integritas') && old('pakta_integritas'))
                                   @change="clearClientError('pakta_integritas')"
                                   :disabled="role !== 'perusahaan'"
                                   class="mt-0.5 size-4 rounded border-slate-300 text-[#1D63ED] focus:ring-[#1D63ED]">
                            <span class="text-xs leading-relaxed text-slate-700">
                                <strong class="text-[#0B1F4B]">Pakta Integritas Anti-Penipuan Kerja:</strong>
                                Saya menyatakan seluruh data &amp; dokumen yang diunggah adalah asli dan benar, serta tidak memungut biaya apa pun kepada pelamar dalam proses rekrutmen di JobTrust.
                            </span>
                        </label>
                        @error('pakta_integritas')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                        <p x-show="clientErrors.pakta_integritas" x-cloak x-text="clientErrors.pakta_integritas" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>
                </div>

                {{-- Navigasi Antar Tahap Wizard --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <button type="button" x-show="step > 1" x-cloak @click="prevStep()"
                            class="jt-btn-secondary px-4 py-2.5 text-xs">
                        <x-icon name="arrow-left" class="size-4" />
                        <span>Kembali</span>
                    </button>
                    <span x-show="step === 1" class="text-xs font-semibold text-slate-500" x-text="'Tahap ' + step + ' dari 4'">Tahap 1 dari 4</span>

                    <div class="ml-auto flex items-center gap-2">
                        <button type="button" x-show="step < 4" @click="nextStep()"
                                class="jt-btn-primary px-5 py-2.5 text-xs">
                            <span>Lanjut</span>
                            <x-icon name="arrow-right" class="size-4" />
                        </button>

                        <button type="submit" x-show="step === 4" x-cloak :disabled="submitting"
                                class="jt-btn-primary px-5 py-2.5 text-xs">
                            <span x-show="submitting" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                            <span x-text="submitting ? 'Mengirim Pendaftaran...' : (tipeUsaha === 'perusahaan' ? 'Daftar Perusahaan' : 'Daftar UMKM')">Daftar Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-[#1D63ED] hover:underline">Masuk di sini</a>
        </p>
    </div>
@endsection
