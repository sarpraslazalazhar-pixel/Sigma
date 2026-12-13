@if ($pendingSignatureApprovals->isNotEmpty())
    <section aria-labelledby="pending-sig-heading" class="bg-md-warning-container/65 rounded-2xl border border-md-warning-outline p-4 sm:p-5 space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2.5 border-b border-md-warning-outline/40">
            <div class="flex items-start gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-md-warning text-md-on-warning flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </span>
                <div>
                    <h2 id="pending-sig-heading" class="text-sm font-semibold text-md-on-warning-container">
                        Konfirmasi Persetujuan &amp; Tanda Tangan Digital
                    </h2>
                    <p class="text-xs text-md-on-warning-container mt-0.5">
                        Alur dokumen tetap berjalan, tetapi pejabat berwenang di bawah ini perlu menyetujui dan mengonfirmasi tanda tangan digital agar tampil resmi di cetak PDF.
                    </p>
                </div>
            </div>
        </div>

        @include('livewire.partials.approval-read-carefully-warning', [
            'title' => 'Perhatian Sebelum Konfirmasi Tanda Tangan',
            'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh isi pengajuan, nominal, serta kelengkapan berkas dengan teliti sebelum menyetujui dan membubuhkan tanda tangan digital.',
        ])

        <div class="divide-y divide-md-outline-variant/70 rounded-xl bg-md-surface-container-lowest border border-md-outline-variant/80">
            @foreach ($pendingSignatureApprovals as $sigItem)
                @php
                    $sigApproval = $sigItem['approval'];
                    $sigDocType = $sigItem['doc_type'] ?? 'permohonan';
                    $rejectDecision = $sigDocType === 'ump' ? 'batal' : 'tolak';
                    $rejectLabel = $sigDocType === 'ump' ? 'Batalkan (Void)' : 'Tolak';
                @endphp
                <div
                    wire:key="pending-sig-{{ $sigApproval->id }}"
                    class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3"
                >
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-sm text-[11px] font-semibold bg-md-warning-container text-md-on-warning-container">
                                {{ $sigItem['tahap_label'] }}
                            </span>
                            <span class="text-xs font-semibold text-md-on-surface">
                                Menunggu TTD: {{ $sigItem['expected_name'] }}
                            </span>
                        </div>
                        <p class="text-xs text-md-on-surface-variant">
                            Diproses sementara oleh {{ $sigItem['proxy_role'] ?? 'Perwakilan' }} ({{ $sigItem['proxy_name'] }})
                            @if ($sigApproval->signed_at)
                                pada {{ $sigApproval->signed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @endif
                        </p>
                        @if ($sigItem['can_confirm'] && ! ($sigItem['can_reject_or_revise'] ?? false) && ! empty($sigItem['rejection_blocked_reason']))
                            <p class="text-xs text-md-on-surface-variant bg-md-surface-container-low rounded-lg px-2.5 py-1.5 mt-1">
                                {{ $sigItem['rejection_blocked_reason'] }}
                            </p>
                        @endif
                    </div>

                    @if ($sigItem['can_confirm'])
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if (auth()->user()?->hasDigitalSignature())
                                <div class="w-[60px] h-[40px] rounded-lg border border-md-outline-variant bg-md-surface-container-low p-1 flex items-center justify-center shrink-0">
                                    <img
                                        src="{{ auth()->user()->signatureUrl() }}"
                                        alt="Tanda tangan Anda"
                                        class="w-full h-full object-contain"
                                    >
                                </div>
                                <button
                                    type="button"
                                    wire:click="confirmPendingSignature({{ $sigApproval->id }})"
                                    wire:confirm="Peringatan: Pastikan Anda telah membaca dan memeriksa seluruh rincian serta nominal dokumen dengan teliti sebelum menyetujui dan membubuhkan tanda tangan digital. Lanjutkan?"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmPendingSignature({{ $sigApproval->id }})"
                                    class="hallmark-control min-h-[44px] px-4 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap"
                                >
                                    <span wire:loading.remove wire:target="confirmPendingSignature({{ $sigApproval->id }})">Setujui &amp; Bubuhkan TTD</span>
                                    <span wire:loading wire:target="confirmPendingSignature({{ $sigApproval->id }})">Memproses…</span>
                                </button>
                            @else
                                <span class="text-xs font-medium text-md-on-warning-container">TTD (354&times;236 px) di Profil belum diisi</span>
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    class="hallmark-control min-h-[44px] px-4 py-2 rounded-full bg-md-warning hover:bg-md-warning-hover text-md-on-warning text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap"
                                >
                                    Unggah TTD di Profil
                                </a>
                            @endif

                            @if (! empty($sigItem['can_reject_or_revise']))
                                <button
                                    type="button"
                                    wire:click="openPendingSigActionModal({{ $sigApproval->id }}, 'perlu_perbaikan')"
                                    wire:loading.attr="disabled"
                                    class="hallmark-control min-h-[44px] px-4 py-2 rounded-lg border border-md-warning-outline bg-md-surface-container-lowest hover:bg-md-warning-container text-md-on-warning-container text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    Minta Perbaikan
                                </button>
                                <button
                                    type="button"
                                    wire:click="openPendingSigActionModal({{ $sigApproval->id }}, '{{ $rejectDecision }}')"
                                    wire:loading.attr="disabled"
                                    class="hallmark-control min-h-[44px] px-4 py-2 rounded-lg border border-md-error bg-md-surface-container-lowest hover:bg-md-error-container/50 text-md-error text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    {{ $rejectLabel }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    @if ($showPendingSigActionModal ?? false)
        @php
            $isRevisionAction = ($pendingSigActionType ?? '') === 'perlu_perbaikan';
            $isCancelAction = ($pendingSigActionType ?? '') === 'batal';
            $modalTitle = $isRevisionAction
                ? 'Minta Perbaikan Dokumen'
                : ($isCancelAction ? 'Batalkan Dokumen (Void)' : 'Tolak Dokumen');
            $submitButtonText = $isRevisionAction
                ? 'Kirim Permintaan Perbaikan'
                : ($isCancelAction ? 'Konfirmasi Pembatalan' : 'Konfirmasi Penolakan');
            $submitButtonClass = $isRevisionAction
                ? 'bg-md-warning hover:bg-md-warning-hover text-md-on-warning'
                : 'bg-md-error hover:bg-md-error-hover text-md-on-error';
        @endphp
        <div
            x-data
            x-on:keydown.escape.window="$wire.closePendingSigActionModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pending-sig-action-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant max-w-md w-full p-5 sm:p-6 shadow-lg space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-md-outline-variant/80">
                    <div>
                        <h3 id="pending-sig-action-title" class="text-sm font-bold text-md-primary">
                            {{ $modalTitle }}
                        </h3>
                        @if (! empty($pendingSigActionTahapLabel))
                            <p class="text-xs text-md-on-surface-variant mt-0.5">
                                Konfirmasi TTD tahap: {{ $pendingSigActionTahapLabel }}
                            </p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closePendingSigActionModal"
                        aria-label="Tutup modal konfirmasi"
                        class="hallmark-control min-h-[44px] min-w-[44px] -mr-2 -mt-2 rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container flex items-center justify-center transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitPendingSigAction" class="space-y-4">
                    <div>
                        <label for="pendingSigActionNotes" class="block text-xs font-semibold text-md-on-surface mb-1.5">
                            Alasan Penolakan / Perbaikan (Wajib)
                        </label>
                        <textarea
                            id="pendingSigActionNotes"
                            wire:model="pendingSigActionNotes"
                            rows="3"
                            aria-invalid="{{ $errors->has('pendingSigActionNotes') ? 'true' : 'false' }}"
                            placeholder="Tuliskan alasan secara jelas (minimal 5 karakter)…"
                            class="hallmark-field w-full rounded-xl bg-md-surface-container-lowest text-sm text-md-on-surface p-3"
                        ></textarea>
                        @error('pendingSigActionNotes')
                            <p role="alert" class="text-xs font-medium text-md-error mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/80 flex flex-wrap items-center justify-end gap-2">
                        <button
                            type="button"
                            wire:click="closePendingSigActionModal"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-lg border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitPendingSigAction"
                            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap {{ $submitButtonClass }}"
                        >
                            <span wire:loading.remove wire:target="submitPendingSigAction">{{ $submitButtonText }}</span>
                            <span wire:loading wire:target="submitPendingSigAction">Memproses…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
