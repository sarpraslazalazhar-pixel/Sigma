@if ($pendingSignatureApprovals->isNotEmpty())
    <div class="bg-amber-50/90 rounded-2xl border-2 border-amber-300 p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-amber-200/80">
            <div class="flex items-start gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-200 text-amber-900 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-amber-950 uppercase tracking-wider">
                        Konfirmasi Tanda Tangan Digital (Disetujui / Diajukan via TU)
                    </h2>
                    <p class="text-[11px] text-amber-900 mt-0.5">
                        Alur tetap berjalan, namun pejabat berwenang di bawah ini perlu mengonfirmasi tanda tangan digital agar tampil resmi di cetak PDF.
                    </p>
                </div>
            </div>
        </div>

        @include('livewire.partials.approval-read-carefully-warning', [
            'title' => 'Perhatian Sebelum Konfirmasi Tanda Tangan',
            'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh isi pengajuan, nominal, serta kelengkapan berkas dengan teliti sebelum membubuhkan tanda tangan digital.',
        ])

        <div class="space-y-2.5">
            @foreach ($pendingSignatureApprovals as $sigItem)
                @php
                    $sigApproval = $sigItem['approval'];
                @endphp
                <div
                    wire:key="pending-sig-{{ $sigApproval->id }}"
                    class="p-3.5 rounded-xl bg-white border border-amber-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                >
                    <div class="space-y-0.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900">
                                {{ $sigItem['tahap_label'] }}
                            </span>
                            <span class="text-xs font-bold text-slate-900">
                                Menunggu TTD: {{ $sigItem['expected_name'] }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Diproses sementara melalui TU ({{ $sigItem['proxy_name'] }})
                            @if ($sigApproval->signed_at)
                                pada {{ $sigApproval->signed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @endif
                        </p>
                    </div>

                    @if ($sigItem['can_confirm'])
                        @if (auth()->user()?->hasDigitalSignature())
                            <div class="flex items-center gap-2.5 shrink-0">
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
                                    wire:confirm="Peringatan: Pastikan Anda telah membaca dan memeriksa seluruh rincian serta nominal dokumen dengan teliti sebelum membubuhkan tanda tangan digital. Lanjutkan?"
                                    wire:loading.attr="disabled"
                                    class="min-h-[40px] px-4 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                >
                                    Konfirmasi &amp; Bubuhkan TTD
                                </button>
                            </div>
                        @else
                            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                                <span class="text-[11px] font-medium text-amber-800">TTD (354&times;236 px) di Profil belum diisi</span>
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    class="min-h-[40px] px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs transition-colors inline-flex items-center gap-1.5"
                                >
                                    Unggah TTD di Profil
                                </a>
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
