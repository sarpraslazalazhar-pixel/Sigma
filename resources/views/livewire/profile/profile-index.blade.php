<div
    class="space-y-6"
    x-data="profileImageCropper($wire)"
    @profile-updated.window="if (window.Livewire) {}"
>
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pengaturan Akun</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-[#0F2F57] tracking-tight">
                Profil Saya &amp; Tanda Tangan Digital
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Kelola foto profil (rasio 1:1), kata sandi akun, dan tanda tangan digital (354 &times; 236 px) untuk dokumen PDF SIGMA.
            </p>
        </div>

        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors inline-flex items-center gap-2 self-start sm:self-auto"
        >
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    {{-- Pengingat Dokumen Menunggu TTD Digital User Ini --}}
    @if ($pendingSignatures->isNotEmpty())
        <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 shadow-xs space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-200 text-amber-800 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-xs sm:text-sm font-bold text-amber-950">
                            {{ $pendingSignatures->count() }} Dokumen Menunggu Tanda Tangan Digital Anda
                        </h2>
                        <p class="text-xs text-amber-950 mt-0.5">
                            Dokumen berikut diajukan atau disetujui sementara melalui perwakilan (TU, Admin, atau Keuangan) atas nama Anda. Pastikan tanda tangan digital (354 &times; 236 px) Anda tersimpan, lalu buka dokumen untuk menyetujui dan membubuhkan TTD ke PDF.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                @foreach ($pendingSignatures as $pending)
                    @php
                        $doc = $pending->approvable;
                        $isUmpDoc = $doc instanceof \App\Models\Ump;
                        $docNo = $isUmpDoc ? ($doc->pencairan?->no_ppd ?? 'Laporan') : ($doc?->no_pengajuan ?? 'Permohonan');
                        $docTitle = $isUmpDoc ? ($doc->tujuan ?? '-') : ($doc?->nama_kegiatan ?? '-');
                        $docUrl = $isUmpDoc ? route('ump.detail', $doc->id) : route('permohonan.detail', $doc->id);
                        $tahapName = (new \App\Services\DigitalSignatureService)->labelTahap($pending);
                    @endphp
                    <a
                        href="{{ $docUrl }}"
                        wire:navigate
                        class="p-3 rounded-xl bg-white border border-amber-200 hover:border-amber-400 flex items-center justify-between gap-3 transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-[#0F2F57] truncate">{{ $docNo }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 shrink-0">{{ $tahapName }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600 truncate mt-0.5">{{ $docTitle }}</p>
                        </div>
                        <span class="text-xs font-semibold text-[#1E60D5] shrink-0">Buka &amp; TTD &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Grid Utama: Info & Foto | TTD Digital 1:1 | Ubah Password --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KOLOM 1: Foto Profil & Identitas Akun --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Foto Profil &amp; Identitas</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Unggah gambar foto profil berasio persegi (1:1).</p>
                </div>

                {{-- Preview Foto --}}
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-[#0F2F57] text-white flex items-center justify-center overflow-hidden border border-slate-200 shrink-0 shadow-xs">
                        @if ($avatarUpload)
                            <img src="{{ $avatarUpload->temporaryUrl() }}" alt="Pratinjau foto baru" class="w-full h-full object-cover">
                        @elseif ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-2xl font-bold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $user->jabatan ?: ucfirst($user->role) }}</p>
                        <p class="text-[11px] font-mono text-slate-400 truncate">{{ '@' . $user->username }}</p>
                        @if ($user->is_petugas_input)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Petugas TU / Input Keuangan
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Detail Kepegawaian (Read-Only) --}}
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Email</span>
                        <span class="font-medium text-slate-700 text-right truncate">{{ $user->email }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Unit / Divisi</span>
                        <span class="font-medium text-slate-700 text-right truncate">{{ $user->unit?->nama_lengkap ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Leveling</span>
                        <span class="font-medium text-slate-700 text-right truncate">{{ $user->leveling?->nama ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Atasan Langsung</span>
                        <span class="font-medium text-slate-700 text-right truncate">{{ $user->atasan?->name ?? '-' }}</span>
                    </div>
                </div>

                {{-- Upload Input Foto --}}
                <div class="space-y-2">
                    <label for="avatar-file-input" class="block text-xs font-semibold text-slate-700">
                        Pilih Foto Profil Baru (PNG/JPG/WEBP, rasio 1:1)
                    </label>
                    <input
                        id="avatar-file-input"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="handleFileSelect($event, 'avatarUpload', 'Foto Profil')"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                    />
                    <div wire:loading wire:target="avatarUpload" class="text-[11px] text-blue-600 font-medium">
                        Mengunggah pratinjau foto...
                    </div>
                    @if ($avatarUpload && ! $errors->has('avatarUpload'))
                        <p class="text-[11px] text-emerald-700 font-medium">
                            Gambar siap disimpan (rasio 1:1 terverifikasi). Klik Simpan Foto di bawah.
                        </p>
                    @endif
                    @error('avatarUpload')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                @if ($user->avatar_path)
                    <button
                        type="button"
                        wire:click="deleteAvatar"
                        wire:confirm="Hapus foto profil saat ini?"
                        class="min-h-[40px] px-3.5 py-2 rounded-full border border-red-200 text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                    >
                        Hapus Foto
                    </button>
                @else
                    <span></span>
                @endif

                <button
                    type="button"
                    wire:click="saveAvatar"
                    wire:loading.attr="disabled"
                    @disabled(! $avatarUpload)
                    class="min-h-[40px] px-5 py-2 rounded-full bg-[#0F2F57] hover:bg-[#1E60D5] text-white text-xs font-semibold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    Simpan Foto
                </button>
            </div>
        </div>

        {{-- KOLOM 2: Tanda Tangan Digital (Wajib 354 x 236 px) --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-slate-100 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Tanda Tangan Digital</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Digunakan otomatis pada cetak PDF Permohonan, PPD &amp; Laporan.</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 shrink-0">
                        Wajib 354&times;236 px
                    </span>
                </div>

                {{-- Kotak Pratinjau 354 x 236 px (Rasio 3:2) --}}
                <div class="flex flex-col items-center">
                    <div
                        class="w-full max-w-[300px] aspect-[3/2] rounded-2xl border-2 border-dashed border-slate-300 flex items-center justify-center overflow-hidden p-2.5"
                        style="background-image: linear-gradient(45deg, #f8fafc 25%, transparent 25%), linear-gradient(-45deg, #f8fafc 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #f8fafc 75%), linear-gradient(-45deg, transparent 75%, #f8fafc 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0; background-color: #ffffff;"
                    >
                        @if ($user->signatureUrl())
                            <img src="{{ $user->signatureUrl() }}" alt="Tanda tangan digital {{ $user->name }}" class="w-full h-full object-contain">
                        @else
                            <div class="text-center px-3 space-y-1.5">
                                <svg class="w-8 h-8 mx-auto text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span class="text-[11px] font-medium text-slate-400 block">Belum ada tanda tangan digital</span>
                            </div>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-500 mt-2 text-center leading-relaxed">
                        Gambar <strong>354 &times; 236 px</strong> langsung disimpan. Untuk ukuran lain, sesuaikan gambar lalu pilih <strong>Pangkas &amp; Simpan</strong>.
                    </p>
                </div>

                {{-- Upload TTD Digital --}}
                <div class="space-y-2">
                    <label for="signature-file-input" class="block text-xs font-semibold text-slate-700">
                        Unggah Gambar Tanda Tangan (PNG/JPG/WEBP, 354&times;236 px)
                    </label>
                    <input
                        id="signature-file-input"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="handleFileSelect($event, 'signatureUpload', 'Tanda Tangan Digital')"
                        :disabled="isApplying || cropModalOpen"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                    />
                    <p x-cloak x-show="isApplying && !cropModalOpen" role="status" class="text-[11px] text-blue-600 font-medium">
                        Menyimpan tanda tangan...
                    </p>
                    @error('signatureUpload')
                        <p role="alert" class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($user->signature_path)
                <div class="pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="deleteSignature"
                        wire:confirm="Hapus tanda tangan digital Anda?"
                        :disabled="isApplying || cropModalOpen"
                        class="min-h-[40px] px-3.5 py-2 rounded-full border border-red-200 text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                    >
                        Hapus TTD
                    </button>
                </div>
            @endif
        </div>

        {{-- KOLOM 3: Ubah Kata Sandi --}}
        <form wire:submit="updatePassword" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Ubah Kata Sandi</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Perbarui kata sandi akun SIGMA Anda secara berkala.</p>
                </div>

                <div>
                    <label for="currentPassword" class="block text-xs font-semibold text-slate-700 mb-1">
                        Kata Sandi Saat Ini *
                    </label>
                    <input
                        id="currentPassword"
                        type="password"
                        wire:model="currentPassword"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                        class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs px-3 py-2 text-slate-800 focus:border-[#1E60D5] focus:outline-hidden @error('currentPassword') border-red-500 @enderror"
                    />
                    @error('currentPassword')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="newPassword" class="block text-xs font-semibold text-slate-700 mb-1">
                        Kata Sandi Baru * (Minimal 8 karakter)
                    </label>
                    <input
                        id="newPassword"
                        type="password"
                        wire:model="newPassword"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs px-3 py-2 text-slate-800 focus:border-[#1E60D5] focus:outline-hidden @error('newPassword') border-red-500 @enderror"
                    />
                    @error('newPassword')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="newPassword_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">
                        Konfirmasi Kata Sandi Baru *
                    </label>
                    <input
                        id="newPassword_confirmation"
                        type="password"
                        wire:model="newPassword_confirmation"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs px-3 py-2 text-slate-800 focus:border-[#1E60D5] focus:outline-hidden"
                    />
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="min-h-[40px] px-5 py-2 rounded-full bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer"
                >
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

    <form wire:submit="updateEmail" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="pb-3 border-b border-slate-100">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Email Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5">Email ini bisa digunakan untuk masuk ke akun Anda.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-xl">
            <div class="space-y-1">
                <label for="profile-email" class="block text-xs font-semibold text-slate-700">Alamat email</label>
                <input
                    id="profile-email"
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    required
                    @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror
                    class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs px-3 py-2 text-slate-800 focus:border-[#1E60D5] focus:outline-hidden"
                />
                @error('email')
                    <p id="profile-email-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-1">
                <label for="profile-email-password" class="block text-xs font-semibold text-slate-700">Kata sandi saat ini</label>
                <input
                    id="profile-email-password"
                    type="password"
                    wire:model="emailPassword"
                    autocomplete="current-password"
                    required
                    @error('emailPassword') aria-invalid="true" aria-describedby="profile-email-password-error" @enderror
                    class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs px-3 py-2 text-slate-800 focus:border-[#1E60D5] focus:outline-hidden"
                />
                @error('emailPassword')
                    <p id="profile-email-password-error" role="alert" class="text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="updateEmail"
            class="min-h-[40px] px-5 py-2 rounded-full bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50">
            Simpan Email
        </button>
    </form>

    {{-- Kartu Pengaturan Notifikasi Browser & Pengingat Background --}}
    <div
        x-data="{
            push: window.SigmaPush ? window.SigmaPush.getState() : {
                initialized: false,
                supported: false,
                secureContext: false,
                serverEnabled: true,
                permission: 'default',
                subscribed: false,
                subscriptionCount: 0,
                busy: false,
                error: null,
            }
        }"
        x-init="if (window.SigmaPush) { push = window.SigmaPush.getState(); }"
        @sigma-push-state.window="push = $event.detail"
        class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-4"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-blue-50 text-[#1E60D5] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Notifikasi Browser &amp; Pengingat Background</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Terima pengingat permohonan dana, verifikasi keuangan, laporan, dan tanda tangan digital langsung di perangkat Anda meskipun situs SIGMA sedang tidak dibuka.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <template x-if="!push.supported">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                        Browser Tidak Mendukung
                    </span>
                </template>
                <template x-if="push.supported && !push.secureContext">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        Memerlukan HTTPS / Localhost
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && !push.serverEnabled">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                        Dinonaktifkan Administrator
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission === 'denied'">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                        Izin Diblokir Browser
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && push.subscribed">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Aktif (<span x-text="push.subscriptionCount"></span> perangkat)</span>
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && !push.subscribed">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        Belum Diaktifkan
                    </span>
                </template>
            </div>
        </div>

        <template x-if="push.supported && !push.secureContext">
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                Web Push Notification hanya dapat diaktifkan pada koneksi aman <strong>HTTPS</strong> atau <strong>localhost</strong>. Hubungi administrator server untuk mengaktifkan SSL/HTTPS agar pengingat background berjalan.
            </div>
        </template>

        <template x-if="push.supported && push.secureContext && push.permission === 'denied'">
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900">
                Izin notifikasi saat ini diblokir oleh browser Anda. Klik ikon <strong>Gembok / Pengaturan Situs</strong> di bilah alamat browser, ubah <strong>Notifikasi</strong> menjadi <strong>Izinkan (Allow)</strong>, lalu muat ulang halaman.
            </div>
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-600">
                <template x-if="push.subscribed">
                    <span>Perangkat ini terdaftar dan siap menerima pengingat background secara otomatis.</span>
                </template>
                <template x-if="!push.subscribed && push.subscriptionCount > 0">
                    <span>Perangkat ini belum aktif (ada <strong x-text="push.subscriptionCount"></strong> perangkat lain yang terdaftar). Aktifkan di sini jika ingin menerima notifikasi di perangkat ini.</span>
                </template>
                <template x-if="!push.subscribed && push.subscriptionCount === 0">
                    <span>Aktifkan izin notifikasi browser agar Anda tidak melewatkan antrean persetujuan atau verifikasi.</span>
                </template>
            </p>

            <div class="flex flex-wrap items-center gap-2">
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && !push.subscribed">
                    <button
                        type="button"
                        @click="window.SigmaPush?.enable()"
                        :disabled="push.busy"
                        class="min-h-[40px] px-5 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50"
                    >
                        Aktifkan Notifikasi
                    </button>
                </template>

                <template x-if="push.subscribed">
                    <button
                        type="button"
                        @click="window.SigmaPush?.disable()"
                        :disabled="push.busy"
                        class="min-h-[40px] px-4 py-2 rounded-full border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50"
                    >
                        Nonaktifkan di Perangkat Ini
                    </button>
                </template>

                <button
                    type="button"
                    @click="window.SigmaPush?.sendTest()"
                    :disabled="push.busy || !push.supported || !push.secureContext || push.permission === 'denied' || !push.subscribed"
                    class="min-h-[40px] px-5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    Kirim Tes Notifikasi
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Pangkas Gambar Otomatis (1:1 untuk Foto Profil, 354 x 236 px untuk Tanda Tangan) --}}
    <div
        x-show="cropModalOpen"
        @keydown.escape="cancelCrop()"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Pangkas Gambar"
    >
        <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-start justify-between gap-3 pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-[#0F2F57]" x-text="cropTitle"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="cropNotice"></p>
                </div>
                <button
                    type="button"
                    @click="cancelCrop()"
                    :disabled="isApplying"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                    aria-label="Tutup modal pangkas"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col items-center space-y-3">
                <div class="relative rounded-2xl overflow-hidden border-2 border-[#1E60D5] shadow-inner select-none touch-none bg-white w-full flex justify-center">
                    <canvas
                        x-ref="cropCanvas"
                        width="354"
                        height="236"
                        @pointerdown="startDrag($event)"
                        @pointermove.window="onDrag($event)"
                        @pointerup.window="endDrag()"
                        :class="targetField === 'signatureUpload' ? 'w-full max-w-[354px] aspect-[3/2]' : 'w-[280px] h-[280px] sm:w-[300px] sm:h-[300px]'"
                        class="block cursor-grab active:cursor-grabbing"
                    ></canvas>
                </div>
                <p class="text-[11px] text-slate-500 text-center">
                    Geser gambar di dalam kotak pangkas untuk mengatur posisi, dan atur skala zoom di bawah.
                </p>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-600 font-medium">
                    <span>Perbesar / Perkecil (Zoom)</span>
                    <span class="font-mono" x-text="zoom.toFixed(2) + 'x'"></span>
                </div>
                <input
                    type="range"
                    :min="minZoom"
                    :max="maxZoom"
                    step="0.02"
                    x-model.number="zoom"
                    @input="onZoomChange()"
                    class="w-full accent-[#1E60D5]"
                />
            </div>

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <button
                    type="button"
                    @click="resetView()"
                    class="min-h-[40px] px-3.5 py-2 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                    Reset Posisi
                </button>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="cancelCrop()"
                        :disabled="isApplying"
                        class="min-h-[40px] px-4 py-2 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="applyCrop()"
                        :disabled="isApplying"
                        class="min-h-[40px] px-5 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer disabled:opacity-50"
                    >
                        <span x-show="!isApplying" x-text="cropApplyLabel"></span>
                        <span x-show="isApplying" x-text="targetField === 'signatureUpload' ? 'Menyimpan...' : 'Mengunggah...'"></span>
                    </button>
                </div>
            </div>
            <p x-show="cropError" x-text="cropError" role="alert" class="text-xs text-red-600"></p>
        </div>
    </div>

    <script>
        function profileImageCropper(wire) {
            return {
                cropModalOpen: false,
                cropTitle: 'Pangkas Gambar',
                cropNotice: '',
                cropApplyLabel: 'Pangkas & Gunakan',
                targetField: 'signatureUpload',
                targetInputEl: null,
                originalFile: null,
                img: null,
                naturalW: 0,
                naturalH: 0,
                canvasW: 354,
                canvasH: 236,
                exportW: 354,
                exportH: 236,
                zoom: 1,
                lastZoom: 1,
                minZoom: 0.4,
                maxZoom: 3.5,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                dragStartX: 0,
                dragStartY: 0,
                startOffsetX: 0,
                startOffsetY: 0,
                isApplying: false,
                cropError: '',

                handleFileSelect(event, fieldName, label) {
                    const input = event.target;
                    const file = input.files && input.files[0];
                    if (!file) {
                        return;
                    }

                    if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                        window.dispatchEvent(new CustomEvent('notify', {
                            detail: { type: 'error', message: `${label} harus berformat PNG, JPG, atau WEBP.` }
                        }));
                        input.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const image = new Image();
                        image.onload = () => {
                            const isSig = fieldName === 'signatureUpload';
                            const isValidDirect = isSig
                                ? (image.naturalWidth === 354 && image.naturalHeight === 236)
                                : (image.naturalWidth === image.naturalHeight && image.naturalWidth > 0);

                            if (isValidDirect) {
                                if (isSig) {
                                    this.uploadSignature(file, input);
                                    return;
                                }

                                wire.upload(fieldName, file, () => {}, () => {
                                    window.dispatchEvent(new CustomEvent('notify', {
                                        detail: { type: 'error', message: `Gagal mengunggah ${label}.` }
                                    }));
                                });
                                return;
                            }

                            this.targetField = fieldName;
                            this.targetInputEl = input;
                            this.originalFile = file;
                            this.img = image;
                            this.naturalW = image.naturalWidth;
                            this.naturalH = image.naturalHeight;

                            if (isSig) {
                                this.canvasW = 354;
                                this.canvasH = 236;
                                this.exportW = 354;
                                this.exportH = 236;
                                this.cropTitle = 'Pangkas Tanda Tangan ke 354 × 236 px';
                                this.cropNotice = `Ukuran asli ${this.naturalW} × ${this.naturalH} px (bukan 354 × 236 px). Sesuaikan area pangkas 354 × 236 px terlebih dahulu.`;
                                this.cropApplyLabel = 'Pangkas & Simpan';
                            } else {
                                this.canvasW = 300;
                                this.canvasH = 300;
                                this.exportW = 512;
                                this.exportH = 512;
                                this.cropTitle = 'Pangkas Foto Profil ke Rasio 1:1';
                                this.cropNotice = `Ukuran asli ${this.naturalW} × ${this.naturalH} px (bukan 1:1). Pangkas ke persegi 1:1 terlebih dahulu.`;
                                this.cropApplyLabel = 'Pangkas & Gunakan (1:1)';
                            }

                            this.cropError = '';
                            this.cropModalOpen = true;

                            this.$nextTick(() => {
                                if (this.$refs.cropCanvas) {
                                    this.$refs.cropCanvas.width = this.canvasW;
                                    this.$refs.cropCanvas.height = this.canvasH;
                                }
                                this.resetView();
                            });
                        };
                        image.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },

                uploadSignature(file, input) {
                    this.isApplying = true;
                    const fail = () => {
                        this.isApplying = false;
                        const message = 'Tanda tangan gagal disimpan. Silakan coba lagi.';
                        if (this.cropModalOpen) {
                            this.cropError = message;
                        } else {
                            input.value = '';
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: { type: 'error', message }
                            }));
                        }
                    };

                    wire.upload('signatureUpload', file, () => {
                        if (wire.signatureUpload !== null) {
                            fail();
                            return;
                        }

                        this.isApplying = false;
                        if (this.cropModalOpen) {
                            this.cancelCrop();
                        } else {
                            input.value = '';
                        }
                    }, fail);
                },

                resetView() {
                    if (!this.img || !this.$refs.cropCanvas) {
                        return;
                    }
                    const cw = this.$refs.cropCanvas.width;
                    const ch = this.$refs.cropCanvas.height;
                    const fitContain = Math.min(cw / this.naturalW, ch / this.naturalH);
                    const fitCover = Math.max(cw / this.naturalW, ch / this.naturalH);

                    const initialScale = this.targetField === 'signatureUpload' ? fitContain : fitCover;
                    this.minZoom = Math.max(0.08, Math.min(fitContain, fitCover) * 0.6);
                    this.maxZoom = Math.max(fitCover * 3.5, 2.5);
                    this.zoom = initialScale;
                    this.lastZoom = initialScale;
                    this.offsetX = (cw - this.naturalW * this.zoom) / 2;
                    this.offsetY = (ch - this.naturalH * this.zoom) / 2;
                    this.drawCanvas();
                },

                onZoomChange() {
                    const canvas = this.$refs.cropCanvas;
                    if (!canvas || !this.lastZoom) {
                        this.drawCanvas();
                        return;
                    }
                    const cx = canvas.width / 2;
                    const cy = canvas.height / 2;
                    const scaleFactor = this.zoom / this.lastZoom;
                    this.offsetX = cx - (cx - this.offsetX) * scaleFactor;
                    this.offsetY = cy - (cy - this.offsetY) * scaleFactor;
                    this.lastZoom = this.zoom;
                    this.drawCanvas();
                },

                startDrag(e) {
                    this.dragging = true;
                    this.dragStartX = e.clientX;
                    this.dragStartY = e.clientY;
                    this.startOffsetX = this.offsetX;
                    this.startOffsetY = this.offsetY;
                },

                onDrag(e) {
                    if (!this.dragging) {
                        return;
                    }
                    this.offsetX = this.startOffsetX + (e.clientX - this.dragStartX);
                    this.offsetY = this.startOffsetY + (e.clientY - this.dragStartY);
                    this.drawCanvas();
                },

                endDrag() {
                    this.dragging = false;
                },

                drawCanvas() {
                    const canvas = this.$refs.cropCanvas;
                    if (!canvas || !this.img) {
                        return;
                    }
                    const ctx = canvas.getContext('2d');
                    const cw = canvas.width;
                    const ch = canvas.height;

                    ctx.clearRect(0, 0, cw, ch);
                    if (this.targetField !== 'signatureUpload') {
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, cw, ch);
                    }

                    ctx.drawImage(
                        this.img,
                        this.offsetX,
                        this.offsetY,
                        this.naturalW * this.zoom,
                        this.naturalH * this.zoom
                    );

                    // Panduan grid sepertiga halus saat preview (tidak ikut ke file ekspor)
                    ctx.save();
                    ctx.strokeStyle = 'rgba(15, 47, 87, 0.14)';
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(cw / 3, 0);
                    ctx.lineTo(cw / 3, ch);
                    ctx.moveTo((cw * 2) / 3, 0);
                    ctx.lineTo((cw * 2) / 3, ch);
                    ctx.moveTo(0, ch / 3);
                    ctx.lineTo(cw, ch / 3);
                    ctx.moveTo(0, (ch * 2) / 3);
                    ctx.lineTo(cw, (ch * 2) / 3);
                    ctx.stroke();
                    ctx.restore();
                },

                applyCrop() {
                    if (!this.img || !this.$refs.cropCanvas || this.isApplying) {
                        return;
                    }

                    this.isApplying = true;
                    this.cropError = '';
                    const canvas = this.$refs.cropCanvas;
                    const ratioX = this.exportW / canvas.width;
                    const ratioY = this.exportH / canvas.height;

                    const exportCanvas = document.createElement('canvas');
                    exportCanvas.width = this.exportW;
                    exportCanvas.height = this.exportH;
                    const ctx = exportCanvas.getContext('2d');

                    if (this.targetField !== 'signatureUpload') {
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, this.exportW, this.exportH);
                    }

                    ctx.drawImage(
                        this.img,
                        this.offsetX * ratioX,
                        this.offsetY * ratioY,
                        this.naturalW * this.zoom * ratioX,
                        this.naturalH * this.zoom * ratioY
                    );

                    exportCanvas.toBlob((blob) => {
                        if (!blob) {
                            this.isApplying = false;
                            this.cropError = 'Gagal membuat hasil pangkasan. Silakan coba lagi.';
                            return;
                        }
                        const filename = this.targetField === 'signatureUpload'
                            ? 'tanda-tangan-354x236.png'
                            : 'foto-profil-1x1.png';
                        const croppedFile = new File([blob], filename, { type: 'image/png' });
                        if (this.targetField === 'signatureUpload') {
                            this.uploadSignature(croppedFile, this.targetInputEl);
                            return;
                        }

                        wire.upload(
                            this.targetField,
                            croppedFile,
                            () => {
                                this.isApplying = false;
                                this.cropModalOpen = false;
                                window.dispatchEvent(new CustomEvent('notify', {
                                    detail: { type: 'info', message: 'Foto telah dipangkas ke rasio 1:1. Klik Simpan Foto untuk menyimpan permanen.' }
                                }));
                            },
                            () => {
                                this.isApplying = false;
                                window.dispatchEvent(new CustomEvent('notify', {
                                    detail: { type: 'error', message: 'Gagal mengunggah hasil pangkasan.' }
                                }));
                            }
                        );
                    }, 'image/png');
                },

                cancelCrop() {
                    if (this.isApplying) {
                        return;
                    }
                    this.cropError = '';
                    this.cropModalOpen = false;
                    this.dragging = false;
                    if (this.targetInputEl) {
                        this.targetInputEl.value = '';
                    }
                }
            };
        }
    </script>
</div>
