@if ($pendingSignatureApprovals->isNotEmpty())
    <div class="bg-amber-50/90 rounded-2xl border-2 border-amber-300 p-4 sm:p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-amber-200/80">
            <div class="flex items-start gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-200 text-amber-950 flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-amber-950 uppercase tracking-wider">
                        Konfirmasi Persetujuan &amp; Tanda Tangan Digital
                    </h2>
                    <p class="text-[11px] text-amber-950 mt-0.5">
                        Alur dokumen tetap berjalan, tetapi pejabat berwenang di bawah ini perlu menyetujui dan mengonfirmasi tanda tangan digital agar tampil resmi di cetak PDF.
                    </p>
                </div>
            </div>
        </div>

        @include('livewire.partials.approval-read-carefully-warning', [
            'title' => 'Perhatian Sebelum Konfirmasi Tanda Tangan',
            'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh isi pengajuan, nominal, serta kelengkapan berkas dengan teliti sebelum menyetujui dan membubuhkan tanda tangan digital.',
        ])

        <div class="space-y-2.5">
            @foreach ($pendingSignatureApprovals as $sigItem)
                @php
                    $sigApproval = $sigItem['approval'];
                    $sigDocType = $sigItem['doc_type'] ?? 'permohonan';
                    $rejectDecision = $sigDocType === 'ump' ? 'batal' : 'tolak';
                    $rejectLabel = $sigDocType === 'ump' ? 'Batalkan (Void)' : 'Tolak';
                @endphp
                <div
                    wire:key="pending-sig-{{ $sigApproval->id }}"
                    class="p-3.5 rounded-xl bg-white border border-amber-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3"
                >
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-950">
                                {{ $sigItem['tahap_label'] }}
                            </span>
                            <span class="text-xs font-bold text-slate-900">
                                Menunggu TTD: {{ $sigItem['expected_name'] }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-700">
                            Diproses sementara oleh {{ $sigItem['proxy_role'] ?? 'Perwakilan' }} ({{ $sigItem['proxy_name'] }})
                            @if ($sigApproval->signed_at)
                                pada {{ $sigApproval->signed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @endif
                        </p>
                        @if ($sigItem['can_confirm'] && ! ($sigItem['can_reject_or_revise'] ?? false) && ! empty($sigItem['rejection_blocked_reason']))
                            <p class="text-[11px] text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 mt-1">
                                {{ $sigItem['rejection_blocked_reason'] }}
                            </p>
                        @endif
                    </div>

                    @if ($sigItem['can_confirm'])
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if (auth()->user()?->hasDigitalSignature())
                                <div class="w-[60px] h-[40px] rounded-lg border border-slate-200 bg-slate-50 p-1 flex items-center justify-center shrink-0">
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
                                    class="min-h-[44px] px-4 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer disabled:opacity-60 inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E60D5] focus-visible:ring-offset-2"
                                >
                                    <span wire:loading.remove wire:target="confirmPendingSignature({{ $sigApproval->id }})">Setujui &amp; Bubuhkan TTD</span>
                                    <span wire:loading wire:target="confirmPendingSignature({{ $sigApproval->id }})">Memproses...</span>
                                </button>
                            @else
                                <span class="text-[11px] font-medium text-amber-900">TTD (354&times;236 px) di Profil belum diisi</span>
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    class="min-h-[44px] px-4 py-2 rounded-full bg-amber-800 hover:bg-amber-900 text-white text-xs font-semibold shadow-xs transition-colors inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-800 focus-visible:ring-offset-2"
                                >
                                    Unggah TTD di Profil
                                </a>
                            @endif

                            @if (! empty($sigItem['can_reject_or_revise']))
                                <button
                                    type="button"
                                    wire:click="openPendingSigActionModal({{ $sigApproval->id }}, 'perlu_perbaikan')"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] px-4 py-2 rounded-full border border-amber-700 bg-white hover:bg-amber-50 text-amber-900 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-2"
                                >
                                    Minta Perbaikan
                                </button>
                                <button
                                    type="button"
                                    wire:click="openPendingSigActionModal({{ $sigApproval->id }}, '{{ $rejectDecision }}')"
                                    wire:loading.attr="disabled"
                                    class="min-h-[44px] px-4 py-2 rounded-full border border-rose-700 bg-white hover:bg-rose-50 text-rose-800 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-700 focus-visible:ring-offset-2"
                                >
                                    {{ $rejectLabel }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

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
                ? 'bg-amber-800 hover:bg-amber-900 focus-visible:ring-amber-800'
                : 'bg-rose-700 hover:bg-rose-800 focus-visible:ring-rose-700';
        @endphp
        <div
            x-data
            x-on:keydown.escape.window="$wire.closePendingSigActionModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pending-sig-action-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
        >
            <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 sm:p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h3 id="pending-sig-action-title" class="text-sm font-bold text-slate-900">
                            {{ $modalTitle }}
                        </h3>
                        @if (! empty($pendingSigActionTahapLabel))
                            <p class="text-xs text-slate-600 mt-0.5">
                                Konfirmasi TTD tahap: {{ $pendingSigActionTahapLabel }}
                            </p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closePendingSigActionModal"
                        aria-label="Tutup modal konfirmasi"
                        class="min-h-[44px] min-w-[44px] -mr-2 -mt-2 rounded-full text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-600"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitPendingSigAction" class="space-y-4">
                    <div>
                        <label for="pendingSigActionNotes" class="block text-xs font-semibold text-slate-800 mb-1.5">
                            Alasan Penolakan / Perbaikan (Wajib)
                        </label>
                        <textarea
                            id="pendingSigActionNotes"
                            wire:model="pendingSigActionNotes"
                            rows="3"
                            placeholder="Tuliskan alasan secara jelas (minimal 5 karakter)..."
                            class="w-full rounded-xl border border-slate-300 text-xs text-slate-900 p-3 bg-white focus:border-[#1E60D5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E60D5] @error('pendingSigActionNotes') border-rose-600 @enderror"
                        ></textarea>
                        @error('pendingSigActionNotes')
                            <p class="text-xs font-medium text-rose-700 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                        <button
                            type="button"
                            wire:click="closePendingSigActionModal"
                            class="min-h-[44px] px-4 py-2 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-600 focus-visible:ring-offset-2"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitPendingSigAction"
                            class="min-h-[44px] px-5 py-2 rounded-full text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer disabled:opacity-60 inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $submitButtonClass }}"
                        >
                            <span wire:loading.remove wire:target="submitPendingSigAction">{{ $submitButtonText }}</span>
                            <span wire:loading wire:target="submitPendingSigAction">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
