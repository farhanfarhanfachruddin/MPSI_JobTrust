@extends('layouts.admin')

@section('title', 'Kelola Akun - JobTrust')
@section('page_title', 'Kelola Akun')

@php
    $docLabels = [
        'SK_KEMENKUMHAM' => 'NIB / SK Kemenkumham',
        'ID_CARD_HRD' => 'ID Card HRD / Surat Tugas',
        'KTP_OWNER' => 'KTP Pemilik',
        'BUKTI_USAHA' => 'Bukti Usaha',
        'NIB' => 'NIB',
        'SIUP' => 'SIUP',
        'NPWP' => 'NPWP',
        'Lainnya' => 'Lainnya',
    ];
    $oldEditUserId = old('edit_user_id');
@endphp

@section('content')
    <div x-data="{
            editModalOpen: @js((bool) $oldEditUserId && $errors->any()),
            editUserId: @js($oldEditUserId ? (int) $oldEditUserId : null),
            editAction: @js($oldEditUserId ? route('admin.akun.update', (int) $oldEditUserId) : ''),
            editName: @js((string) old('name', '')),
            editEmail: @js((string) old('email', '')),
            editPhotoPreview: null,
            editHasPhoto: false,
            editRemovePhoto: @js((bool) old('hapus_foto', false)),
            editPhotoName: '',
            showPass: false,
            showPassConfirm: false,
            savingEdit: false,
            openEditModal(user) {
                this.editUserId = user.id;
                this.editAction = user.action;
                this.editName = user.name;
                this.editEmail = user.email;
                this.editPhotoPreview = user.avatarUrl || null;
                this.editHasPhoto = Boolean(user.avatarUrl);
                this.editRemovePhoto = false;
                this.editPhotoName = '';
                this.showPass = false;
                this.showPassConfirm = false;
                this.editModalOpen = true;
            },
            closeEditModal() {
                this.editModalOpen = false;
            },
            handleEditPhoto(event) {
                const file = event.target.files?.[0];
                if (!file) return;
                this.editPhotoName = file.name;
                this.editRemovePhoto = false;
                const reader = new FileReader();
                reader.onload = (e) => { this.editPhotoPreview = e.target?.result || null; };
                reader.readAsDataURL(file);
            }
        }"
         @keydown.escape.window="closeEditModal()">
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.akun.index') }}"
              class="jt-card flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-3">
                <div class="relative w-full min-w-0 sm:max-w-xs">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                        <x-icon name="search" class="size-5" />
                    </span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari nama atau email..."
                           class="jt-input bg-[#F8FAFC] py-2 pl-10 focus:bg-white">
                </div>

                <div class="inline-flex flex-wrap rounded-xl border border-slate-200 bg-[#F8FAFC] p-1 text-xs font-bold">
                    @foreach (['' => 'Semua', 'pencari_kerja' => 'Pencari Kerja', 'perusahaan' => 'Perusahaan / UMKM'] as $roleVal => $roleLabel)
                        <a href="{{ route('admin.akun.index', array_filter(['role' => $roleVal, 'status' => request('status'), 'q' => request('q')], fn ($v) => $v !== null && $v !== '')) }}"
                           class="rounded-lg px-3 py-1.5 transition-all duration-150 {{ request('role', '') === $roleVal ? 'bg-[#1D63ED] text-white shadow-xs' : 'text-slate-600 hover:text-[#0B1F4B]' }}">
                            {{ $roleLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="role" value="{{ request('role') }}">
                <label for="filter_status" class="text-xs font-semibold text-slate-500">Status:</label>
                <select id="filter_status" name="status" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition-colors focus:border-[#1D63ED] focus:ring-4 focus:ring-blue-600/10 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="jt-btn-primary py-2 text-xs">
                    <x-icon name="search" class="size-4" />
                    <span>Cari</span>
                </button>
            </div>
        </form>

        {{-- Tabel Akun --}}
        <section class="jt-card mt-5 overflow-hidden">
            <div class="overflow-x-auto lg:overflow-x-visible">
                <table class="w-full divide-y divide-slate-100 text-left text-sm lg:table-fixed">
                    <thead class="bg-[#F8FAFC] text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5 lg:w-[24%]">Nama &amp; Identitas</th>
                            <th class="px-3 py-3.5 lg:w-[18%]">Kontak &amp; Wilayah</th>
                            <th class="px-3 py-3.5 lg:w-[16%]">Peran &amp; Tipe</th>
                            <th class="px-3 py-3.5 lg:w-[26%]">Status &amp; Legalitas (Privat)</th>
                            <th class="px-4 py-3.5 text-right lg:w-[16%]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $account)
                            @php
                                $words = preg_split('/\s+/', trim($account->name)) ?: ['U'];
                                $init = strtoupper(substr($words[0] ?? 'U', 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0] ?? 'S', 1, 1)));
                                $roleLabel = match ($account->role) {
                                    'admin' => 'Admin',
                                    'perusahaan' => 'Penyedia Kerja',
                                    default => 'Pencari Kerja',
                                };
                                $roleBadge = match ($account->role) {
                                    'admin' => 'border-indigo-200 bg-[#EFF6FF] text-[#103080]',
                                    'perusahaan' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                    default => 'border-blue-200 bg-blue-50 text-[#1D63ED]',
                                };
                                $isSelf = $account->id === auth()->id();
                                $company = $account->perusahaan;
                                $avatarUrl = $account->fotoProfilUrl();
                                $displayThumbUrl = $avatarUrl ?? $company?->logoUrl();
                            @endphp
                            <tr class="jt-table-row align-top">
                                <td class="px-4 py-3.5">
                                    <div class="flex min-w-0 items-start gap-2.5">
                                        @if ($displayThumbUrl)
                                            <img src="{{ $displayThumbUrl }}" alt="Foto {{ $account->name }}"
                                                 class="size-9 shrink-0 rounded-xl border border-slate-200 object-cover">
                                        @else
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full border text-xs font-bold {{ $account->aktif ? 'border-blue-200 bg-[#EFF6FF] text-[#1D63ED]' : 'border-rose-200 bg-rose-50 text-rose-600' }}">
                                                {{ $init }}
                                            </span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="break-words font-bold text-[#0B1F4B]">{{ $account->name }}</p>
                                            <p class="break-all text-xs text-slate-500">{{ $account->email }}</p>
                                            @if ($company && $company->nama_pic)
                                                <p class="mt-0.5 break-words text-[11px] text-slate-600">
                                                    PIC: <span class="font-semibold">{{ $company->nama_pic }}</span>
                                                    @if ($company->jabatan_pic)
                                                        ({{ $company->jabatan_pic }})
                                                    @endif
                                                </p>
                                            @endif
                                            <p class="mt-1 text-[11px] text-slate-400">
                                                Daftar: {{ $account->created_at?->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">
                                    @if ($company)
                                        @if ($company->no_whatsapp)
                                            <p class="break-all font-semibold text-[#0B1F4B]">WA: {{ $company->no_whatsapp }}</p>
                                        @endif
                                        @if ($company->kabupaten_kota || $company->provinsi)
                                            <p class="mt-0.5 break-words text-slate-600">{{ collect([$company->kabupaten_kota, $company->provinsi])->filter()->implode(', ') }}</p>
                                        @else
                                            <p class="break-all text-slate-500">{{ $company->email_kontak }}</p>
                                        @endif
                                        @if ($company->google_maps_url)
                                            <a href="{{ $company->google_maps_url }}" target="_blank" rel="noopener noreferrer"
                                               class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[#1D63ED] hover:underline">
                                                <x-icon name="map-pin" class="size-3.5 shrink-0" />
                                                <span>Lihat Peta</span>
                                                <x-icon name="external-link" class="size-3 shrink-0" />
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $roleBadge }}">
                                            {{ $roleLabel }}
                                        </span>
                                        @if ($company)
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-bold {{ $company->isUmkm() ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-[#EFF6FF] text-[#103080]' }}">
                                                <x-icon :name="$company->isUmkm() ? 'store' : 'building'" class="size-3 shrink-0" />
                                                <span>{{ $company->isUmkm() ? 'UMKM' : 'Perusahaan/Instansi' }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-status-badge :status="$account->aktif ? 'Aktif' : 'Dinonaktifkan'" />

                                        @if ($company)
                                            <x-status-badge :status="$company->status_verifikasi" />
                                        @endif
                                    </div>

                                    @if ($company && ($company->nib || $company->npwp || $company->bentuk_badan_usaha))
                                        <p class="mt-1.5 break-all text-[11px] leading-relaxed text-slate-600">
                                            @if ($company->bentuk_badan_usaha)
                                                <span class="font-semibold">{{ $company->bentuk_badan_usaha }}</span>
                                            @endif
                                            @if ($company->nib)
                                                &bull; NIB: {{ $company->nib }}
                                            @endif
                                            @if ($company->npwp)
                                                &bull; NPWP: {{ $company->npwp }}
                                            @endif
                                        </p>
                                    @endif

                                    @if ($company && $company->dokumenPerusahaans->isNotEmpty())
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach ($company->dokumenPerusahaans as $dok)
                                                <a href="{{ route('berkas.legalitas.download', $dok) }}"
                                                   class="inline-flex max-w-full items-center gap-1 rounded-md border border-slate-200 bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-bold text-[#1D63ED] transition-colors hover:bg-[#EFF6FF]">
                                                    <x-icon name="download" class="size-3.5 shrink-0" />
                                                    <span class="truncate">{{ $docLabels[$dok->jenis_dokumen] ?? $dok->jenis_dokumen }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="ml-auto flex w-32 flex-col gap-1.5">
                                        @if ($company)
                                            @if ($company->status_verifikasi !== 'Terverifikasi')
                                                <form method="POST" action="{{ route('admin.perusahaan.verifikasi', $company) }}" class="w-full">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status_verifikasi" value="Terverifikasi">
                                                    <button type="submit"
                                                            class="inline-flex h-8 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 text-xs font-bold text-emerald-700 transition-all duration-150 hover:bg-emerald-100 active:scale-[0.98]">
                                                        <x-icon name="check-circle" class="size-3.5 shrink-0" />
                                                        <span>Verifikasi</span>
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($company->status_verifikasi !== 'Ditolak')
                                                <form method="POST" action="{{ route('admin.perusahaan.verifikasi', $company) }}" class="w-full">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status_verifikasi" value="Ditolak">
                                                    <button type="submit"
                                                            class="inline-flex h-8 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-amber-200 bg-amber-50 px-2.5 text-xs font-bold text-amber-800 transition-all duration-150 hover:bg-amber-100 active:scale-[0.98]">
                                                        <x-icon name="x-circle" class="size-3.5 shrink-0" />
                                                        <span>Tolak Verif</span>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        <button type="button"
                                                @click="openEditModal({{ Js::from([
                                                    'id' => $account->id,
                                                    'name' => $account->name,
                                                    'email' => $account->email,
                                                    'avatarUrl' => $avatarUrl,
                                                    'action' => route('admin.akun.update', $account),
                                                ]) }})"
                                                class="inline-flex h-8 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-blue-200 bg-[#EFF6FF] px-2.5 text-xs font-bold text-[#103080] transition-all duration-150 hover:bg-blue-100 active:scale-[0.98]">
                                            <x-icon name="edit" class="size-3.5 shrink-0" />
                                            <span>Edit</span>
                                        </button>

                                        <form method="POST" action="{{ route('admin.akun.toggle-aktif', $account) }}" class="w-full">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" @disabled($isSelf)
                                                    class="inline-flex h-8 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border px-2.5 text-xs font-bold transition-all duration-150 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-40 {{ $account->aktif ? 'border-violet-200 bg-violet-50 text-violet-700 hover:bg-violet-100' : 'border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100' }}">
                                                <x-icon :name="$account->aktif ? 'shield-alert' : 'check-circle'" class="size-3.5 shrink-0" />
                                                <span>{{ $account->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('admin.akun.destroy', $account) }}"
                                              onsubmit="return confirm('Hapus permanen akun {{ addslashes($account->name) }} beserta seluruh data dan log sistem terkait?')"
                                              class="w-full">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" @disabled($isSelf)
                                                    class="inline-flex h-8 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-xs font-bold text-rose-700 transition-all duration-150 hover:bg-rose-100 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-40">
                                                <x-icon name="trash" class="size-3.5 shrink-0" />
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-xs text-slate-500">
                                    Tidak ada akun pengguna yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-slate-100 px-5 py-3.5">
                    {{ $users->withQueryString()->links() }}
                </div>
            @endif
        </section>

        {{-- Modal Edit Akun --}}
        <div x-show="editModalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             x-transition.opacity>
            <div @click.outside="closeEditModal()"
                 class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 class="text-base font-bold text-[#0B1F4B]">Edit Akun Pengguna</h2>
                        <p class="text-xs text-slate-500">Perbarui username, email, kata sandi, atau foto profil akun.</p>
                    </div>
                    <button type="button" @click="closeEditModal()"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Tutup modal">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>

                <form method="POST"
                      :action="editAction"
                      enctype="multipart/form-data"
                      @submit="savingEdit = true"
                      class="space-y-4 px-6 py-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_user_id" :value="editUserId">

                    @if ($oldEditUserId && $errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">
                            <ul class="list-disc space-y-0.5 pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="rounded-xl border border-slate-200/80 bg-[#F8FAFC] p-3.5">
                        <label class="block text-xs font-bold text-slate-700">Foto Profil</label>
                        <div class="mt-2.5 flex flex-wrap items-center gap-3.5">
                            <template x-if="editPhotoPreview && !editRemovePhoto">
                                <img :src="editPhotoPreview" alt="Preview Foto Profil"
                                     class="size-12 shrink-0 rounded-full border border-slate-200 bg-white object-cover">
                            </template>
                            <template x-if="!editPhotoPreview || editRemovePhoto">
                                <div class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#103080] text-sm font-bold text-white">
                                    <x-icon name="user" class="size-5" />
                                </div>
                            </template>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <input id="modal_foto_profil" name="foto_profil" type="file"
                                           accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                           @change="handleEditPhoto($event)"
                                           class="sr-only">
                                    <label for="modal_foto_profil" class="jt-btn-secondary cursor-pointer px-3 py-1.5 text-xs text-[#1D63ED]">
                                        <x-icon name="upload" class="size-3.5" />
                                        <span>Pilih Foto</span>
                                    </label>

                                    <template x-if="editHasPhoto">
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                            <input type="checkbox" name="hapus_foto" value="1" x-model="editRemovePhoto"
                                                   class="size-3.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus Foto</span>
                                        </label>
                                    </template>
                                </div>
                                <p class="text-[11px] text-slate-500">JPG / PNG maks. 2 MB (opsional).</p>
                                <p x-show="editPhotoName" x-cloak class="truncate text-[11px] font-semibold text-[#103080]" x-text="'File: ' + editPhotoName"></p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="modal_name" class="block text-xs font-bold text-slate-700">Username / Nama Akun</label>
                        <input id="modal_name" name="name" type="text" required x-model="editName"
                               class="jt-input mt-1.5">
                    </div>

                    <div>
                        <label for="modal_email" class="block text-xs font-bold text-slate-700">Email</label>
                        <input id="modal_email" name="email" type="email" required x-model="editEmail"
                               class="jt-input mt-1.5">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="modal_password" class="block text-xs font-bold text-slate-700">Kata Sandi Baru (Opsional)</label>
                            <div class="relative mt-1.5">
                                <input id="modal_password" name="password" :type="showPass ? 'text' : 'password'"
                                       autocomplete="new-password"
                                       placeholder="Min. 8 karakter"
                                       class="jt-input pr-9">
                                <button type="button" @click="showPass = !showPass"
                                        class="absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400 hover:text-slate-700">
                                    <span x-show="!showPass"><x-icon name="eye" class="size-4" /></span>
                                    <span x-show="showPass" x-cloak><x-icon name="eye-off" class="size-4" /></span>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="modal_password_confirmation" class="block text-xs font-bold text-slate-700">Konfirmasi Kata Sandi</label>
                            <div class="relative mt-1.5">
                                <input id="modal_password_confirmation" name="password_confirmation" :type="showPassConfirm ? 'text' : 'password'"
                                       autocomplete="new-password"
                                       placeholder="Ulangi kata sandi"
                                       class="jt-input pr-9">
                                <button type="button" @click="showPassConfirm = !showPassConfirm"
                                        class="absolute inset-y-0 right-0 flex items-center px-2.5 text-slate-400 hover:text-slate-700">
                                    <span x-show="!showPassConfirm"><x-icon name="eye" class="size-4" /></span>
                                    <span x-show="showPassConfirm" x-cloak><x-icon name="eye-off" class="size-4" /></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="closeEditModal()" class="jt-btn-secondary px-4 py-2 text-xs">
                            Batal
                        </button>
                        <button type="submit" :disabled="savingEdit" class="jt-btn-primary px-5 py-2 text-xs">
                            <span x-show="savingEdit" x-cloak class="animate-spin"><x-icon name="loader" class="size-4" /></span>
                            <span x-text="savingEdit ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
