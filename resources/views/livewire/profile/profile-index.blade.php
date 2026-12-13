<div
    class="space-y-5"
    x-data="profileImageCropper($wire)"
    @profile-updated.window="if (window.Livewire) {}"
>
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Profil Saya &amp; Tanda Tangan Digital
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Akun</dt>
                    <dd class="font-mono font-semibold text-md-on-surface">{{ '@' . $user->username }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="inline-flex items-center gap-1.5">
                    <dt>TTD Digital</dt>
                    @if ($user->signatureUrl())
                        <dd class="inline-flex items-center gap-1.5 font-medium text-md-tertiary">
                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                            Tersimpan (354 &times; 236 px)
                        </dd>
                    @else
                        <dd class="inline-flex items-center gap-1.5 font-medium text-md-on-warning-container">
                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                            Belum diunggah
                        </dd>
                    @endif
                </div>
            </dl>
        </div>

        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors inline-flex items-center gap-2 self-start sm:self-auto whitespace-nowrap"
        >
            <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Dashboard</span>
        </a>
    </header>

    {{-- Pengingat Dokumen Menunggu TTD Digital User Ini --}}
    @if ($pendingSignatures->isNotEmpty())
        <section aria-label="Dokumen Menunggu Tanda Tangan Digital" class="p-4 sm:p-5 rounded-2xl bg-md-warning-container/60 border border-md-warning-outline space-y-3">
            <div>
                <h2 class="text-sm font-bold text-md-on-warning-container">
                    {{ $pendingSignatures->count() }} Dokumen Menunggu Tanda Tangan Digital Anda
                </h2>
                <p class="text-xs text-md-on-warning-container mt-0.5 leading-relaxed">
                    Dokumen berikut diajukan atau disetujui sementara melalui perwakilan (TU, Admin, atau Keuangan) atas nama Anda. Pastikan tanda tangan digital (354 &times; 236 px) Anda tersimpan, lalu buka dokumen untuk menyetujui dan membubuhkan TTD ke PDF.
                </p>
            </div>

            <div class="divide-y divide-md-outline-variant/70 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-lowest">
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
                        class="hallmark-control px-4 py-3 flex items-center justify-between gap-3 hover:bg-md-surface-container-low transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold text-md-primary truncate">{{ $docNo }}</span>
                                <span class="px-1.5 py-0.5 rounded-sm text-[11px] font-semibold bg-md-warning-container text-md-on-warning-container shrink-0">{{ $tahapName }}</span>
                            </div>
                            <p class="text-xs text-md-on-surface-variant truncate mt-0.5">{{ $docTitle }}</p>
                        </div>
                        <span class="text-xs font-semibold text-md-primary shrink-0 whitespace-nowrap">Buka &amp; TTD &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Grid Utama: Info & Foto | TTD Digital 354x236 | Ubah Password --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- KOLOM 1: Foto Profil & Identitas Akun --}}
        <section class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 sm:p-6 space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-md-outline-variant/70">
                    <h2 class="text-sm font-semibold text-md-primary">Foto Profil &amp; Identitas</h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">Unggah gambar foto profil berasio persegi (1:1).</p>
                </div>

                {{-- Preview Foto --}}
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-md-primary text-md-on-primary flex items-center justify-center overflow-hidden border border-md-outline-variant shrink-0">
                        @if ($avatarUpload)
                            <img src="{{ $avatarUpload->temporaryUrl() }}" alt="Pratinjau foto baru" class="w-full h-full object-cover">
                        @elseif ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-2xl font-bold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="text-sm font-bold text-md-on-surface truncate">{{ $user->name }}</p>
                        <p class="text-xs text-md-on-surface-variant truncate">{{ $user->jabatan ?: ucfirst($user->role) }}</p>
                        <p class="text-[11px] font-mono text-md-on-surface-variant truncate">{{ '@' . $user->username }}</p>
                        @if ($user->is_petugas_input)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container">
                                Petugas TU / Input Keuangan
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Detail Kepegawaian (Read-Only, hairline divided, zero nested box) --}}
                <dl class="divide-y divide-md-outline-variant/60 border-y border-md-outline-variant/60 text-xs">
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-md-on-surface-variant shrink-0">Email</dt>
                        <dd class="font-medium text-md-on-surface text-right truncate">{{ $user->email }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-md-on-surface-variant shrink-0">Unit / Divisi</dt>
                        <dd class="font-medium text-md-on-surface text-right truncate">{{ $user->unit?->nama_lengkap ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-md-on-surface-variant shrink-0">Leveling</dt>
                        <dd class="font-medium text-md-on-surface text-right truncate">{{ $user->leveling?->nama ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-md-on-surface-variant shrink-0">Atasan Langsung</dt>
                        <dd class="font-medium text-md-on-surface text-right truncate">{{ $user->atasan?->name ?? '-' }}</dd>
                    </div>
                </dl>

                {{-- Upload Input Foto --}}
                <div class="space-y-2">
                    <label for="avatar-file-input" class="block text-xs font-medium text-md-on-surface-variant">
                        Pilih Foto Profil Baru (PNG/JPG/WEBP, rasio 1:1)
                    </label>
                    <input
                        id="avatar-file-input"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="handleFileSelect($event, 'avatarUpload', 'Foto Profil')"
                        class="hallmark-field block w-full rounded-xl p-1.5 text-xs text-md-on-surface bg-md-surface-container-lowest file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-md-surface-container file:text-md-on-surface hover:file:bg-md-primary-container hover:file:text-md-on-primary-container cursor-pointer"
                    />
                    <div wire:loading.block wire:target="avatarUpload" role="status" class="text-xs text-md-primary font-medium">
                        Mengunggah pratinjau foto...
                    </div>
                    @if ($avatarUpload && ! $errors->has('avatarUpload'))
                        <p class="text-xs text-md-tertiary font-medium">
                            Gambar siap disimpan (rasio 1:1 terverifikasi). Klik Simpan Foto di bawah.
                        </p>
                    @endif
                    @error('avatarUpload')
                        <p role="alert" class="text-xs text-md-error font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-md-outline-variant/70 flex items-center justify-between gap-2">
                @if ($user->avatar_path)
                    <button
                        type="button"
                        wire:click="deleteAvatar"
                        wire:confirm="Hapus foto profil saat ini?"
                        class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl border border-md-error text-xs font-semibold text-md-error hover:bg-md-error-container hover:text-md-on-error-container transition-colors cursor-pointer"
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
                    class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Simpan Foto
                </button>
            </div>
        </section>

        {{-- KOLOM 2: Tanda Tangan Digital (Wajib 354 x 236 px) --}}
        <section class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 sm:p-6 space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-md-outline-variant/70 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-md-primary">Tanda Tangan Digital</h2>
                        <p class="text-xs text-md-on-surface-variant mt-0.5">Digunakan otomatis pada cetak PDF Permohonan, PPD &amp; Laporan.</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-sm text-[10px] font-mono font-semibold bg-md-primary-container text-md-on-primary-container shrink-0">
                        Wajib 354&times;236 px
                    </span>
                </div>

                {{-- Kotak Pratinjau 354 x 236 px (Rasio 3:2) --}}
                <div class="flex flex-col items-center">
                    <div
                        class="w-full max-w-[300px] aspect-[3/2] rounded-xl border-2 border-dashed border-md-outline-variant flex items-center justify-center overflow-hidden p-2.5"
                        style="background-image: linear-gradient(45deg, var(--color-md-surface) 25%, transparent 25%), linear-gradient(-45deg, var(--color-md-surface) 25%, transparent 25%), linear-gradient(45deg, transparent 75%, var(--color-md-surface) 75%), linear-gradient(-45deg, transparent 75%, var(--color-md-surface) 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0; background-color: var(--color-md-surface-container-lowest);"
                    >
                        @if ($user->signatureUrl())
                            <img src="{{ $user->signatureUrl() }}" alt="Tanda tangan digital {{ $user->name }}" class="w-full h-full object-contain">
                        @else
                            <div class="text-center px-3 space-y-1.5">
                                <svg aria-hidden="true" class="w-8 h-8 mx-auto text-md-outline-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span class="text-xs font-medium text-md-on-surface-variant block">Belum ada tanda tangan digital</span>
                            </div>
                        @endif
                    </div>
                    <p class="text-[11px] text-md-on-surface-variant mt-2 text-center leading-relaxed">
                        Gambar <strong class="text-md-on-surface">354 &times; 236 px</strong> langsung disimpan. Untuk ukuran lain, sesuaikan gambar lalu pilih <strong class="text-md-on-surface">Pangkas &amp; Simpan</strong>.
                    </p>
                </div>

                {{-- Tab & Input TTD Digital: Gambar Langsung vs Unggah Berkas --}}
                <div x-data="signatureDrawPad($wire)" class="space-y-3">
                    <div class="inline-flex rounded-xl bg-md-surface-container-low p-1 text-xs font-medium" role="tablist" aria-label="Metode tanda tangan digital">
                        <button
                            type="button"
                            @click="mode = 'draw'"
                            role="tab"
                            :aria-selected="mode === 'draw' ? 'true' : 'false'"
                            class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer"
                            :class="mode === 'draw' ? 'bg-md-surface-container-lowest text-md-primary font-semibold shadow-2xs' : 'text-md-on-surface-variant hover:text-md-on-surface'"
                        >
                            Gambar Langsung
                        </button>
                        <button
                            type="button"
                            @click="mode = 'upload'"
                            role="tab"
                            :aria-selected="mode === 'upload' ? 'true' : 'false'"
                            class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer"
                            :class="mode === 'upload' ? 'bg-md-surface-container-lowest text-md-primary font-semibold shadow-2xs' : 'text-md-on-surface-variant hover:text-md-on-surface'"
                        >
                            Unggah Berkas
                        </button>
                    </div>

                    {{-- Panel Gambar Langsung (Canvas HiDPI -> Ekspor 354 x 236 px) --}}
                    <div x-show="mode === 'draw'" class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <div class="flex items-center gap-1.5">
                                <span class="text-md-on-surface-variant font-medium">Tinta:</span>
                                <button
                                    type="button"
                                    @click="penColor = '#0F172A'"
                                    class="hallmark-control px-2.5 py-1 rounded-lg border cursor-pointer transition-colors"
                                    :class="penColor === '#0F172A' ? 'border-md-primary bg-md-on-surface text-md-on-primary font-semibold' : 'border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant'"
                                >
                                    Hitam
                                </button>
                                <button
                                    type="button"
                                    @click="penColor = '#0F2F57'"
                                    class="hallmark-control px-2.5 py-1 rounded-lg border cursor-pointer transition-colors"
                                    :class="penColor === '#0F2F57' ? 'border-md-primary bg-md-primary text-md-on-primary font-semibold' : 'border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant'"
                                >
                                    Biru Tua
                                </button>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="text-md-on-surface-variant font-medium">Tebal:</span>
                                <button type="button" @click="lineWidth = 3" class="hallmark-control px-2 py-1 rounded-lg border cursor-pointer transition-colors" :class="lineWidth === 3 ? 'border-md-primary bg-md-primary-container text-md-on-primary-container font-semibold' : 'border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant'">Halus</button>
                                <button type="button" @click="lineWidth = 5" class="hallmark-control px-2 py-1 rounded-lg border cursor-pointer transition-colors" :class="lineWidth === 5 ? 'border-md-primary bg-md-primary-container text-md-on-primary-container font-semibold' : 'border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant'">Normal</button>
                                <button type="button" @click="lineWidth = 8" class="hallmark-control px-2 py-1 rounded-lg border cursor-pointer transition-colors" :class="lineWidth === 8 ? 'border-md-primary bg-md-primary-container text-md-on-primary-container font-semibold' : 'border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant'">Tebal</button>
                            </div>
                        </div>

                        <div class="flex flex-col items-center">
                            <div class="relative w-full max-w-[354px] rounded-xl border border-md-outline bg-md-surface-container-lowest overflow-hidden">
                                <canvas
                                    x-ref="padCanvas"
                                    width="708"
                                    height="472"
                                    @pointerdown="startStroke($event)"
                                    @pointermove="moveStroke($event)"
                                    @pointerup="endStroke($event)"
                                    @pointercancel="endStroke($event)"
                                    class="block w-full aspect-[3/2] touch-none cursor-crosshair"
                                ></canvas>
                                <span
                                    x-show="!hasStroke"
                                    class="pointer-events-none absolute inset-0 flex items-center justify-center px-3 text-center text-[11px] font-medium text-md-on-surface-variant"
                                >
                                    Tanda tangan di area ini (otomatis 354 &times; 236 px transparan)
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button
                                type="button"
                                @click="clearPad()"
                                :disabled="!hasStroke || savingPad"
                                class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                Bersihkan
                            </button>
                            <button
                                type="button"
                                @click="savePad()"
                                :disabled="!hasStroke || savingPad"
                                class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                            >
                                <span x-show="!savingPad">Simpan TTD Canvas</span>
                                <span x-show="savingPad">Menyimpan...</span>
                            </button>
                        </div>
                    </div>

                    {{-- Panel Upload Berkas (tetap tersedia untuk file PNG/JPG/WEBP) --}}
                    <div x-show="mode === 'upload'" x-cloak class="space-y-2">
                        <label for="signature-file-input" class="block text-xs font-medium text-md-on-surface-variant">
                            Unggah Gambar Tanda Tangan (PNG/JPG/WEBP, 354&times;236 px)
                        </label>
                        <input
                            id="signature-file-input"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            @change="handleFileSelect($event, 'signatureUpload', 'Tanda Tangan Digital')"
                            :disabled="isApplying || cropModalOpen"
                            class="hallmark-field block w-full rounded-xl p-1.5 text-xs text-md-on-surface bg-md-surface-container-lowest file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-md-primary-container file:text-md-on-primary-container hover:file:bg-md-secondary-container cursor-pointer"
                        />
                        <p x-cloak x-show="isApplying && !cropModalOpen" role="status" class="text-xs text-md-primary font-medium">
                            Menyimpan tanda tangan...
                        </p>
                    </div>

                    @error('signatureUpload')
                        <p role="alert" class="text-xs text-md-error font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($user->signature_path)
                <div class="pt-3 border-t border-md-outline-variant/70">
                    <button
                        type="button"
                        wire:click="deleteSignature"
                        wire:confirm="Hapus tanda tangan digital Anda?"
                        :disabled="isApplying || cropModalOpen"
                        class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl border border-md-error text-xs font-semibold text-md-error hover:bg-md-error-container hover:text-md-on-error-container transition-colors cursor-pointer"
                    >
                        Hapus TTD
                    </button>
                </div>
            @endif
        </section>

        {{-- KOLOM 3: Ubah Kata Sandi --}}
        <form wire:submit="updatePassword" class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 sm:p-6 space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-md-outline-variant/70">
                    <h2 class="text-sm font-semibold text-md-primary">Ubah Kata Sandi</h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">Perbarui kata sandi akun SIGMA Anda secara berkala.</p>
                </div>

                <div>
                    <label for="currentPassword" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                        Kata Sandi Saat Ini *
                    </label>
                    <input
                        id="currentPassword"
                        type="password"
                        wire:model="currentPassword"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                        @error('currentPassword') aria-invalid="true" @enderror
                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 text-md-on-surface bg-md-surface-container-lowest"
                    />
                    @error('currentPassword')
                        <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="newPassword" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                        Kata Sandi Baru * (Minimal 8 karakter)
                    </label>
                    <input
                        id="newPassword"
                        type="password"
                        wire:model="newPassword"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        @error('newPassword') aria-invalid="true" @enderror
                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 text-md-on-surface bg-md-surface-container-lowest"
                    />
                    @error('newPassword')
                        <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="newPassword_confirmation" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                        Konfirmasi Kata Sandi Baru *
                    </label>
                    <input
                        id="newPassword_confirmation"
                        type="password"
                        wire:model="newPassword_confirmation"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 text-md-on-surface bg-md-surface-container-lowest"
                    />
                </div>
            </div>

            <div class="pt-3 border-t border-md-outline-variant/70 flex justify-end">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

    {{-- Form Email Akun --}}
    <form wire:submit="updateEmail" class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 sm:p-6 space-y-4">
        <div class="pb-3 border-b border-md-outline-variant/70">
            <h2 class="text-sm font-semibold text-md-primary">Email Akun</h2>
            <p class="text-xs text-md-on-surface-variant mt-0.5">Email ini bisa digunakan untuk masuk ke akun Anda.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-xl">
            <div class="space-y-1">
                <label for="profile-email" class="block text-xs font-medium text-md-on-surface-variant">Alamat email</label>
                <input
                    id="profile-email"
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    required
                    @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 text-md-on-surface bg-md-surface-container-lowest"
                />
                @error('email')
                    <p id="profile-email-error" role="alert" class="text-xs text-md-error font-medium">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-1">
                <label for="profile-email-password" class="block text-xs font-medium text-md-on-surface-variant">Kata sandi saat ini</label>
                <input
                    id="profile-email-password"
                    type="password"
                    wire:model="emailPassword"
                    autocomplete="current-password"
                    required
                    @error('emailPassword') aria-invalid="true" aria-describedby="profile-email-password-error" @enderror
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 text-md-on-surface bg-md-surface-container-lowest"
                />
                @error('emailPassword')
                    <p id="profile-email-password-error" role="alert" class="text-xs text-md-error font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="updateEmail"
            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
        >
            Simpan Email
        </button>
    </form>

    {{-- Kartu Pengaturan Notifikasi Browser & Pengingat Background --}}
    <section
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
        class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 sm:p-6 space-y-4"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-md-outline-variant/70">
            <div>
                <h2 class="text-sm font-semibold text-md-primary">Notifikasi Browser &amp; Pengingat Background</h2>
                <p class="text-xs text-md-on-surface-variant mt-0.5 leading-relaxed">
                    Terima pengingat permohonan dana, verifikasi keuangan, laporan, dan tanda tangan digital langsung di perangkat Anda meskipun situs SIGMA sedang tidak dibuka.
                </p>
            </div>

            <div class="shrink-0">
                <template x-if="!push.supported">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-md-surface-container text-md-on-surface-variant">
                        Browser Tidak Mendukung
                    </span>
                </template>
                <template x-if="push.supported && !push.secureContext">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-md-warning-container text-md-on-warning-container">
                        Memerlukan HTTPS / Localhost
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && !push.serverEnabled">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-md-surface-container text-md-on-surface-variant">
                        Dinonaktifkan Administrator
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission === 'denied'">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-md-error-container text-md-on-error-container">
                        Izin Diblokir Browser
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && push.subscribed">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-md-tertiary-container text-md-on-tertiary-container">
                        <span aria-hidden="true" class="w-2 h-2 rounded-full bg-md-tertiary"></span>
                        <span>Aktif (<span x-text="push.subscriptionCount"></span> perangkat)</span>
                    </span>
                </template>
                <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && !push.subscribed">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-md-warning-container text-md-on-warning-container">
                        Belum Diaktifkan
                    </span>
                </template>
            </div>
        </div>

        <template x-if="push.supported && !push.secureContext">
            <div class="p-3.5 rounded-xl bg-md-warning-container text-xs text-md-on-warning-container leading-relaxed">
                Web Push Notification hanya dapat diaktifkan pada koneksi aman <strong>HTTPS</strong> atau <strong>localhost</strong>. Hubungi administrator server untuk mengaktifkan SSL/HTTPS agar pengingat background berjalan.
            </div>
        </template>

        <template x-if="push.supported && push.secureContext && push.permission === 'denied'">
            <div class="p-3.5 rounded-xl bg-md-error-container text-xs text-md-on-error-container leading-relaxed">
                Izin notifikasi saat ini diblokir oleh browser Anda. Klik ikon <strong>Gembok / Pengaturan Situs</strong> di bilah alamat browser, ubah <strong>Notifikasi</strong> menjadi <strong>Izinkan (Allow)</strong>, lalu muat ulang halaman.
            </div>
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-md-on-surface-variant">
                <template x-if="push.subscribed">
                    <span>Perangkat ini terdaftar dan siap menerima pengingat background secara otomatis.</span>
                </template>
                <template x-if="!push.subscribed && push.subscriptionCount > 0">
                    <span>Perangkat ini belum aktif (ada <strong class="text-md-on-surface" x-text="push.subscriptionCount"></strong> perangkat lain yang terdaftar). Aktifkan di sini jika ingin menerima notifikasi di perangkat ini.</span>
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
                        class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Aktifkan Notifikasi
                    </button>
                </template>

                <template x-if="push.subscribed">
                    <button
                        type="button"
                        @click="window.SigmaPush?.disable()"
                        :disabled="push.busy"
                        class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Nonaktifkan di Perangkat Ini
                    </button>
                </template>

                <button
                    type="button"
                    @click="window.SigmaPush?.sendTest()"
                    :disabled="push.busy || !push.supported || !push.secureContext || push.permission === 'denied' || !push.subscribed"
                    class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl bg-md-tertiary-container hover:bg-md-tertiary text-md-on-tertiary-container hover:text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Kirim Tes Notifikasi
                </button>
            </div>
        </div>
    </section>

    {{-- Modal Pangkas Gambar Otomatis (1:1 untuk Foto Profil, 354 x 236 px untuk Tanda Tangan) --}}
    <div
        x-show="cropModalOpen"
        @keydown.escape="cancelCrop()"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-md-scrim p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Pangkas Gambar"
    >
        <div class="bg-md-surface-container-lowest rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-lg border border-md-outline-variant space-y-4">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-md-outline-variant/70">
                <div>
                    <h3 class="text-sm font-bold text-md-primary" x-text="cropTitle"></h3>
                    <p class="text-xs text-md-on-surface-variant mt-0.5" x-text="cropNotice"></p>
                </div>
                <button
                    type="button"
                    @click="cancelCrop()"
                    :disabled="isApplying"
                    class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low cursor-pointer shrink-0"
                    aria-label="Tutup modal pangkas"
                >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col items-center space-y-3">
                <div class="relative rounded-xl overflow-hidden border-2 border-md-primary select-none touch-none bg-md-surface-container-lowest w-full flex justify-center">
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
                <p class="text-xs text-md-on-surface-variant text-center">
                    Geser gambar di dalam kotak pangkas untuk mengatur posisi, dan atur skala zoom di bawah.
                </p>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs text-md-on-surface-variant font-medium">
                    <span>Perbesar / Perkecil (Zoom)</span>
                    <span class="font-mono text-md-on-surface tabular-nums" x-text="zoom.toFixed(2) + 'x'"></span>
                </div>
                <input
                    type="range"
                    :min="minZoom"
                    :max="maxZoom"
                    step="0.02"
                    x-model.number="zoom"
                    @input="onZoomChange()"
                    class="w-full accent-md-primary"
                />
            </div>

            <div class="flex items-center justify-between gap-2 pt-3 border-t border-md-outline-variant/70 flex-wrap">
                <button
                    type="button"
                    @click="resetView()"
                    class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low cursor-pointer"
                >
                    Reset Posisi
                </button>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="cancelCrop()"
                        :disabled="isApplying"
                        class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="applyCrop()"
                        :disabled="isApplying"
                        class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        <span x-show="!isApplying" x-text="cropApplyLabel"></span>
                        <span x-show="isApplying" x-text="targetField === 'signatureUpload' ? 'Menyimpan...' : 'Mengunggah...'"></span>
                    </button>
                </div>
            </div>
            <p x-show="cropError" x-text="cropError" role="alert" class="text-xs text-md-error font-medium"></p>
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

        function signatureDrawPad(wire) {
            return {
                mode: 'draw',
                penColor: '#0F172A',
                lineWidth: 5,
                drawing: false,
                hasStroke: false,
                savingPad: false,
                lastPoint: null,
                midPoint: null,

                getPoint(e) {
                    const canvas = this.$refs.padCanvas;
                    const rect = canvas.getBoundingClientRect();
                    return {
                        x: (e.clientX - rect.left) * (canvas.width / rect.width),
                        y: (e.clientY - rect.top) * (canvas.height / rect.height),
                    };
                },

                startStroke(e) {
                    const canvas = this.$refs.padCanvas;
                    if (!canvas) return;
                    canvas.setPointerCapture?.(e.pointerId);
                    this.drawing = true;
                    const pt = this.getPoint(e);
                    this.lastPoint = pt;
                    this.midPoint = pt;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = this.penColor;
                    ctx.beginPath();
                    ctx.arc(pt.x, pt.y, this.lineWidth / 2, 0, Math.PI * 2);
                    ctx.fill();
                    this.hasStroke = true;
                },

                moveStroke(e) {
                    if (!this.drawing) return;
                    const canvas = this.$refs.padCanvas;
                    const ctx = canvas.getContext('2d');
                    const pt = this.getPoint(e);
                    const nextMid = {
                        x: (this.lastPoint.x + pt.x) / 2,
                        y: (this.lastPoint.y + pt.y) / 2,
                    };
                    ctx.strokeStyle = this.penColor;
                    ctx.lineWidth = this.lineWidth;
                    ctx.lineCap = 'round';
                    ctx.lineJoin = 'round';
                    ctx.beginPath();
                    ctx.moveTo(this.midPoint.x, this.midPoint.y);
                    ctx.quadraticCurveTo(this.lastPoint.x, this.lastPoint.y, nextMid.x, nextMid.y);
                    ctx.stroke();
                    this.lastPoint = pt;
                    this.midPoint = nextMid;
                    this.hasStroke = true;
                },

                endStroke(e) {
                    if (!this.drawing) return;
                    this.drawing = false;
                    this.$refs.padCanvas?.releasePointerCapture?.(e.pointerId);
                    this.lastPoint = null;
                    this.midPoint = null;
                },

                clearPad() {
                    const canvas = this.$refs.padCanvas;
                    if (!canvas) return;
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    this.hasStroke = false;
                },

                async savePad() {
                    const canvas = this.$refs.padCanvas;
                    if (!canvas || !this.hasStroke || this.savingPad) return;
                    this.savingPad = true;
                    try {
                        const exportCanvas = document.createElement('canvas');
                        exportCanvas.width = 354;
                        exportCanvas.height = 236;
                        const ctx = exportCanvas.getContext('2d');
                        ctx.clearRect(0, 0, 354, 236);
                        ctx.drawImage(canvas, 0, 0, 354, 236);
                        const dataUrl = exportCanvas.toDataURL('image/png');
                        await wire.saveDrawnSignature(dataUrl);
                        this.clearPad();
                    } finally {
                        this.savingPad = false;
                    }
                }
            };
        }
    </script>
</div>
