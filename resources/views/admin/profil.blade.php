@extends('layouts.admin')

@section('title', 'Profil Admin - JobTrust')
@section('page_title', 'Profil Admin')

@php
    $nameParts = preg_split('/\s+/', trim((string) $admin->name)) ?: ['AD'];
    $initials = strtoupper(
        substr($nameParts[0] ?? 'A', 0, 1).(isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : substr($nameParts[0] ?? 'D', 1, 1))
    );
    $avatarUrl = $admin->fotoProfilUrl();
@endphp

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <section class="jt-card p-6">
            <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 pb-5">
                @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="Foto Profil {{ $admin->name }}"
                         class="size-16 shrink-0 rounded-full border border-slate-200 object-cover">
                @else
                    <div class="flex size-16 shrink-0 items-center justify-center rounded-full bg-[#103080] text-lg font-bold text-white">
                        {{ $initials }}
                    </div>
                @endif
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold text-[#0B1F4B]">{{ $admin->name }}</h2>
                    <p class="truncate text-sm text-slate-500">{{ $admin->email }}</p>
                    <span class="mt-1.5 inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-[#EFF6FF] px-2.5 py-0.5 text-[11px] font-bold text-[#103080]">
                        <x-icon name="shield-check" class="size-3.5" />
                        <span>Administrator Platform</span>
                    </span>
                </div>
            </div>

            <form method="POST"
                  action="{{ route('admin.profil.update') }}"
                  enctype="multipart/form-data"
                  x-data="{
                      saving: false,
                      showPassword: false,
                      showConfirm: false,
                      photoName: '',
                      photoPreview: @js($avatarUrl),
                      removePhoto: false,
                      handlePhotoChange(event) {
                          const file = event.target.files?.[0];
                          if (!file) return;
                          this.photoName = file.name;
                          this.removePhoto = false;
                          const reader = new FileReader();
                          reader.onload = (e) => { this.photoPreview = e.target?.result || null; };
                          reader.readAsDataURL(file);
                      }
                  }"
                  @submit="saving = true"
                  class="mt-6 space-y-5">
                @csrf
                @method('PUT')

                {{-- Foto Profil --}}
                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4">
                    <label class="block text-xs font-bold text-slate-700">Foto Profil</label>
                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <template x-if="photoPreview && !removePhoto">
                            <img :src="photoPreview" alt="Preview Foto Profil"
                                 class="size-16 shrink-0 rounded-full border border-slate-200 bg-white object-cover">
                        </template>
                        <template x-if="!photoPreview || removePhoto">
                            <div class="flex size-16 shrink-0 items-center justify-center rounded-full bg-[#103080] text-lg font-bold text-white">
                                {{ $initials }}
                            </div>
                        </template>

                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <input id="foto_profil" name="foto_profil" type="file"
                                       accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                       @change="handlePhotoChange($event)"
                                       class="sr-only">
                                <label for="foto_profil" class="jt-btn-secondary cursor-pointer px-3.5 py-2 text-xs text-[#1D63ED]">
                                    <x-icon name="upload" class="size-4" />
                                    <span x-text="photoPreview && !removePhoto ? 'Ganti Foto Profil' : 'Pilih Foto Profil'">Pilih Foto Profil</span>
                                </label>

                                @if ($avatarUrl)
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                        <input type="checkbox" name="hapus_foto" value="1" x-model="removePhoto"
                                               class="size-3.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                                        <span>Hapus Foto</span>
                                    </label>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500">Format JPG atau PNG, ukuran maksimal 2 MB.</p>
                            <p x-show="photoName" x-cloak class="truncate text-xs font-semibold text-[#103080]" x-text="'File dipilih: ' + photoName"></p>
                        </div>
                    </div>
                </div>

                {{-- Username & Email --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label for="name" class="block text-xs font-bold text-slate-700">Username / Nama Admin</label>
                        <input id="name" name="name" type="text" required
                               value="{{ old('name', $admin->name) }}"
                               placeholder="Admin JobTrust"
                               class="jt-input mt-1.5">
                    </div>

                    <div class="min-w-0">
                        <label for="email" class="block text-xs font-bold text-slate-700">Email</label>
                        <input id="email" name="email" type="email" required
                               value="{{ old('email', $admin->email) }}"
                               placeholder="admin@jobtrust.id"
                               class="jt-input mt-1.5">
                    </div>
                </div>

                {{-- Ubah Password (Opsional) --}}
                <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-4 space-y-4">
                    <div>
                        <h3 class="text-xs font-bold text-[#0B1F4B]">Ubah Kata Sandi (Opsional)</h3>
                        <p class="mt-0.5 text-[11px] text-slate-500">Kosongkan kolom kata sandi jika tidak ingin mengganti kata sandi saat ini.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="password" class="block text-xs font-bold text-slate-700">Kata Sandi Baru</label>
                            <div class="relative mt-1.5">
                                <input id="password" name="password" :type="showPassword ? 'text' : 'password'"
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       class="jt-input bg-white pr-10">
                                <button type="button" @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                                        aria-label="Tampilkan atau sembunyikan kata sandi baru">
                                    <span x-show="!showPassword"><x-icon name="eye" class="size-4" /></span>
                                    <span x-show="showPassword" x-cloak><x-icon name="eye-off" class="size-4" /></span>
                                </button>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative mt-1.5">
                                <input id="password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'"
                                       autocomplete="new-password"
                                       placeholder="Ulangi kata sandi baru"
                                       class="jt-input bg-white pr-10">
                                <button type="button" @click="showConfirm = !showConfirm"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                                    <span x-show="!showConfirm"><x-icon name="eye" class="size-4" /></span>
                                    <span x-show="showConfirm" x-cloak><x-icon name="eye-off" class="size-4" /></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" :disabled="saving" class="jt-btn-primary px-5">
                        <span x-show="saving" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Profil Admin'">Simpan Profil Admin</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
