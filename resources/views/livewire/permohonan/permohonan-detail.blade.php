<div class="space-y-6">
    {{-- Top Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-2.5 min-w-0">
            <a
                href="{{ route('permohonan.index') }}"
                wire:navigate
                class="min-h-[44px] min-w-[44px] -ml-1 flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors shrink-0"
                title="Kembali ke daftar permohonan"
                aria-label="Kembali ke daftar permohonan"
            >
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-md-on-surface tracking-tight font-mono">
                        {{ $permohonan->no_pengajuan ?: 'DRAFT PERMOHONAN' }}
                    </h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $statusBadge['class'] }}">
                        {{ $statusBadge['label'] }}
                    </span>
                    @if (($permohonanHistory['revision_count'] ?? 0) > 0)
                        <a
                            href="#riwayat-permohonan"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-md-warning-container text-md-on-warning-container border border-md-warning-outline hover:bg-md-warning-container/80 transition-colors"
                        >
                            Pernah Direvisi ({{ $permohonanHistory['revision_count'] }}x)
                        </a>
                    @endif
                </div>
                <p class="text-xs text-md-on-surface-variant mt-1">
                    Diajukan oleh <span class="font-semibold text-md-on-surface">{{ $permohonan->user?->name ?? '-' }}</span>
                    @if ($permohonan->pengusul && $permohonan->pengusul_id !== $permohonan->user_id)
                        &bull; Diusulkan oleh <span class="font-semibold text-md-on-surface">{{ $permohonan->pengusul->name }}</span>
                    @endif
                    pada {{ $permohonan->submitted_at ? $permohonan->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : ($permohonan->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB') }}
                </p>
            </div>
        </div>

        {{-- Action Buttons Header --}}
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            {{-- Tombol Cetak PDF --}}
            <a
                href="{{ route('permohonan.cetak-pdf', $permohonan->id) }}"
                target="_blank"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-md-on-surface-variant" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak PDF</span>
            </a>

            @if ($this->canEdit)
                <a
                    href="{{ route('permohonan.edit', $permohonan->id) }}"
                    wire:navigate
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 text-md-on-surface-variant" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Permohonan</span>
                </a>
            @endif

            @if ($this->canChangePemohon)
                <button
                    type="button"
                    wire:click="openChangePemohonModal"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-warning-outline bg-md-warning-container text-xs font-semibold text-md-on-warning-container hover:bg-md-warning-container/80 transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <svg class="w-4 h-4 text-md-warning" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Alih Pejabat Pemohon</span>
                </button>
            @endif

            {{-- Resubmit jika Draft / Perlu Perbaikan --}}
            @if ($canResubmit)
                <button
                    type="button"
                    wire:click="submitPermohonan"
                    wire:loading.attr="disabled"
                    class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer m3-press inline-flex items-center gap-2 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="submitPermohonan">Ajukan Permohonan</span>
                    <span wire:loading.inline-flex wire:target="submitPermohonan" class="items-center gap-1.5">
                        <svg class="animate-spin w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memproses...</span>
                    </span>
                </button>
            @endif

            {{-- Tombol Batal Pengaju --}}
            @if ($canCancel)
                <button
                    type="button"
                    wire:click="openAction('batal')"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-error/35 bg-md-surface-container-lowest text-xs font-semibold text-md-error hover:bg-md-error-container/50 transition-colors cursor-pointer"
                >
                    Void Pengajuan
                </button>
            @endif
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="p-3.5 rounded-xl bg-md-tertiary-container border border-md-tertiary/25 text-md-on-tertiary-container text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-md-tertiary" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-3.5 rounded-xl bg-md-error-container/80 border border-md-error/30 text-md-on-error-container text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-md-error" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 110 18A9 9 0 0112 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- OVER BUDGET ALERT BANNER --}}
    @if ($permohonan->catatan_over)
        <div class="p-4 rounded-2xl bg-md-warning-container/75 border border-md-warning-outline text-md-on-warning-container text-xs space-y-1.5">
            <div class="flex items-center gap-2 font-bold">
                <svg class="w-4 h-4 text-md-warning shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Dokumen Berstatus Over Budget</span>
            </div>
            <p class="font-medium pl-6">
                Catatan Alasan: "{{ $permohonan->catatan_over }}"
            </p>
        </div>
    @endif

    {{-- PRIORITAS AKSI ATAS: PENETAPAN POS ANGGARAN (KHUSUS TU / ADMIN TAHAP MENUNGGU_TU) --}}
    @if ($permohonan->status === 'menunggu_tu' && $canAssignBudget)
        <div id="panel-penetapan-tu" class="bg-md-surface-container-lowest rounded-2xl border-2 border-md-warning-outline p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-md-outline-variant/60">
                <div>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Penetapan Pos Anggaran (Petugas TU)
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Tetapkan mata anggaran (leaf aktif) untuk pengajuan ini sebelum diteruskan ke rantai persetujuan berjenjang.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold bg-md-warning-container text-md-on-warning-container border border-md-warning-outline shrink-0">
                    Menunggu Pos Anggaran TU
                </span>
            </div>

            @if (trim((string) $permohonan->program) !== '' && $permohonan->program !== $permohonan->nama_kegiatan)
                <div class="rounded-xl border border-md-primary-container bg-md-primary-container/35 px-3.5 py-2.5 text-xs text-md-on-surface flex items-start gap-2">
                    <svg class="w-4 h-4 text-md-primary shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>
                        <strong class="font-semibold">Saran Pos / Program dari Pengaju:</strong>
                        {{ $permohonan->program }}
                    </span>
                </div>
            @endif

            <div class="space-y-3">
                <div>
                    <label for="tuKodeAnggaranId" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Pilih Pos Anggaran Aktif *
                    </label>
                    <x-searchable-select
                        wire:model.live="tuKodeAnggaranId"
                        :options="$tuKodeAnggaranOptions"
                        placeholder="Pilih Pos Anggaran Aktif..."
                        search-placeholder="Ketik kode atau nama pos anggaran..."
                        :nullable="false"
                    />
                    @error('tuKodeAnggaranId')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if ($tuBudgetInfo)
                    <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant/70 bg-md-surface-container-low rounded-xl border border-md-outline-variant/80 text-xs overflow-hidden">
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Plafon Disahkan</span>
                            <span class="font-mono font-bold text-md-on-surface tabular-nums block mt-0.5">
                                Rp {{ number_format($tuBudgetInfo['plafon'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Dana Terikat</span>
                            <span class="font-mono font-bold text-md-warning tabular-nums block mt-0.5">
                                Rp {{ number_format($tuBudgetInfo['dana_terikat'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Realisasi</span>
                            <span class="font-mono font-bold text-md-primary tabular-nums block mt-0.5">
                                Rp {{ number_format($tuBudgetInfo['realisasi'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Sisa Tersedia</span>
                            <span class="font-mono font-bold {{ ($tuBudgetInfo['sisa_tersedia'] ?? 0) <= 0 ? 'text-md-error' : 'text-md-tertiary' }} tabular-nums text-sm block mt-0.5">
                                Rp {{ number_format($tuBudgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if ($tuIsOverBudget)
                        <div class="p-3.5 rounded-xl bg-md-warning-container/75 border border-md-warning-outline text-md-on-warning-container text-xs space-y-2">
                            <p class="font-bold">
                                Perhatian: Total permohonan (Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}) melebihi Sisa Anggaran Tersedia (Rp {{ number_format($tuBudgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}).
                            </p>
                            <div>
                                <label for="tuCatatanOver" class="block font-semibold text-md-on-warning-container mb-1">
                                    Catatan Justifikasi Over Budget * (Minimal 10 karakter)
                                </label>
                                <textarea
                                    id="tuCatatanOver"
                                    wire:model="tuCatatanOver"
                                    rows="2"
                                    placeholder="Tuliskan justifikasi over budget untuk pertimbangan pemeriksa & Keuangan..."
                                    class="hallmark-field min-h-[72px] py-2 border-md-warning-outline @error('tuCatatanOver') border-md-error @enderror"
                                ></textarea>
                                @error('tuCatatanOver')
                                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                @endif

                <div class="pt-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-md-outline-variant/60">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="openAction('perbaikan')"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-md-warning-outline bg-md-warning-container/60 text-xs font-semibold text-md-on-warning-container hover:bg-md-warning-container transition-colors cursor-pointer"
                        >
                            Minta Perbaikan
                        </button>
                        <button
                            type="button"
                            wire:click="openAction('batal')"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-md-error/35 bg-md-surface-container-lowest text-xs font-semibold text-md-error hover:bg-md-error-container/50 transition-colors cursor-pointer"
                        >
                            Batalkan
                        </button>
                    </div>
                    <button
                        type="button"
                        wire:click="submitTuBudgetAssignment"
                        wire:loading.attr="disabled"
                        class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Tetapkan Pos Anggaran &amp; Teruskan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- RINGKASAN CEPAT DOKUMEN (Unified Hairline Strip) --}}
    <dl class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-md-outline-variant/75 text-xs overflow-hidden">
        <div class="p-4">
            <dt class="text-[11px] text-md-on-surface-variant">Total Diajukan</dt>
            <dd class="font-mono font-bold text-md-on-surface text-sm sm:text-base tabular-nums mt-1">
                Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
            </dd>
        </div>
        <div class="p-4">
            <dt class="text-[11px] text-md-on-surface-variant">Disetujui Keuangan</dt>
            <dd class="font-mono font-bold text-md-tertiary text-sm sm:text-base tabular-nums mt-1">
                {{ $permohonan->total_disetujui !== null ? 'Rp ' . number_format($permohonan->total_disetujui, 0, ',', '.') : 'Menunggu Keputusan' }}
            </dd>
        </div>
        <div class="p-4">
            <dt class="text-[11px] text-md-on-surface-variant">Pos Anggaran</dt>
            <dd class="font-semibold text-md-primary text-xs sm:text-sm truncate mt-1" title="{{ $permohonan->kodeAnggaran ? ($permohonan->kodeAnggaran->kode . ' - ' . $permohonan->kodeAnggaran->nama) : 'Belum ditetapkan TU' }}">
                {{ $permohonan->kodeAnggaran ? ($permohonan->kodeAnggaran->kode . ' - ' . $permohonan->kodeAnggaran->nama) : 'Belum ditetapkan TU' }}
            </dd>
        </div>
        <div class="p-4">
            <dt class="text-[11px] text-md-on-surface-variant">Status PPD / TTD</dt>
            <dd class="font-semibold text-md-on-surface text-xs sm:text-sm truncate mt-1">
                @if ($permohonan->pencairan)
                    <span class="font-mono">{{ $permohonan->pencairan->no_ppd }}</span>
                @elseif ($pendingSignatureApprovals->isNotEmpty())
                    {{ $pendingSignatureApprovals->count() }} TTD Menunggu Konfirmasi
                @else
                    {{ $statusBadge['label'] }}
                @endif
            </dd>
        </div>
    </dl>

    {{-- SECTION 1: METADATA UTAMA --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Rincian Dokumen Permohonan
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Nama Kegiatan / Keperluan</span>
                <span class="font-bold text-md-on-surface text-sm block mt-0.5">
                    {{ $permohonan->nama_kegiatan }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Program</span>
                <span class="font-semibold text-md-on-surface block mt-0.5">
                    {{ $permohonan->kodeAnggaran?->nama ?? $permohonan->program }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Unit / Divisi</span>
                <span class="font-semibold text-md-on-surface block mt-0.5">
                    {{ $permohonan->unit?->nama_lengkap ?? '-' }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Sumber Dana</span>
                <span class="font-semibold text-md-on-surface block mt-0.5">
                    {{ $permohonan->sumberDana?->nama ?? '-' }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Mata Anggaran</span>
                <span class="font-mono font-semibold {{ $permohonan->kodeAnggaran ? 'text-md-on-surface' : 'text-md-warning font-sans' }} block mt-0.5">
                    {{ $permohonan->kodeAnggaran ? ($permohonan->kodeAnggaran->kode . ' - ' . $permohonan->kodeAnggaran->nama) : 'Belum ditetapkan oleh Petugas TU' }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Jadwal Kegiatan</span>
                <span class="font-semibold text-md-on-surface block mt-0.5 tabular-nums">
                    {{ $permohonan->tgl_mulai ? $permohonan->tgl_mulai->format('d/m/Y') : '-' }}
                    {{ $permohonan->tgl_selesai ? 's.d ' . $permohonan->tgl_selesai->format('d/m/Y') : '' }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Total Diminta</span>
                <span class="font-mono font-bold text-md-on-surface text-sm block mt-0.5 tabular-nums">
                    Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Total Disetujui</span>
                <span class="font-mono font-bold text-md-tertiary text-sm block mt-0.5 tabular-nums">
                    {{ $permohonan->total_disetujui !== null ? 'Rp ' . number_format($permohonan->total_disetujui, 0, ',', '.') : 'Belum Ditentukan' }}
                </span>
            </div>

            @if ($permohonan->atasan)
                <div>
                    <span class="text-md-on-surface-variant block text-[11px]">Atasan Langsung Ditunjuk</span>
                    <span class="font-semibold text-md-on-surface block mt-0.5">
                        {{ $permohonan->atasan->name }}
                        <span class="text-[11px] text-md-on-surface-variant font-normal">({{ $permohonan->atasan->jabatan ?? 'Manager' }})</span>
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- SECTION 1B: KONFIRMASI TANDA TANGAN DIGITAL (PROXY TU) --}}
    @include('livewire.partials.pending-signature-panel', ['pendingSignatureApprovals' => $pendingSignatureApprovals])

    {{-- SECTION 2: STEPPER TIMELINE PERSETUJUAN M3 --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Alur &amp; Jenjang Persetujuan
        </h2>

        @php
            $sigService = new \App\Services\DigitalSignatureService;
            $latestSiklus = (new \App\Services\PermohonanWorkflow)->getCurrentCycle($permohonan);
            $approvalsByTahap = $permohonan->approvals->where('siklus', $latestSiklus)->keyBy('tahap');
            $signerPemohon = $approvalsByTahap->get('pemohon');
            $signerTu = $approvalsByTahap->get('tu_anggaran');
            $isSupervisorMode = ($approvalChain['mode'] ?? '') === 'supervisor' && ! empty($approvalChain['step3']);
            $signerStep1 = $isSupervisorMode
                ? $approvalsByTahap->get('atasan')
                : ($approvalsByTahap->get('kadiv') ?? $approvalsByTahap->get('atasan'));
            $signerKadiv = $approvalsByTahap->get('kadiv');
            $signerKeuangan = $approvalsByTahap->get('keuangan');
            $creatorLeveling = $permohonan->user?->leveling?->nama ?? ($permohonan->user?->jabatan ?? 'Supervisor');
            $resolveStepProxyRole = fn (?\App\Models\Approval $appr): string => $appr !== null
                ? $sigService->resolveProxyRoleLabel($sigService->resolveProxyActor($appr))
                : 'Perwakilan';

            $isStep1Done = in_array($permohonan->status, ['menunggu_kadiv', 'diketahui_kadiv', 'disetujui_keuangan', 'dicairkan', 'selesai'], true);
            $isKadivDone = in_array($permohonan->status, ['diketahui_kadiv', 'disetujui_keuangan', 'dicairkan', 'selesai'], true);
            $isFinalDone = in_array($permohonan->status, ['disetujui_keuangan', 'dicairkan', 'selesai'], true);

            $steps = [
                [
                    'key' => 'pengajuan',
                    'title' => 'Pengajuan (Dibuat)',
                    'role' => 'Pembuat: ' . ($permohonan->user?->name ?? '-') . ' (' . $creatorLeveling . ')',
                    'done' => $permohonan->status !== 'draft',
                    'date' => $permohonan->submitted_at,
                    'signer' => $permohonan->user?->name,
                    'pending_sig' => (bool) $signerPemohon?->isPendingSignatureConfirmation(),
                    'proxy_role' => $resolveStepProxyRole($signerPemohon),
                    'notes' => null,
                ],
            ];

            if ($permohonan->kode_anggaran_id === null || $signerTu) {
                $steps[] = [
                    'key' => 'tu_anggaran',
                    'title' => 'Penetapan Pos Anggaran (TU)',
                    'role' => 'Petugas TU / Admin',
                    'done' => $permohonan->kode_anggaran_id !== null && $permohonan->status !== 'menunggu_tu',
                    'date' => $signerTu?->signed_at,
                    'signer' => $signerTu?->signer_name,
                    'pending_sig' => false,
                    'proxy_role' => 'TU',
                    'notes' => $signerTu?->catatan,
                ];
            }

            if (! empty($approvalChain['auto_approve'])) {
                $steps[] = [
                    'key' => 'keuangan',
                    'title' => 'Persetujuan Otomatis (Kadiv Keuangan)',
                    'role' => 'Penyetuju: Kepala Divisi Keuangan',
                    'done' => $isFinalDone,
                    'date' => $signerKeuangan?->signed_at ?? $permohonan->submitted_at,
                    'signer' => $signerKeuangan?->signer_name ?? $permohonan->user?->name,
                    'pending_sig' => (bool) $signerKeuangan?->isPendingSignatureConfirmation(),
                    'proxy_role' => $resolveStepProxyRole($signerKeuangan),
                    'notes' => $signerKeuangan?->catatan,
                ];
            } else {
                if (! empty($approvalChain['step1'])) {
                    $step1Info = $approvalChain['step1'];
                    $steps[] = [
                        'key' => 'step1',
                        'title' => 'Pemeriksaan (' . $step1Info['label'] . ')',
                        'role' => 'Pemeriksa: ' . $step1Info['label'],
                        'done' => $isSupervisorMode ? $isStep1Done : $isKadivDone,
                        'date' => $signerStep1?->signed_at,
                        'signer' => $signerStep1?->signer_name,
                        'pending_sig' => (bool) $signerStep1?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerStep1),
                        'notes' => $signerStep1?->catatan,
                    ];
                }

                if ($isSupervisorMode && ! empty($approvalChain['step2'])) {
                    $step2Info = $approvalChain['step2'];
                    $steps[] = [
                        'key' => 'kadiv',
                        'title' => 'Pemeriksaan (' . $step2Info['label'] . ')',
                        'role' => 'Pemeriksa: ' . $step2Info['label'],
                        'done' => $isKadivDone,
                        'date' => $signerKadiv?->signed_at,
                        'signer' => $signerKadiv?->signer_name,
                        'pending_sig' => (bool) $signerKadiv?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerKadiv),
                        'notes' => $signerKadiv?->catatan,
                    ];
                }

                $finalStepInfo = $approvalChain['final_step'] ?? ($isSupervisorMode ? ($approvalChain['step3'] ?? null) : ($approvalChain['step2'] ?? null));
                if (! empty($finalStepInfo)) {
                    $steps[] = [
                        'key' => 'keuangan',
                        'title' => 'Persetujuan Keuangan',
                        'role' => 'Penyetuju: ' . $finalStepInfo['label'],
                        'done' => $isFinalDone,
                        'date' => $signerKeuangan?->signed_at,
                        'signer' => $signerKeuangan?->signer_name,
                        'pending_sig' => (bool) $signerKeuangan?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerKeuangan),
                        'notes' => $signerKeuangan?->catatan,
                    ];
                }
            }

            if (in_array($permohonan->status, ['dicairkan', 'selesai'], true) || $permohonan->pencairan) {
                $steps[] = [
                    'key' => 'pencairan',
                    'title' => 'Pencairan PPD',
                    'role' => 'PJ: ' . ($permohonan->pencairan?->ump?->pj?->name ?? 'Manager Divisi'),
                    'done' => true,
                    'date' => $permohonan->pencairan?->tgl_cair,
                    'signer' => $permohonan->pencairan?->no_ppd,
                    'notes' => null,
                ];
            }

            if ($permohonan->status === 'selesai') {
                $steps[] = [
                    'key' => 'selesai',
                    'title' => 'Selesai (Laporan)',
                    'role' => 'Pertanggungjawaban dana selesai',
                    'done' => true,
                    'date' => $permohonan->pencairan?->ump?->updated_at,
                    'signer' => 'Selesai',
                    'notes' => null,
                ];
            }

            $gridColsClass = match (count($steps)) {
                1 => 'lg:grid-cols-1',
                2 => 'lg:grid-cols-2',
                3 => 'lg:grid-cols-3',
                4 => 'lg:grid-cols-4',
                default => 'lg:grid-cols-5',
            };
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $gridColsClass }} gap-3">
            @foreach ($steps as $idx => $step)
                <div class="rounded-xl p-3.5 border {{ $step['done'] ? 'bg-md-tertiary-container/55 border-md-tertiary/30' : 'bg-md-surface-container-low border-md-outline-variant/80' }} space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-md-on-surface">
                            Tahap {{ $idx + 1 }}: {{ $step['title'] }}
                        </span>
                        @if ($step['done'])
                            <span class="w-5 h-5 rounded-full bg-md-tertiary text-md-on-tertiary flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        @else
                            <span class="w-5 h-5 rounded-full bg-md-surface-container-high text-md-on-surface-variant flex items-center justify-center shrink-0 font-bold text-[10px]">
                                {{ $idx + 1 }}
                            </span>
                        @endif
                    </div>

                    <p class="text-[11px] text-md-on-surface-variant">
                        {{ $step['role'] }}
                    </p>

                    @if ($step['done'] && isset($step['signer']))
                        <div class="pt-1.5 border-t border-md-tertiary/20 text-[11px] text-md-on-tertiary-container">
                            <span class="font-semibold block truncate">{{ $step['signer'] }}</span>
                            @if (! empty($step['pending_sig']))
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-md-warning-container text-md-on-warning-container mt-0.5">
                                    Menunggu TTD Pejabat (Via {{ $step['proxy_role'] ?? 'Perwakilan' }})
                                </span>
                            @endif
                            @if ($step['date'])
                                <span class="text-md-on-surface-variant text-[10px] tabular-nums block mt-0.5">
                                    {{ \Carbon\Carbon::parse($step['date'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                </span>
                            @endif
                        </div>
                    @endif

                    @if (! empty($step['notes']))
                        <p class="text-[11px] text-md-on-surface-variant italic bg-md-surface-container-lowest/85 p-2 rounded-lg border border-md-outline-variant/60">
                            "{{ $step['notes'] }}"
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- SECTION 3: TABEL RINCIAN ITEM PENGELUARAN --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant overflow-hidden">
        <div class="px-5 py-4 border-b border-md-outline-variant/60 flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-md-on-surface">
                Rincian Item Anggaran ({{ $permohonan->items->count() }} Baris)
            </h2>
            <span class="font-mono font-bold text-sm text-md-on-surface tabular-nums">
                Total: Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-md-surface-container-low border-b border-md-outline-variant/80 text-md-on-surface-variant font-semibold">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Uraian Kebutuhan</th>
                        <th class="py-3 px-4">Asnaf</th>
                        <th class="py-3 px-4 text-right">Jumlah Diminta</th>
                        <th class="py-3 px-4 text-right">Jumlah Disetujui</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/50">
                    @foreach ($permohonan->items as $idx => $item)
                        <tr class="hover:bg-md-surface-container-low/60 transition-colors">
                            <td class="py-3 px-4 text-center font-mono text-md-on-surface-variant">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-md-on-surface">
                                {{ $item->uraian }}
                            </td>
                            <td class="py-3 px-4 text-md-on-surface-variant">
                                {{ $item->asnaf?->nama ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-md-on-surface tabular-nums">
                                Rp {{ number_format($item->jumlah_diminta, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-md-tertiary tabular-nums">
                                {{ $item->jumlah_disetujui !== null ? 'Rp ' . number_format($item->jumlah_disetujui, 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-md-surface-container-low font-bold border-t border-md-outline-variant/80">
                    <tr>
                        <td colspan="3" class="py-3 px-4 text-right text-md-on-surface-variant">
                            Total Permohonan
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-md-on-surface text-sm tabular-nums">
                            Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-md-tertiary text-sm tabular-nums">
                            {{ $permohonan->total_disetujui !== null ? 'Rp ' . number_format($permohonan->total_disetujui, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- SECTION 4: LAMPIRAN & BERKAS SCAN --}}
    @if ($permohonan->lampiran->isNotEmpty())
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
            <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
                Lampiran Permohonan &amp; Berkas Pendukung
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($permohonan->lampiran as $lamp)
                    <div class="p-3 rounded-xl border border-md-outline-variant/80 flex items-center justify-between gap-3 text-xs bg-md-surface-container-low">
                        <div class="min-w-0">
                            <span class="font-semibold text-md-on-surface block truncate">
                                {{ $lamp->original_name }}
                            </span>
                            <span class="text-[11px] text-md-on-surface-variant">
                                {{ $lamp->jenis === 'bukti' ? 'Lampiran Permohonan' : ucfirst(str_replace('_', ' ', $lamp->jenis)) }}
                                &bull; {{ $lamp->size ? number_format($lamp->size / 1024, 0, ',', '.') . ' KB' : '-' }}
                                &bull; Diunggah oleh {{ $lamp->uploadedBy?->name ?? 'User' }}
                            </span>
                        </div>
                        <a
                            href="{{ route('lampiran.show', $lamp->id) }}"
                            target="_blank"
                            class="min-h-[40px] px-3 py-1.5 rounded-lg bg-md-surface-container-high hover:bg-md-primary-container text-md-on-surface hover:text-md-on-primary-container font-semibold inline-flex items-center gap-1 shrink-0 transition-colors"
                        >
                            Lihat Berkas
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- SECTION 4B: RIWAYAT PERMOHONAN & JEJAK REVISI (TRANSPARANSI PENUH) --}}
    <section
        id="riwayat-permohonan"
        aria-labelledby="riwayat-permohonan-heading"
        class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5"
    >
        @include('livewire.partials.permohonan-history-timeline', [
            'history' => $permohonanHistory,
            'compact' => false,
            'headingTag' => 'h2',
            'headingId' => 'riwayat-permohonan-heading',
        ])
    </section>

    {{-- SECTION 5: PANEL AKSI PEMERIKSAAN (DIAJUKAN / MENUNGGU_KADIV - TANPA PENETAPAN NOMINAL) --}}
    @if ($canApprove && ! $isFinanceStage)
        @php
            $isKadivCheckStage = $permohonan->status === 'menunggu_kadiv';
            $currentStageLabel = $isKadivCheckStage
                ? ($approvalChain['step2']['label'] ?? 'Kepala Divisi')
                : ($approvalChain['step1']['label'] ?? 'Pemeriksa');
            $nextStageLabel = ($permohonan->status === 'diajukan' && ($approvalChain['mode'] ?? '') === 'supervisor')
                ? ($approvalChain['step2']['label'] ?? 'Kepala Divisi')
                : ($approvalChain['final_step']['label'] ?? 'Keuangan');
            $stageBadgeLabel = $isKadivCheckStage ? 'Pemeriksaan Tahap 2' : 'Pemeriksaan Tahap 1';
        @endphp
        <div class="bg-md-surface-container-lowest rounded-2xl border-2 border-md-primary-container p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-md-outline-variant/60">
                <div>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Panel Aksi Pemeriksaan Dokumen ({{ $currentStageLabel }})
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Sebagai {{ $currentStageLabel }}, Anda dapat memeriksa kelayakan permohonan ini agar diteruskan ke {{ $nextStageLabel }}, atau meminta perbaikan jika terdapat rincian yang perlu direvisi. Penetapan nominal disetujui dilakukan pada tahap Keuangan.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold bg-md-primary-container text-md-on-primary-container shrink-0">
                    {{ $stageBadgeLabel }}
                </span>
            </div>
            <div class="pt-1 space-y-3">
                @include('livewire.partials.approval-read-carefully-warning')

                <div class="flex items-center gap-2.5 flex-wrap">
                    <button
                        type="button"
                        wire:click="openAction('setuju')"
                        class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Setujui Dokumen (Teruskan ke {{ $nextStageLabel }})
                    </button>
                    <button
                        type="button"
                        wire:click="openAction('perbaikan')"
                        class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-warning-outline bg-md-warning-container text-md-on-warning-container hover:bg-md-warning-container/80 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Minta Perbaikan
                    </button>
                    <button
                        type="button"
                        wire:click="openAction('tolak')"
                        class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-error/35 bg-md-surface-container-lowest text-md-error hover:bg-md-error-container/50 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Tolak Pengajuan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION 6: PERSETUJUAN KEUANGAN --}}
    @if ($canProxyFinanceApprove)
        <div class="bg-md-surface-container-lowest rounded-2xl border-2 border-md-primary-container p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-md-outline-variant/60">
                <div>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Persetujuan Keuangan
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Setujui menyimpan nominal sementara. Setujui &amp; Proses memberi persetujuan final dan membuka penerbitan PPD.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold bg-md-secondary-container text-md-on-secondary-container shrink-0">
                    Tahap Keuangan
                </span>
            </div>

            <div class="space-y-4">
                {{-- Penyesuaian Nominal Per Item --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-md-on-surface">
                        Nominal Disetujui per Baris Rincian (Maksimal sebesar jumlah diminta):
                    </label>
                    <div class="border border-md-outline-variant rounded-xl overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-md-surface-container-low text-md-on-surface-variant font-semibold border-b border-md-outline-variant/80">
                                <tr>
                                    <th class="py-2.5 px-3">Uraian</th>
                                    <th class="py-2.5 px-3 text-right">Jumlah Diminta</th>
                                    <th class="py-2.5 px-3 w-48 text-right">Jumlah Disetujui (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-md-outline-variant/50">
                                @foreach ($permohonan->items as $item)
                                    <tr wire:key="item-row-{{ $item->id }}">
                                        <td class="py-2.5 px-3 font-medium text-md-on-surface">
                                            {{ $item->uraian }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono tabular-nums text-md-on-surface-variant">
                                            Rp {{ number_format($item->jumlah_diminta, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div
                                                x-data="{
                                                    display: '',
                                                    init() {
                                                        let val = $wire.get('approvedItemAmounts.{{ $item->id }}');
                                                        if (val || val === 0) this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                                        $watch('$wire.approvedItemAmounts[{{ $item->id }}]', (v) => {
                                                            if (!v && v !== 0) { this.display = ''; return; }
                                                            this.display = new Intl.NumberFormat('id-ID').format(v.toString().replace(/\D/g, ''));
                                                        });
                                                    },
                                                    onInput(e) {
                                                        let clean = e.target.value.replace(/\D/g, '');
                                                        this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                        e.target.value = this.display;
                                                        $wire.set('approvedItemAmounts.{{ $item->id }}', clean ? parseInt(clean, 10) : 0, false);
                                                    }
                                                }"
                                            >
                                                <input
                                                    type="text"
                                                    x-model="display"
                                                    @input="onInput($event)"
                                                    inputmode="numeric"
                                                    placeholder="0"
                                                    class="w-full min-h-[40px] rounded-lg border border-md-outline-variant bg-md-surface-container-lowest text-xs font-mono font-bold text-md-on-surface px-2.5 py-1.5 text-right tabular-nums focus:border-md-primary focus:outline-hidden @error('approvedItemAmounts.' . $item->id) border-md-error @enderror"
                                                    required
                                                />
                                            </div>
                                            @error("approvedItemAmounts.{$item->id}")
                                                <p class="text-[11px] text-md-error mt-1 text-right">{{ $message }}</p>
                                            @enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('approvedItemAmounts')
                        <p class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Catatan Opsional --}}
                <div>
                    <label for="proxyNotes" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Catatan Persetujuan (Opsional)
                    </label>
                    <textarea
                        id="proxyNotes"
                        wire:model="proxyNotes"
                        rows="2"
                        placeholder="Catatan penyesuaian atau pertimbangan anggaran..."
                        class="hallmark-field min-h-[72px] py-2"
                    ></textarea>
                    @error('proxyNotes')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div
                    x-data="{ confirmOpen: false, confirmAndProcess: false }"
                    class="pt-3 space-y-3 border-t border-md-outline-variant/60"
                >
                    @include('livewire.partials.approval-read-carefully-warning')

                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <button
                            type="button"
                            wire:click="openAction('perbaikan')"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-warning-outline bg-md-warning-container/60 text-xs font-semibold text-md-on-warning-container hover:bg-md-warning-container transition-colors cursor-pointer"
                        >
                            Minta Perbaikan
                        </button>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="openAction('batal')"
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-error/35 bg-md-surface-container-lowest hover:bg-md-error-container/50 text-md-error text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Batalkan
                            </button>
                            <button
                                type="button"
                                wire:click="openAction('tolak')"
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-error/35 bg-md-surface-container-lowest hover:bg-md-error-container/50 text-md-error text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Tolak Pengajuan
                            </button>
                            <button
                                type="button"
                                @click="confirmAndProcess = false; confirmOpen = true"
                                wire:loading.attr="disabled"
                                class="min-h-[44px] px-5 py-2.5 rounded-xl bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Setujui
                            </button>
                            <button
                                type="button"
                                @click="confirmAndProcess = true; confirmOpen = true"
                                wire:loading.attr="disabled"
                                class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Setujui &amp; Proses
                            </button>
                        </div>
                    </div>

                    {{-- Modal Peringatan Baca Dengan Teliti Sebelum Persetujuan Keuangan --}}
                    <div
                        x-show="confirmOpen"
                        x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim backdrop-blur-xs"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Konfirmasi Persetujuan Keuangan"
                    >
                        <div
                            @click.outside="confirmOpen = false"
                            class="bg-md-surface-container-lowest rounded-3xl border border-md-outline-variant shadow-lg max-w-md w-full p-6 space-y-4"
                        >
                            <div class="flex items-center justify-between pb-3 border-b border-md-outline-variant/60">
                                <h3 class="text-base font-bold text-md-on-surface" x-text="confirmAndProcess ? 'Konfirmasi Setujui & Proses PPD' : 'Konfirmasi Persetujuan Sementara'"></h3>
                                <button
                                    type="button"
                                    @click="confirmOpen = false"
                                    aria-label="Tutup dialog"
                                    class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                                >
                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            @include('livewire.partials.approval-read-carefully-warning')

                            <p class="text-xs text-md-on-surface-variant" x-text="confirmAndProcess ? 'Permohonan siap diproses ke PPD dan tidak bisa ditolak lagi.' : 'Nominal disimpan, tetapi permohonan belum bisa dicairkan dan masih bisa ditolak.'"></p>

                            <div class="pt-3 border-t border-md-outline-variant/60 flex items-center justify-end gap-2.5">
                                <button
                                    type="button"
                                    @click="confirmOpen = false"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container cursor-pointer"
                                >
                                    Periksa Kembali
                                </button>
                                <button
                                    type="button"
                                    @click="confirmOpen = false; if (confirmAndProcess) { $wire.submitKeuanganApprovalAndProcess(); } else { $wire.submitKeuanganApproval(); }"
                                    class="min-h-[44px] px-5 py-2 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                                    :class="confirmAndProcess ? 'bg-md-primary hover:bg-md-primary-hover text-md-on-primary' : 'bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary'"
                                    x-text="confirmAndProcess ? 'Setujui & Proses' : 'Setujui Sementara'"
                                ></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION 6B: PENCAIRAN DANA PPD (BAGIAN KEUANGAN) --}}
    @if ($canCairkan)
        <div class="bg-md-tertiary-container/35 rounded-2xl border-2 border-md-tertiary/35 p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container mb-1.5">
                        Tahap Pencairan PPD
                    </span>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Permohonan Telah Disetujui Keuangan
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Total dana disetujui: <strong class="font-mono text-md-tertiary tabular-nums">Rp {{ number_format($permohonan->total_disetujui, 0, ',', '.') }}</strong>. Anda dapat menerbitkan berkas PPD dan menugaskan Penanggung Jawab (PJ) sekarang.
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="openCairkanModal"
                    class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer shrink-0"
                >
                    Cairkan Dana (Terbitkan PPD)
                </button>
            </div>
            @if ($pendingSignatureApprovals->isNotEmpty())
                <div class="rounded-xl border border-md-warning-outline bg-md-warning-container/80 px-3.5 py-2.5 text-xs text-md-on-warning-container flex items-start gap-2">
                    <svg class="w-4 h-4 text-md-warning shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span>
                        <strong class="font-semibold">Peringatan TTD Digital Tertunda:</strong>
                        Masih ada {{ $pendingSignatureApprovals->count() }} persetujuan perwakilan menunggu konfirmasi tanda tangan ({{ $pendingSignatureApprovals->map(fn ($p) => $p['expected_name'] . ' [' . $p['tahap_label'] . ']')->implode(', ') }}). Pencairan tetap dapat diterbitkan, namun gambar TTD pada cetak PDF baru muncul setelah dikonfirmasi.
                    </span>
                </div>
            @endif
        </div>
    @endif

    {{-- SECTION 7: INFORMASI PENCAIRAN PPD & UMP --}}
    @if ($permohonan->pencairan)
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-md-outline-variant/60">
                <div>
                    <span class="inline-flex items-center text-[11px] font-semibold text-md-on-tertiary-container bg-md-tertiary-container border border-md-tertiary/25 px-2.5 py-0.5 rounded-md">
                        Dokumen Telah Dicairkan
                    </span>
                    <h2 class="text-base font-bold text-md-on-surface mt-1.5 font-mono">
                        {{ $permohonan->pencairan->no_ppd }}
                    </h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('pencairan.cetak-pdf', $permohonan->pencairan->id) }}"
                        target="_blank"
                        class="min-h-[44px] px-4 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface text-xs font-semibold transition-colors inline-flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 text-md-error" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Cetak Bukti PPD (PDF)</span>
                    </a>
                    @if ($permohonan->pencairan->ump)
                        <a
                            href="{{ route('ump.detail', $permohonan->pencairan->ump->id) }}"
                            wire:navigate
                            class="min-h-[44px] px-4 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors inline-flex items-center gap-1.5"
                        >
                            <span>Lihat Laporan</span>
                            <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant/70 text-xs bg-md-surface-container-low rounded-xl border border-md-outline-variant/80 overflow-hidden">
                <div class="p-3.5">
                    <span class="text-md-on-surface-variant block text-[11px]">Tanggal Pencairan</span>
                    <span class="font-bold text-md-on-surface tabular-nums block mt-0.5">{{ $permohonan->pencairan->tgl_cair->format('d/m/Y') }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-md-on-surface-variant block text-[11px]">Nominal Dicairkan</span>
                    <span class="font-mono font-bold text-md-tertiary tabular-nums block mt-0.5">Rp {{ number_format($permohonan->pencairan->jumlah, 0, ',', '.') }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-md-on-surface-variant block text-[11px]">Penanggung Jawab (PJ)</span>
                    <span class="font-bold text-md-on-surface block mt-0.5">
                        {{ $permohonan->pencairan->ump?->pj?->name ?? ($permohonan->user?->name ?? '-') }}
                        <span class="text-[11px] text-md-on-surface-variant font-normal">({{ $permohonan->pencairan->ump?->pj?->jabatan ?? ($permohonan->pencairan->ump?->pj?->leveling?->nama ?? 'Penanggung Jawab') }})</span>
                    </span>
                </div>
                <div class="p-3.5">
                    <span class="text-md-on-surface-variant block text-[11px]">Status PPD</span>
                    <span class="font-semibold text-md-on-surface block mt-0.5">{{ ucfirst($permohonan->pencairan->status) }}</span>
                </div>
            </div>

            @php
                $buktiTf = $permohonan->pencairan->buktiTransfer;
                $isPpdAktif = $permohonan->pencairan->status === 'dicairkan';
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low p-4">
                <div class="min-w-0 space-y-0.5">
                    <span class="block text-[11px] font-semibold text-md-on-surface-variant">Bukti Transfer Bank (PPD)</span>
                    @if ($buktiTf)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-md-on-surface break-all">{{ $buktiTf->original_name }}</span>
                            <span class="inline-flex items-center rounded-md bg-md-primary-container px-2 py-0.5 text-[10px] font-bold text-md-on-primary-container">
                                v{{ $buktiTf->version }}
                            </span>
                        </div>
                        <p class="text-[11px] text-md-on-surface-variant">
                            Diunggah oleh {{ $buktiTf->uploadedBy?->name ?? 'Keuangan' }}
                            @if ($buktiTf->created_at)
                                &bull; {{ $buktiTf->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @endif
                        </p>
                    @else
                        <span class="inline-flex items-center rounded-lg border border-md-outline-variant bg-md-surface-container-lowest px-2.5 py-1 text-[11px] font-medium text-md-on-surface-variant">
                            Belum Ada Bukti TF
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($buktiTf)
                        <a
                            href="{{ route('lampiran.show', $buktiTf->id) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="min-h-[44px] px-4 py-2 rounded-xl bg-md-primary-container hover:bg-md-primary-container/80 text-md-on-primary-container text-xs font-semibold transition-colors inline-flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Lihat Bukti Transfer</span>
                        </a>
                    @endif

                    @if ($canUploadBuktiTransfer && $isPpdAktif)
                        <button
                            type="button"
                            wire:click="openBuktiTransferModal"
                            class="min-h-[44px] px-4 py-2 {{ $buktiTf ? 'rounded-xl border border-md-outline-variant text-md-on-surface bg-md-surface-container-lowest hover:bg-md-surface-container' : 'rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary' }} text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>{{ $buktiTf ? 'Perbarui Bukti TF' : 'Unggah Bukti TF' }}</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL PENCAIRAN DANA PPD --}}
    @if ($showCairkanModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim backdrop-blur-xs overflow-y-auto transition-opacity duration-300 ease-m3-standard"
            role="dialog"
            aria-modal="true"
            aria-label="Pencairan Permohonan Dana (PPD)"
        >
            <div
                class="bg-md-surface-container-lowest rounded-3xl border border-md-outline-variant shadow-lg max-w-lg w-full overflow-visible transition-all duration-300 ease-m3-emphasized-decel"
                @click.outside="$wire.closeCairkanModal()"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/60 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-md-on-surface">
                            Pencairan Permohonan Dana (PPD)
                        </h2>
                        <p class="text-xs text-md-on-surface-variant">
                            Penerbitan nomor PPD &amp; penunjukan Penanggung Jawab (PJ Manager / Kepala Divisi)
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeCairkanModal"
                        aria-label="Tutup dialog"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitCairkan" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div class="bg-md-primary-container/35 border border-md-primary-container rounded-xl p-3 text-xs text-md-on-surface">
                        <span class="font-semibold">Total Nominal Disetujui:</span>
                        <span class="font-mono font-bold text-md-tertiary ml-1 tabular-nums">Rp {{ number_format($permohonan->total_disetujui, 0, ',', '.') }}</span>
                    </div>
                    @if ($pendingSignatureApprovals->isNotEmpty())
                        <div class="rounded-xl border border-md-warning-outline bg-md-warning-container/80 p-3 text-xs text-md-on-warning-container">
                            <strong class="font-semibold block">Catatan TTD Digital Tertunda:</strong>
                            {{ $pendingSignatureApprovals->map(fn ($p) => $p['expected_name'] . ' (' . $p['tahap_label'] . ')')->implode(', ') }} belum mengonfirmasi TTD digitalnya. Pencairan tetap dapat dilanjutkan untuk kebutuhan mendesak.
                        </div>
                    @endif

                    <div>
                        <label for="noPpd" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Nomor PPD *
                        </label>
                        <input
                            type="text"
                            id="noPpd"
                            wire:model="noPpd"
                            placeholder="Contoh: PPD/202610/0001"
                            class="hallmark-field font-mono @error('noPpd') border-md-error @enderror"
                            required
                        />
                        @error('noPpd')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tglCair" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Tanggal Pencairan *
                        </label>
                        <input
                            type="date"
                            id="tglCair"
                            wire:model="tglCair"
                            class="hallmark-field @error('tglCair') border-md-error @enderror"
                            required
                        />
                        @error('tglCair')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="pjId" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Penanggung Jawab (PJ) PPD &amp; Laporan *
                        </label>
                        <x-searchable-select
                            wire:model="pjId"
                            :options="$pjCandidates"
                            placeholder="Pilih Penanggung Jawab (Manager / Kadiv)..."
                            search-placeholder="Cari nama, manager, kadiv, atau jabatan..."
                            :nullable="false"
                        />
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Otomatis terpilih Kepala Divisi (jika pengajuan Kadiv) atau Manager unit terkait (jika pengajuan Supervisor/Manager); Anda tetap dapat memilih pejabat lain.
                        </p>
                        @error('pjId')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-md-on-surface mb-1">
                            Penerima Dana (opsional, boleh lebih dari satu)
                        </label>
                        <div x-data="{ search: '', open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                class="hallmark-field text-left flex items-center justify-between gap-2 cursor-pointer"
                                :aria-expanded="open"
                            >
                                <span
                                    class="truncate"
                                    :class="$wire.penerimaIds.length > 0 ? 'text-md-on-surface font-medium' : 'text-md-on-surface-variant'"
                                    x-text="$wire.penerimaIds.length > 0 ? $wire.penerimaIds.length + ' orang dipilih' : 'Pilih penerima dana...'"
                                ></span>
                                <svg class="w-4 h-4 text-md-on-surface-variant shrink-0 transition-transform" aria-hidden="true" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                class="absolute left-0 right-0 top-full mt-1.5 bg-md-surface-container-lowest rounded-xl shadow-lg border border-md-outline-variant z-50 overflow-hidden"
                            >
                                <div class="p-2 border-b border-md-outline-variant/60 bg-md-surface-container-low">
                                    <input
                                        type="text"
                                        x-model="search"
                                        placeholder="Cari nama atau jabatan..."
                                        class="w-full text-xs rounded-lg border border-md-outline-variant bg-md-surface-container-lowest px-2.5 py-1.5 text-md-on-surface placeholder-md-on-surface-variant focus:border-md-primary focus:outline-hidden"
                                    />
                                </div>
                                <div class="max-h-56 overflow-y-auto p-1 space-y-0.5">
                                    @forelse ($penerimaCandidates as $cand)
                                        <label
                                            x-show="!search || @js(strtolower($cand['name'].' '.$cand['sub'])).includes(search.toLowerCase())"
                                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg cursor-pointer hover:bg-md-surface-container transition-colors"
                                        >
                                            <input
                                                type="checkbox"
                                                value="{{ $cand['id'] }}"
                                                wire:model="penerimaIds"
                                                class="w-4 h-4 rounded border-md-outline-variant accent-md-primary"
                                            />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-xs font-medium text-md-on-surface truncate">{{ $cand['name'] }}</span>
                                                @if ($cand['sub'])
                                                    <span class="block text-[11px] text-md-on-surface-variant truncate">{{ $cand['sub'] }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @empty
                                        <div class="py-4 px-3 text-center text-xs text-md-on-surface-variant">
                                            Tidak ada pengguna pada divisi ini.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Penerima yang dipilih dapat mengisi baris Penggunaan Dana pada Laporan secara mandiri (masing-masing bisa mengisi beberapa baris).
                        </p>
                        @error('penerimaIds.*')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="buktiTransferFile" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Bukti Transfer (PDF, JPG, PNG, WEBP) <span class="text-md-error">*</span>
                        </label>
                        <input
                            type="file"
                            id="buktiTransferFile"
                            wire:model="buktiTransferFile"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            required
                            class="w-full min-h-[44px] rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs text-md-on-surface file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-md-primary-container file:text-md-on-primary-container file:font-semibold hover:file:bg-md-primary-container/80 cursor-pointer @error('buktiTransferFile') border-md-error @enderror"
                        />
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Wajib mengunggah bukti transfer saat menerbitkan pencairan PPD. Maksimal {{ $maxLampiranLabel }}.
                        </p>
                        <div wire:loading.flex wire:target="buktiTransferFile" class="mt-1.5 items-center gap-1.5 text-[11px] font-medium text-md-primary">
                            <svg class="animate-spin w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Mengunggah berkas bukti transfer...</span>
                        </div>
                        @error('buktiTransferFile')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/60 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeCairkanModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitCairkan,buktiTransferFile"
                            class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-all cursor-pointer m3-press inline-flex items-center gap-2 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="submitCairkan">Terbitkan PPD &amp; Buat Laporan</span>
                            <span wire:loading.inline-flex wire:target="submitCairkan" class="items-center gap-2">
                                <svg class="animate-spin w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Menerbitkan PPD...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL UNGGAH / PERBARUI BUKTI TRANSFER PPD --}}
    @if ($showBuktiTransferModal && $permohonan->pencairan)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim backdrop-blur-xs overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-label="Bukti Transfer PPD"
        >
            <div
                @click.outside="$wire.closeBuktiTransferModal()"
                class="bg-md-surface-container-lowest rounded-3xl border border-md-outline-variant shadow-lg max-w-md w-full overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/60 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-md-on-surface">
                            {{ $permohonan->pencairan->buktiTransfer ? 'Perbarui Bukti Transfer PPD' : 'Unggah Bukti Transfer PPD' }}
                        </h2>
                        <p class="text-xs text-md-on-surface-variant font-mono mt-0.5">{{ $permohonan->pencairan->no_ppd }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeBuktiTransferModal"
                        aria-label="Tutup dialog"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitBuktiTransfer" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div>
                        <label for="buktiTransferUpload" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pilih Berkas Bukti Transfer (PDF, JPG, PNG, WEBP) *
                        </label>
                        <input
                            type="file"
                            id="buktiTransferUpload"
                            wire:model="buktiTransferUpload"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="w-full min-h-[44px] rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs text-md-on-surface file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-md-primary-container file:text-md-on-primary-container file:font-semibold hover:file:bg-md-primary-container/80 cursor-pointer @error('buktiTransferUpload') border-md-error @enderror"
                        />
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Format: PDF, JPG, PNG, atau WEBP. Maksimal {{ $maxLampiranLabel }}. Versi baru akan tercatat di log audit.
                        </p>
                        <div wire:loading.flex wire:target="buktiTransferUpload" class="mt-1.5 items-center gap-1.5 text-[11px] font-medium text-md-primary">
                            <svg class="animate-spin w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Mengunggah berkas...</span>
                        </div>
                        @error('buktiTransferUpload')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/60 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeBuktiTransferModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitBuktiTransfer,buktiTransferUpload"
                            class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="submitBuktiTransfer">Simpan Bukti Transfer</span>
                            <span wire:loading.inline-flex wire:target="submitBuktiTransfer" class="items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL AKSI KONFIRMASI (Setuju, Perbaikan, Tolak, Batal) --}}
    @if ($showActionModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim backdrop-blur-xs transition-opacity duration-300 ease-m3-standard"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Aksi Permohonan"
        >
            <div
                class="bg-md-surface-container-lowest rounded-3xl border border-md-outline-variant shadow-lg max-w-md sm:max-w-lg w-full overflow-hidden transition-all duration-300 ease-m3-emphasized-decel"
                @click.outside="$wire.closeActionModal()"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/60 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-md-on-surface">
                        @if ($actionType === 'setuju')
                            Konfirmasi Persetujuan Dokumen
                        @elseif ($actionType === 'perbaikan')
                            Minta Perbaikan Dokumen
                        @elseif ($actionType === 'tolak')
                            Konfirmasi Penolakan Pengajuan
                        @elseif ($actionType === 'batal')
                            Konfirmasi Void Pengajuan
                        @endif
                    </h2>
                    <button
                        type="button"
                        wire:click="closeActionModal"
                        aria-label="Tutup dialog"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    wire:submit="submitAction"
                    action="#"
                    onsubmit="return false;"
                    class="p-6 space-y-4"
                >
                    <p class="text-xs text-md-on-surface-variant">
                        @if ($actionType === 'setuju')
                            Apakah Anda yakin menyetujui permohonan dana ini untuk diteruskan ke tahap selanjutnya?
                        @elseif ($actionType === 'perbaikan')
                            Tuliskan catatan detail bagian mana yang harus diperbaiki oleh staf pengaju:
                        @elseif ($actionType === 'tolak')
                            Tuliskan alasan penolakan permohonan dana ini secara jelas:
                        @elseif ($actionType === 'batal')
                            Apakah Anda yakin melakukan void pada permohonan ini? Dokumen yang di-void tidak dapat diproses lebih lanjut.
                        @endif
                    </p>

                    @if ($actionType === 'setuju')
                        @include('livewire.partials.approval-read-carefully-warning')

                        <div class="bg-md-primary-container/35 border border-md-primary-container rounded-xl p-3 text-xs text-md-on-surface">
                            Persetujuan akan dicatat otomatis atas nama <strong>{{ auth()->user()?->name }}</strong>
                            ({{ auth()->user()?->jabatan ?? 'Pemeriksa' }}).
                        </div>
                    @endif

                    <div>
                        <label for="actionNotes" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Catatan / Alasan {{ $actionType === 'setuju' ? '(Opsional)' : '*' }}
                        </label>
                        <textarea
                            id="actionNotes"
                            wire:model="actionNotes"
                            rows="3"
                            placeholder="Tuliskan catatan di sini..."
                            class="hallmark-field min-h-[84px] py-2 @error('actionNotes') border-md-error @enderror"
                        ></textarea>
                        @error('actionNotes')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/60 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeActionModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-5 py-2.5 rounded-full text-xs font-semibold transition-all cursor-pointer m3-press inline-flex items-center gap-2 {{ $actionType === 'setuju' ? 'bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary' : ($actionType === 'perbaikan' ? 'bg-md-warning hover:bg-md-warning/90 text-md-on-primary' : 'bg-md-error hover:bg-md-error/90 text-md-on-error') }}"
                        >
                            <span wire:loading.remove wire:target="submitAction">Konfirmasi</span>
                            <span wire:loading.inline-flex wire:target="submitAction" class="items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL UBAH PEJABAT PEMOHON --}}
    @if ($showChangePemohonModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-md-scrim backdrop-blur-xs flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Alihkan Pejabat Pemohon"
        >
            <div
                @click.outside="$wire.closeChangePemohonModal()"
                class="bg-md-surface-container-lowest rounded-3xl shadow-lg max-w-lg w-full p-6 space-y-4 border border-md-outline-variant"
            >
                <div class="flex items-center justify-between pb-3 border-b border-md-outline-variant/60 gap-2">
                    <div>
                        <h3 class="text-base font-bold text-md-on-surface">Alihkan Pejabat Pemohon</h3>
                        <p class="text-xs text-md-on-surface-variant mt-0.5">
                            Pilih pejabat dengan batas kewenangan yang mencukupi untuk total pengajuan <span class="font-mono font-semibold tabular-nums">Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}</span>.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeChangePemohonModal"
                        aria-label="Tutup dialog"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="newPemohonId" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pejabat Pemohon Baru *
                        </label>
                        <x-searchable-select
                            wire:model.live="newPemohonId"
                            :options="$this->pemohonCandidates"
                            placeholder="Pilih Pejabat Pemohon..."
                            search-placeholder="Cari nama pejabat, jabatan, atau limit..."
                            :nullable="false"
                        />
                        @error('newPemohonId')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-md-primary-container/35 border border-md-primary-container rounded-xl p-3 text-xs text-md-on-surface">
                        <span class="block font-semibold">Catatan:</span>
                        Unit/Divisi pengajuan akan otomatis disesuaikan dengan unit dari pejabat yang dipilih.
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-md-outline-variant/60">
                    <button
                        type="button"
                        wire:click="closeChangePemohonModal"
                        class="min-h-[44px] px-4 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="updatePejabatPemohon"
                        class="min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
