@php
    $user = auth()->user();
    $verified = $document->verifikasi_keuangan_at !== null;
    $note = $document->verifikasi_keuangan_catatan;
    $latestRevision = $document->approvals->where('keputusan', 'perlu_perbaikan')->sortByDesc('id')->first();
    $returnedByVerification = $document->status === 'perlu_perbaikan'
        && ! $verified
        && $note !== null
        && $latestRevision?->tahap !== 'revisi';
    $isWaitingVerification = $document->status === 'ttd_manager_keuangan' && ! $verified;
    $canOpenVerification = $user && $user->can('verifikasi-keuangan');
@endphp

@if ($isWaitingVerification || $verified || $returnedByVerification)
    <section
        aria-labelledby="kelengkapan-judul"
        class="rounded-2xl border p-4 sm:p-5 space-y-3 {{ $verified ? 'border-md-tertiary/40 bg-md-tertiary-container/45' : ($returnedByVerification ? 'border-md-warning-outline bg-md-warning-container/60' : 'border-md-outline-variant bg-md-surface-container/60') }}"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-1">
                <h2 id="kelengkapan-judul" class="text-xs font-semibold text-md-primary">
                    Verifikasi Keuangan
                </h2>
                @if ($verified)
                    <p class="text-sm font-semibold text-md-tertiary">
                        Terverifikasi{{ $document->verifikator?->name ? ' oleh '.$document->verifikator->name : '' }}
                        @if ($document->verifikasi_keuangan_at)
                            <span class="ml-1.5 font-normal text-xs text-md-on-surface-variant tabular-nums">
                                ({{ $document->verifikasi_keuangan_at->format('d/m/Y H:i') }})
                            </span>
                        @endif
                    </p>
                @elseif ($returnedByVerification)
                    <p class="text-sm font-semibold text-md-on-warning-container">
                        Dikembalikan Verifikasi Keuangan untuk Perbaikan{{ $document->verifikator?->name ? ' ('.$document->verifikator->name.')' : '' }}
                    </p>
                @else
                    <p class="text-sm font-semibold text-md-primary">
                        Menunggu Verifikasi Keuangan
                    </p>
                    <p class="text-xs text-md-on-surface-variant">
                        Kelengkapan rincian dan bukti transaksi harus lolos Verifikasi Keuangan sebelum persetujuan Manager Keuangan.
                    </p>
                @endif
            </div>

            @if ($isWaitingVerification && $canOpenVerification)
                <a
                    href="{{ route('keuangan.verifikasi', ['tab' => 'laporan', 'focus' => $document->id]) }}"
                    wire:navigate
                    class="hallmark-control inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full bg-md-primary px-5 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors whitespace-nowrap"
                >
                    Buka Verifikasi Keuangan
                </a>
            @endif
        </div>

        @if ($note !== null && ($verified || $returnedByVerification))
            <p class="whitespace-pre-wrap break-words rounded-xl bg-md-surface-container-lowest px-3.5 py-2.5 text-xs text-md-on-surface">{{ $note }}</p>
        @endif
    </section>
@endif
