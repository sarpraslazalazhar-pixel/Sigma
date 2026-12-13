<div class="space-y-6">
    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-2.5 min-w-0">
            <a
                href="{{ route('ump.index') }}"
                wire:navigate
                class="min-h-[44px] min-w-[44px] -ml-1 flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors shrink-0"
                title="Kembali ke daftar Laporan"
                aria-label="Kembali ke daftar Laporan"
            >
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-md-on-surface tracking-tight font-mono">
                        {{ $ump->pencairan?->no_ppd ?? 'LAP-' . $ump->id }}
                    </h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border {{ $this->getStatusBadge($ump->status)['class'] }}">
                        {{ $this->getStatusBadge($ump->status)['label'] }}
                    </span>
                </div>
                <p class="text-xs text-md-on-surface-variant mt-1">
                    Diterima {{ $ump->tgl_terima?->format('d/m/Y') }} oleh <span class="font-semibold text-md-on-surface">{{ $ump->pj?->name ?? '-' }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <a
                href="{{ route('ump.cetak-pdf', $ump->id) }}"
                target="_blank"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-md-on-surface-variant" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak PDF Laporan</span>
            </a>
            <a
                href="{{ route('ump.index') }}"
                wire:navigate
                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center"
            >
                Kembali ke Laporan
            </a>
            @if ($ump->pencairan)
                <a
                    href="{{ route('permohonan.detail', $ump->pencairan->permohonan_id) }}"
                    wire:navigate
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center"
                >
                    Lihat Permohonan
                </a>
            @endif
        </div>
    </div>

    {{-- Flash --}}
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @include('livewire.keuangan.status-verifikasi', ['document' => $ump, 'type' => 'ump'])

    {{-- PERLU PERBAIKAN ALERT BANNER UMP --}}
    @if ($ump->status === 'perlu_perbaikan')
        @php
            $latestRevision = $ump->approvals->where('keputusan', 'perlu_perbaikan')->sortByDesc('id')->first();
        @endphp
        <div class="p-5 rounded-2xl bg-md-warning-container/75 border-2 border-md-warning-outline text-md-on-warning-container text-xs space-y-2.5">
            <div class="flex items-center gap-2.5 font-bold text-sm">
                <span class="w-8 h-8 rounded-lg bg-md-warning text-md-on-primary flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
                <span>Dokumen Laporan Memerlukan Perbaikan</span>
            </div>

            <div class="bg-md-surface-container-lowest/90 rounded-xl p-3.5 border border-md-warning-outline/60 space-y-1">
                <p class="text-[11px] font-semibold text-md-on-warning-container">
                    Catatan Perbaikan dari: {{ $latestRevision?->signer_name ?? 'Atasan / Keuangan' }} ({{ $latestRevision?->signer_jabatan ?? 'Approver' }})
                    @if ($latestRevision?->signed_at)
                        &bull; {{ $latestRevision->signed_at->format('d/m/Y H:i') }}
                    @endif
                </p>
                <p class="font-medium text-md-on-surface text-xs italic">
                    "{{ $latestRevision?->catatan ?: 'Harap periksa dan sesuaikan kembali bukti atau rincian Laporan Anda.' }}"
                </p>
            </div>
            <p class="text-[11px] leading-relaxed">
                <strong>Cara Memperbaiki:</strong> Anda dapat langsung mengubah rincian tanggal, rincian biaya, no bukti nota, atau nominal pada <strong>Bagian B: Penggunaan Dana</strong> di bawah. Setelah perbaikan selesai, klik tombol <strong>Ajukan / Tanda Tangan PJ</strong> di bagian bawah form untuk mengirimkan ulang ke verifikator.
            </p>
        </div>
    @endif

    {{-- Top Pipeline Stage Strip (6 Tahap UMP) --}}
    @php
        $topSteps = [
            ['label' => 'TTD PJ'],
            ['label' => 'Diperiksa Oleh'],
            ['label' => 'Verifikasi Keuangan'],
            ['label' => 'TTD Mgr Keuangan'],
            ['label' => 'TTD Kepala Keu'],
            ['label' => 'Selesai'],
        ];
    @endphp
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant px-4 py-3 overflow-x-auto">
        <div class="flex items-center justify-between gap-2 min-w-[640px]">
            @foreach ($topSteps as $idx => $topStep)
                @php
                    $topNo = $idx + 1;
                    $topDone = $ump->status !== 'dibatalkan' && $stepProgress >= $topNo;
                    $topActive = $ump->status !== 'dibatalkan' && $stepProgress === $idx;
                @endphp
                <div class="flex items-center gap-2 {{ $idx < count($topSteps) - 1 ? 'flex-1' : '' }}">
                    <span class="w-6 h-6 shrink-0 rounded-full text-[10px] font-bold flex items-center justify-center border {{ $topDone ? 'bg-md-tertiary border-md-tertiary text-md-on-tertiary' : ($topActive ? 'bg-md-primary-container border-md-primary text-md-on-primary-container' : 'bg-md-surface-container-low border-md-outline-variant text-md-on-surface-variant') }}">
                        {{ $topDone ? '✓' : $topNo }}
                    </span>
                    <span class="text-[11px] whitespace-nowrap {{ $topDone ? 'font-semibold text-md-tertiary' : ($topActive ? 'font-bold text-md-primary' : 'text-md-on-surface-variant') }}">
                        {{ $topStep['label'] }}
                    </span>
                    @if ($idx < count($topSteps) - 1)
                        <span class="h-px flex-1 {{ $topDone ? 'bg-md-tertiary/40' : 'bg-md-outline-variant' }}"></span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Header Laporan: No PPD, Tgl Terima, Tujuan, PJ, Jatuh Tempo & Umur --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Informasi Laporan (Form Fisik Al-Azhar)
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Nomor PPD</span>
                <span class="font-mono font-bold text-md-on-surface text-sm block mt-0.5">
                    {{ $ump->pencairan?->no_ppd ?? '-' }}
                </span>
            </div>
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Tanggal Penerimaan Dana</span>
                <span class="font-semibold text-md-on-surface block mt-0.5 tabular-nums">
                    {{ $ump->tgl_terima?->format('d/m/Y') ?? '-' }}
                </span>
            </div>
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Tujuan Pengajuan</span>
                <span class="font-semibold text-md-on-surface block mt-0.5">{{ $ump->tujuan }}</span>
            </div>
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Penanggung Jawab</span>
                <span class="font-semibold text-md-on-surface block mt-0.5">
                    {{ $ump->pj?->name ?? '-' }}
                    <span class="text-[11px] text-md-on-surface-variant font-normal">({{ $ump->pj?->jabatan ?? '-' }})</span>
                </span>
            </div>
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Jatuh Tempo</span>
                <span class="font-semibold text-md-on-surface block mt-0.5 tabular-nums">
                    {{ $ump->jatuh_tempo ? $ump->jatuh_tempo->format('d/m/Y') : 'Tidak ada tenggat' }}
                </span>
            </div>
            <div>
                <span class="text-md-on-surface-variant block text-[11px]">Umur Pengajuan</span>
                <span class="font-semibold {{ $ump->jatuh_tempo && $ump->status !== 'selesai' && now()->gt($ump->jatuh_tempo) ? 'text-md-error' : 'text-md-on-surface' }} block mt-0.5 tabular-nums">
                    {{ $ump->tgl_terima ? abs((int) now()->diffInDays($ump->tgl_terima)) . ' hari sejak diterima' : '-' }}
                    @if ($ump->jatuh_tempo && $ump->status !== 'selesai' && now()->gt($ump->jatuh_tempo))
                        <span class="text-[11px] font-bold">(Lewat tenggat)</span>
                    @endif
                </span>
            </div>
            @if ($ump->pencairan?->buktiTransfer)
                @php
                    $buktiTfPpd = $ump->pencairan->buktiTransfer;
                @endphp
                <div class="md:col-span-2">
                    <span class="text-md-on-surface-variant block text-[11px]">Bukti Transfer PPD</span>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('lampiran.show', $buktiTfPpd->id) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-md-primary-container px-4 py-2 text-xs font-semibold text-md-on-primary-container hover:bg-md-primary-container/80 transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Lihat Bukti Transfer PPD</span>
                            <span class="rounded-md bg-md-surface-container-lowest/90 px-2 py-0.5 text-[10px] font-bold text-md-primary">v{{ $buktiTfPpd->version }}</span>
                        </a>
                        <span class="text-[11px] text-md-on-surface-variant break-all">{{ $buktiTfPpd->original_name }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- BAGIAN A: JUMLAH DITERIMA --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Bagian A: Jumlah Diterima
        </h2>
        <div class="max-w-sm text-xs">
            <div class="rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low p-4">
                <span class="text-md-on-surface-variant block text-[11px]">Jumlah Dana Diterima (readonly)</span>
                <input
                    type="text"
                    readonly
                    value="Rp {{ number_format($ump->jumlah_total, 0, ',', '.') }}"
                    class="w-full mt-1.5 min-h-[44px] rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-base font-mono font-bold text-md-on-surface px-3 py-2 tabular-nums cursor-not-allowed"
                />
            </div>
        </div>
    </div>

    {{-- BAGIAN B: PENGGUNAAN DANA --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
        <div class="pb-3 border-b border-md-outline-variant/60">
            <h2 class="text-sm font-bold text-md-on-surface">
                Bagian B: Penggunaan Dana
            </h2>
            <p class="text-xs text-md-on-surface-variant mt-0.5">
                Setiap penerima dana mengisi baris pengeluarannya masing-masing; bukti transfer/transaksi diunggah per baris.
            </p>
        </div>

        @php
            $currentUser = auth()->user();
            $canManagePenerima = $isEditable && $currentUser && (
                $ump->pj_id === $currentUser->id
                || $currentUser->is_petugas_input
                || $currentUser->role === 'admin'
                || $currentUser->isKeuangan()
            );
        @endphp

        @if ($canManagePenerima)
            <div class="rounded-xl border border-md-primary-container bg-md-primary-container/30 p-4 space-y-3">
                <div>
                    <span class="text-xs font-bold text-md-on-surface">Penerima Dana Laporan</span>
                    <p class="text-[11px] text-md-on-surface-variant mt-0.5">
                        Pilih siapa saja yang menerima bagian dana dari PPD ini; masing-masing dapat mengisi Penggunaan Dana secara mandiri.
                    </p>
                </div>
                <div x-data="{ search: '' }" class="space-y-2.5">
                    <input
                        type="text"
                        x-model="search"
                        placeholder="Cari nama atau jabatan..."
                        class="hallmark-field"
                    />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-60 overflow-y-auto pr-1">
                        @forelse ($penerimaCandidates as $cand)
                            <label
                                x-show="!search || @js(strtolower($cand['name'].' '.$cand['sub'])).includes(search.toLowerCase())"
                                class="flex items-start gap-2.5 px-2.5 py-2 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant/80 cursor-pointer hover:border-md-primary transition-colors"
                            >
                                <input
                                    type="checkbox"
                                    wire:model="selectedPenerimaIds"
                                    value="{{ $cand['id'] }}"
                                    class="mt-0.5 w-4 h-4 rounded border-md-outline-variant accent-md-primary"
                                />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-medium text-md-on-surface truncate">{{ $cand['name'] }}</span>
                                    @if ($cand['sub'])
                                        <span class="block text-[11px] text-md-on-surface-variant truncate">{{ $cand['sub'] }}</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div class="col-span-full py-3 text-center text-xs text-md-on-surface-variant">
                                Tidak ada pengguna pada divisi ini.
                            </div>
                        @endforelse
                    </div>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span class="text-[11px] text-md-on-surface-variant">{{ count($selectedPenerimaIds) }} penerima dipilih</span>
                        <button
                            type="button"
                            wire:click="syncPenerima"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-4 py-2 rounded-xl bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Simpan Penerima
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @php
            $sections = collect([
                ['key' => 'pj', 'label' => $ump->pj?->name ?? 'Penanggung Jawab', 'sub' => 'Penanggung Jawab Laporan'],
            ]);
            foreach ($ump->penerima->sortBy(fn ($penerimaRow) => $penerimaRow->user?->name ?? '') as $penerimaRow) {
                $sections->push([
                    'key' => (string) $penerimaRow->id,
                    'label' => $penerimaRow->user?->name ?? 'Penerima',
                    'sub' => $penerimaRow->user?->jabatan ?? 'Penerima Dana',
                ]);
            }
        @endphp

        @foreach ($sections as $section)
            @php
                $rows = $itemsByPenerima[$section['key']] ?? [];
                $sectionEditable = $this->canEditSection($section['key']);
                $sectionTotal = (int) collect($rows)->sum('jumlah');
            @endphp
            <div class="rounded-2xl border border-md-outline-variant overflow-hidden" wire:key="ump-section-{{ $section['key'] }}">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-4 py-3 bg-md-surface-container-low border-b border-md-outline-variant/60">
                    <div class="min-w-0">
                        <span class="text-xs font-bold text-md-on-surface">{{ $section['label'] }}</span>
                        <span class="text-[11px] text-md-on-surface-variant ml-1.5">{{ $section['sub'] }}</span>
                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-md-surface-container-high text-md-on-surface-variant">{{ count($rows) }} baris</span>
                    </div>
                    @if ($sectionEditable)
                        <button
                            type="button"
                            wire:click="tambahBaris('{{ $section['key'] }}')"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5 shrink-0 self-start sm:self-auto"
                        >
                            <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Baris</span>
                        </button>
                    @endif
                </div>

                {{-- Mobile cards --}}
                <div class="block lg:hidden space-y-3 p-3">
                    @forelse ($rows as $i => $row)
                        @php
                            $itemModel = $row['id'] ? $ump->items->firstWhere('id', $row['id']) : null;
                            $isEditingRow = $sectionEditable && ($row['is_editing'] ?? empty($row['id']));
                            $rowDisabled = ! $isEditingRow;
                            $rowStateKey = ($row['id'] ?? 'new') . '-' . ($isEditingRow ? 'edit' : 'lock');
                            $inputClass = $rowDisabled
                                ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant/70 cursor-not-allowed'
                                : 'bg-md-surface-container-lowest text-md-on-surface border-md-outline-variant focus:border-md-primary focus:outline-hidden';
                        @endphp
                        <div class="rounded-xl border {{ $isEditingRow && $sectionEditable ? 'border-md-primary/45 bg-md-surface-container-lowest' : 'border-md-outline-variant/80 bg-md-surface-container-low/70' }} p-4 space-y-3" wire:key="m-{{ $section['key'] }}-{{ $i }}-{{ $rowStateKey }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-md-on-surface-variant">Baris {{ $i + 1 }}</span>
                                    @if ($rowDisabled && $row['id'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-md-surface-container-high text-[10px] font-semibold text-md-on-surface-variant">
                                            Terkunci
                                        </span>
                                    @endif
                                </div>
                                @if ($sectionEditable)
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($isEditingRow)
                                            <button
                                                type="button"
                                                wire:click="simpanBaris('{{ $section['key'] }}', {{ $i }})"
                                                wire:loading.attr="disabled"
                                                title="Simpan baris"
                                                aria-label="Simpan baris"
                                                class="min-h-[40px] min-w-[40px] rounded-lg bg-md-tertiary-container hover:bg-md-tertiary-container/80 border border-md-tertiary/25 text-md-on-tertiary-container flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                            >
                                                <svg wire:loading.remove wire:target="simpanBaris('{{ $section['key'] }}', {{ $i }})" class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <svg wire:loading wire:target="simpanBaris('{{ $section['key'] }}', {{ $i }})" class="animate-spin w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                </svg>
                                            </button>
                                            @if (! empty($row['id']))
                                                <button
                                                    type="button"
                                                    wire:click="batalEditBaris('{{ $section['key'] }}', {{ $i }})"
                                                    wire:loading.attr="disabled"
                                                    title="Batal edit"
                                                    aria-label="Batal edit baris"
                                                    class="min-h-[40px] min-w-[40px] rounded-lg bg-md-surface-container hover:bg-md-surface-container-high border border-md-outline-variant text-md-on-surface flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                                >
                                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            @endif
                                        @else
                                            <button
                                                type="button"
                                                wire:click="editBaris('{{ $section['key'] }}', {{ $i }})"
                                                wire:loading.attr="disabled"
                                                title="Edit baris"
                                                aria-label="Edit baris"
                                                class="min-h-[40px] min-w-[40px] rounded-lg bg-md-primary-container hover:bg-md-primary-container/80 border border-md-primary/25 text-md-on-primary-container flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                            >
                                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="hapusBaris('{{ $section['key'] }}', {{ $i }})"
                                            wire:confirm="Hapus baris rincian pengeluaran ini?"
                                            wire:loading.attr="disabled"
                                            title="Hapus baris"
                                            aria-label="Hapus baris"
                                            class="min-h-[40px] min-w-[40px] rounded-lg bg-md-error-container/70 hover:bg-md-error-container border border-md-error/25 text-md-error flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                        >
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">Tanggal Pengeluaran *</label>
                                <input
                                    type="date"
                                    wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.tgl"
                                    {{ $rowDisabled ? 'disabled' : '' }}
                                    class="w-full min-h-[44px] rounded-xl border text-xs px-3 py-2 {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.tgl') border-md-error @enderror"
                                />
                                @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.tgl')
                                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">Rincian Pengeluaran *</label>
                                <input
                                    type="text"
                                    wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.rincian"
                                    placeholder="Contoh: Transport tim ke lokasi"
                                    {{ $rowDisabled ? 'disabled' : '' }}
                                    class="w-full min-h-[44px] rounded-xl border text-xs px-3 py-2 {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.rincian') border-md-error @enderror"
                                />
                                @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.rincian')
                                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">No Bukti (transfer, nota, kuitansi)</label>
                                <input
                                    type="text"
                                    wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.no_bukti"
                                    placeholder="Opsional"
                                    {{ $rowDisabled ? 'disabled' : '' }}
                                    class="w-full min-h-[44px] rounded-xl border text-xs px-3 py-2 {{ $inputClass }}"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">Jumlah (Rp) *</label>
                                <div wire:key="jumlah-m-{{ $section['key'] }}-{{ $i }}-{{ $rowStateKey }}">
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        wire:ignore
                                        value="{{ number_format((int) ($row['jumlah'] ?? 0), 0, ',', '.') }}"
                                        {{ $rowDisabled ? 'disabled' : '' }}
                                        x-on:input="
                                            const raw = $event.target.value.replace(/\D/g, '');
                                            $event.target.value = raw ? Number(raw).toLocaleString('id-ID') : '';
                                            $wire.set('itemsByPenerima.{{ $section['key'] }}.{{ $i }}.jumlah', raw === '' ? 0 : Number(raw), false);
                                        "
                                        x-on:blur="$wire.$commit()"
                                        class="w-full min-h-[44px] rounded-xl border text-xs font-mono px-3 py-2 text-right tabular-nums font-semibold {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.jumlah') border-md-error @enderror"
                                    />
                                </div>
                                @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.jumlah')
                                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <span class="block text-xs font-semibold text-md-on-surface mb-1">Bukti Transfer / Transaksi</span>
                                @include('livewire.ump.partials.item-bukti', [
                                    'section' => $section,
                                    'row' => $row,
                                    'rowIndex' => $i,
                                    'itemModel' => $itemModel,
                                    'sectionEditable' => $sectionEditable,
                                    'isEditingRow' => $isEditingRow,
                                ])
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-md-outline-variant p-6 text-center text-xs text-md-on-surface-variant">
                            Belum ada baris pengeluaran{{ $sectionEditable ? '. Klik "Tambah Baris".' : '.' }}
                        </div>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-md-surface-container-low border-b border-md-outline-variant/80 text-md-on-surface-variant font-semibold">
                            <tr>
                                <th class="py-3 px-3 w-12">No</th>
                                <th class="py-3 px-3">Tanggal Pengeluaran</th>
                                <th class="py-3 px-3">Rincian Pengeluaran</th>
                                <th class="py-3 px-3">No Bukti</th>
                                <th class="py-3 px-3 text-right">Jumlah</th>
                                <th class="py-3 px-3 w-52">Bukti Transaksi</th>
                                <th class="py-3 px-3 text-center w-32">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-md-outline-variant/50">
                            @forelse ($rows as $i => $row)
                                @php
                                    $itemModel = $row['id'] ? $ump->items->firstWhere('id', $row['id']) : null;
                                    $isEditingRow = $sectionEditable && ($row['is_editing'] ?? empty($row['id']));
                                    $rowDisabled = ! $isEditingRow;
                                    $rowStateKey = ($row['id'] ?? 'new') . '-' . ($isEditingRow ? 'edit' : 'lock');
                                    $inputClass = $rowDisabled
                                        ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant/70 cursor-not-allowed'
                                        : 'bg-md-surface-container-lowest text-md-on-surface border-md-outline-variant focus:border-md-primary focus:outline-hidden';
                                @endphp
                                <tr class="align-top {{ $isEditingRow && $sectionEditable ? 'bg-md-primary-container/15' : '' }}" wire:key="d-{{ $section['key'] }}-{{ $i }}-{{ $rowStateKey }}">
                                    <td class="py-3 px-3 font-mono font-bold text-md-on-surface-variant">{{ $i + 1 }}</td>
                                    <td class="py-3 px-3">
                                        <input
                                            type="date"
                                            wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.tgl"
                                            {{ $rowDisabled ? 'disabled' : '' }}
                                            class="w-full min-h-[40px] rounded-lg border text-xs px-2.5 py-1.5 {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.tgl') border-md-error @enderror"
                                        />
                                        @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.tgl')
                                            <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="py-3 px-3">
                                        <input
                                            type="text"
                                            wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.rincian"
                                            placeholder="Rincian pengeluaran"
                                            {{ $rowDisabled ? 'disabled' : '' }}
                                            class="w-full min-h-[40px] rounded-lg border text-xs px-2.5 py-1.5 {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.rincian') border-md-error @enderror"
                                        />
                                        @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.rincian')
                                            <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="py-3 px-3">
                                        <input
                                            type="text"
                                            wire:model="itemsByPenerima.{{ $section['key'] }}.{{ $i }}.no_bukti"
                                            placeholder="transfer / nota / kuitansi"
                                            {{ $rowDisabled ? 'disabled' : '' }}
                                            class="w-full min-h-[40px] rounded-lg border text-xs px-2.5 py-1.5 {{ $inputClass }}"
                                        />
                                    </td>
                                    <td class="py-3 px-3">
                                        <div wire:key="jumlah-d-{{ $section['key'] }}-{{ $i }}-{{ $rowStateKey }}">
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                wire:ignore
                                                value="{{ number_format((int) ($row['jumlah'] ?? 0), 0, ',', '.') }}"
                                                {{ $rowDisabled ? 'disabled' : '' }}
                                                x-on:input="
                                                    const raw = $event.target.value.replace(/\D/g, '');
                                                    $event.target.value = raw ? Number(raw).toLocaleString('id-ID') : '';
                                                    $wire.set('itemsByPenerima.{{ $section['key'] }}.{{ $i }}.jumlah', raw === '' ? 0 : Number(raw), false);
                                                "
                                                x-on:blur="$wire.$commit()"
                                                class="w-full min-h-[40px] rounded-lg border text-xs font-mono px-2.5 py-1.5 text-right tabular-nums font-semibold {{ $inputClass }} @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.jumlah') border-md-error @enderror"
                                            />
                                        </div>
                                        @error('itemsByPenerima.' . $section['key'] . '.' . $i . '.jumlah')
                                            <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="py-3 px-3">
                                        @include('livewire.ump.partials.item-bukti', [
                                            'section' => $section,
                                            'row' => $row,
                                            'rowIndex' => $i,
                                            'itemModel' => $itemModel,
                                            'sectionEditable' => $sectionEditable,
                                            'isEditingRow' => $isEditingRow,
                                        ])
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        @if ($sectionEditable)
                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                @if ($isEditingRow)
                                                    <button
                                                        type="button"
                                                        wire:click="simpanBaris('{{ $section['key'] }}', {{ $i }})"
                                                        wire:loading.attr="disabled"
                                                        title="Simpan baris"
                                                        aria-label="Simpan baris"
                                                        class="w-8 h-8 rounded-lg bg-md-tertiary-container hover:bg-md-tertiary-container/80 border border-md-tertiary/25 text-md-on-tertiary-container flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                                    >
                                                        <svg wire:loading.remove wire:target="simpanBaris('{{ $section['key'] }}', {{ $i }})" class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <svg wire:loading wire:target="simpanBaris('{{ $section['key'] }}', {{ $i }})" class="animate-spin w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                        </svg>
                                                    </button>
                                                    @if (! empty($row['id']))
                                                        <button
                                                            type="button"
                                                            wire:click="batalEditBaris('{{ $section['key'] }}', {{ $i }})"
                                                            wire:loading.attr="disabled"
                                                            title="Batal edit"
                                                            aria-label="Batal edit baris"
                                                            class="w-8 h-8 rounded-lg bg-md-surface-container hover:bg-md-surface-container-high border border-md-outline-variant text-md-on-surface flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                                        >
                                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                                                            </svg>
                                                        </button>
                                                    @endif
                                                @else
                                                    <button
                                                        type="button"
                                                        wire:click="editBaris('{{ $section['key'] }}', {{ $i }})"
                                                        wire:loading.attr="disabled"
                                                        title="Edit baris"
                                                        aria-label="Edit baris"
                                                        class="w-8 h-8 rounded-lg bg-md-primary-container hover:bg-md-primary-container/80 border border-md-primary/25 text-md-on-primary-container flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                                    >
                                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </button>
                                                @endif
                                                <button
                                                    type="button"
                                                    wire:click="hapusBaris('{{ $section['key'] }}', {{ $i }})"
                                                    wire:confirm="Hapus baris rincian pengeluaran ini?"
                                                    wire:loading.attr="disabled"
                                                    title="Hapus baris"
                                                    aria-label="Hapus baris"
                                                    class="w-8 h-8 rounded-lg bg-md-error-container/70 hover:bg-md-error-container border border-md-error/25 text-md-error flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                                                >
                                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-md-on-surface-variant text-xs">
                                        Belum ada baris pengeluaran{{ $sectionEditable ? '. Klik "Tambah Baris".' : '.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-md-surface-container-low border-t border-md-outline-variant">
                                <td colspan="4" class="py-3 px-3 text-right font-bold text-md-on-surface-variant">
                                    Subtotal {{ $section['label'] }}:
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-md-on-surface tabular-nums">
                                    Rp {{ number_format($sectionTotal, 0, ',', '.') }}
                                </td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="flex items-center justify-between gap-3 rounded-xl bg-md-surface-container-low border border-md-outline-variant px-4 py-3 text-xs">
            <span class="font-bold text-md-on-surface">Total Penggunaan Dana</span>
            <span class="font-mono font-bold text-md-on-surface tabular-nums text-sm">Rp {{ number_format($totalPenggunaan, 0, ',', '.') }}</span>
        </div>

        @if ($ump->lampiran->isNotEmpty())
            <div class="pt-3 border-t border-md-outline-variant/60 space-y-2">
                <span class="text-xs font-semibold text-md-on-surface">Lampiran Dokumen Laporan</span>
                <ul class="space-y-1 text-xs">
                    @foreach ($ump->lampiran as $lampiran)
                        <li class="flex items-center gap-2 text-md-on-surface-variant">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 2v6h6" />
                            </svg>
                            <a href="{{ route('lampiran.show', $lampiran->id) }}" target="_blank" class="truncate text-md-primary hover:underline">
                                {{ $lampiran->original_name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- SOFT WARNING: penerima belum mengisi --}}
    @if ($isEditable && ! empty($incompletePenerimaNames))
        <div class="p-3.5 rounded-xl bg-md-warning-container/75 border border-md-warning-outline text-md-on-warning-container text-xs flex items-start gap-2">
            <svg class="w-4 h-4 shrink-0 text-md-warning mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <span>
                Penerima dana berikut belum mengisi baris penggunaan:
                <span class="font-semibold">{{ implode(', ', $incompletePenerimaNames) }}</span>.
                Laporan tetap dapat diajukan, tetapi pastikan laporan tiap penerima sudah lengkap.
            </span>
        </div>
    @endif

    {{-- BAGIAN C: SALDO / DEFISIT --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Bagian C: Saldo / Defisit
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low p-4">
                <span class="text-md-on-surface-variant block text-[11px]">Saldo (Jumlah Diterima - Total Penggunaan)</span>
                <span class="block mt-1 font-mono text-base font-bold tabular-nums {{ $defisit ? 'text-md-error' : 'text-md-tertiary' }}">
                    Rp {{ number_format($selisih, 0, ',', '.') }}
                </span>
            </div>
            <div class="rounded-xl border p-4 {{ $defisit ? 'border-md-error/35 bg-md-error-container/50' : 'border-md-outline-variant/80 bg-md-surface-container-low' }}">
                <span class="block text-[11px] {{ $defisit ? 'text-md-on-error-container' : 'text-md-on-surface-variant' }}">Status Penggunaan</span>
                @if ($defisit)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold border border-md-error/35 bg-md-error-container text-md-on-error-container mt-1">
                        DEFISIT: Penggunaan melebihi penerimaan
                    </span>
                    <div class="mt-3">
                        <label for="catatanKekurangan" class="block text-xs font-semibold text-md-on-error-container mb-1">
                            Catatan Kekurangan Dana (wajib) *
                        </label>
                        <textarea
                            id="catatanKekurangan"
                            wire:model="catatanKekurangan"
                            rows="2"
                            {{ $isEditable ? '' : 'disabled' }}
                            placeholder="Jelaskan alasan penggunaan melebihi dana diterima..."
                            class="hallmark-field min-h-[72px] py-2 border-md-error/40 @error('catatanKekurangan') border-md-error @enderror"
                        ></textarea>
                        @error('catatanKekurangan')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <span class="block mt-1 text-base font-bold text-md-tertiary">Penggunaan dalam batas dana diterima</span>
                @endif
            </div>
        </div>
    </div>

    {{-- BAGIAN D: PEMBULATAN NOMINAL --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Bagian D: Pembulatan Nominal
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low p-4">
                <span class="text-md-on-surface-variant block text-[11px]">Pembulatan Kelipatan Rp 1.000 (terdekat)</span>
                <span class="block mt-1 font-mono text-base font-bold text-md-on-surface tabular-nums">
                    Rp {{ number_format($pembulatan, 0, ',', '.') }}
                </span>
            </div>
            <div class="rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low p-4 text-md-on-surface-variant leading-relaxed">
                Pembulatan dihitung dari saldo terhadap kelipatan Rp 1.000 terdekat (dapat dikonfigurasi pada pengaturan
                <span class="font-mono font-semibold text-md-on-surface">pembulatan.kelipatan</span>). Nilai tersimpan pada record Laporan saat draft disimpan.
            </div>
        </div>
    </div>

    {{-- KONFIRMASI TANDA TANGAN DIGITAL (PROXY TU) --}}
    @include('livewire.partials.pending-signature-panel', ['pendingSignatureApprovals' => $pendingSignatureApprovals])

    {{-- STEPPER TIMELINE PERSETUJUAN UMP (FR-UMP-4) --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Alur Tanda Tangan Berjenjang
        </h2>

        <div class="flex flex-col lg:flex-row lg:items-start gap-3">
            @php
                $steps = [
                    ['label' => 'Tanda Tangan PJ', 'sub' => 'Penanggung Jawab'],
                    ['label' => 'Diperiksa Oleh', 'sub' => 'Kadiv / Manager PJ / TU'],
                    ['label' => 'Verifikasi Keuangan', 'sub' => 'Keuangan / TU'],
                    ['label' => 'TTD Manager Keuangan', 'sub' => 'Manager Keuangan'],
                    ['label' => 'TTD Kepala Keuangan', 'sub' => 'Kepala Divisi Keuangan'],
                    ['label' => 'Selesai', 'sub' => 'Realisasi dicatat'],
                ];
            @endphp
            @foreach ($steps as $idx => $step)
                @php
                    $stepNo = $idx + 1;
                    $isDone = $ump->status !== 'dibatalkan' && $stepProgress >= $stepNo;
                    $isActive = $ump->status !== 'dibatalkan' && $stepProgress === $idx;
                @endphp
                <div class="flex-1 flex items-start gap-2.5 {{ $idx < count($steps) - 1 ? 'lg:border-r border-md-outline-variant/70 lg:pr-3' : '' }}">
                    <span class="w-7 h-7 shrink-0 rounded-full text-[11px] font-bold flex items-center justify-center border {{ $isDone ? 'bg-md-tertiary border-md-tertiary text-md-on-tertiary' : ($isActive ? 'bg-md-primary-container border-md-primary text-md-on-primary-container' : 'bg-md-surface-container-low border-md-outline-variant text-md-on-surface-variant') }}">
                        {{ $isDone ? '✓' : $stepNo }}
                    </span>
                    <div class="min-w-0">
                        <span class="block text-xs font-semibold {{ $isDone ? 'text-md-tertiary' : ($isActive ? 'text-md-primary' : 'text-md-on-surface-variant') }}">
                            {{ $step['label'] }}
                        </span>
                        <span class="block text-[11px] text-md-on-surface-variant">{{ $step['sub'] }}</span>
                        @if ($isDone)
                            <span class="block text-[11px] font-semibold text-md-tertiary mt-0.5">Selesai</span>
                        @elseif ($isActive)
                            <span class="block text-[11px] font-semibold text-md-primary mt-0.5">Tahap berjalan</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if ($ump->approvals->isNotEmpty())
            <div class="pt-3 border-t border-md-outline-variant/60 space-y-1.5 text-xs">
                @foreach ($ump->approvals->sortBy('id') as $approval)
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-md-on-surface-variant">
                            <span class="font-semibold text-md-on-surface">{{ $approval->tahap }}</span>
                            - {{ $approval->keputusan }} oleh {{ $approval->signer_name ?? '-' }}
                            @if ($approval->isPendingSignatureConfirmation())
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-md-warning-container text-md-on-warning-container">
                                    Menunggu TTD Pejabat ({{ $approval->expectedSigner?->name ?? 'Pejabat' }})
                                </span>
                            @endif
                        </span>
                        <span class="text-md-on-surface-variant tabular-nums shrink-0">
                            {{ $approval->signed_at?->format('d/m/Y H:i') }}
                        </span>
                    </div>
                    @if ($approval->catatan)
                        <p class="text-[11px] text-md-on-surface-variant pl-2.5 border-l-2 border-md-outline-variant">{{ $approval->catatan }}</p>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- PANEL AKSI PERSETUJUAN --}}
    @if ($canApprove)
        <div class="bg-md-surface-container-lowest rounded-2xl border-2 border-md-primary-container p-5 space-y-3">
            <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
                Panel Persetujuan Laporan
            </h2>
            <p class="text-xs text-md-on-surface-variant">
                Anda berwenang memproses tahap
                <span class="font-semibold text-md-on-surface">{{ $this->getStatusBadge($ump->status)['label'] }}</span>.
            </p>
            @include('livewire.partials.approval-read-carefully-warning', [
                'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh rincian penggunaan dana, saldo/kekurangan, nomor bukti, serta lampiran nota Laporan dengan teliti sebelum menyetujui.',
            ])
            <div class="flex items-center gap-2.5 flex-wrap pt-1">
                <button
                    type="button"
                    wire:click="openApproval('setuju')"
                    class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Setuju
                </button>
                <button
                    type="button"
                    wire:click="openApproval('perbaikan')"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-warning-outline bg-md-warning-container text-md-on-warning-container hover:bg-md-warning-container/80 text-xs font-semibold transition-colors cursor-pointer"
                >
                    Minta Perbaikan
                </button>
                <button
                    type="button"
                    wire:click="openApproval('batal')"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-error/35 bg-md-surface-container-lowest text-xs font-semibold text-md-error hover:bg-md-error-container/50 transition-colors cursor-pointer"
                >
                    Void
                </button>
            </div>
        </div>
    @endif

    {{-- MODAL PERSETUJUAN --}}
    @if ($showApprovalModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim backdrop-blur-xs transition-opacity duration-300 ease-m3-standard"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Aksi Laporan"
        >
            <div
                class="bg-md-surface-container-lowest rounded-3xl border border-md-outline-variant shadow-lg max-w-md w-full overflow-hidden transition-all duration-300 ease-m3-emphasized-decel"
                @click.outside="$wire.closeApprovalModal()"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/60 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-md-on-surface">
                        @if ($approvalAction === 'setuju')
                            Konfirmasi Persetujuan Laporan
                        @elseif ($approvalAction === 'perbaikan')
                            Minta Perbaikan Laporan
                        @else
                            Konfirmasi Void Laporan
                        @endif
                    </h2>
                    <button
                        type="button"
                        wire:click="closeApprovalModal"
                        aria-label="Tutup dialog"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    wire:submit="submitApproval"
                    action="#"
                    onsubmit="return false;"
                    class="p-6 space-y-4"
                >
                    <p class="text-xs text-md-on-surface-variant">
                        @if ($approvalAction === 'setuju')
                            Persetujuan dicatat dengan nama dan jabatan Anda pada tahap berjalan.
                        @elseif ($approvalAction === 'perbaikan')
                            Laporan kembali ke Penanggung Jawab untuk perbaikan.
                        @else
                            Laporan yang di-void tidak dapat diproses lebih lanjut.
                        @endif
                    </p>

                    @if ($approvalAction === 'setuju')
                        @include('livewire.partials.approval-read-carefully-warning', [
                            'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh rincian penggunaan dana, saldo/kekurangan, dan bukti transaksi Laporan ini dengan teliti sebelum menyetujui.',
                        ])
                    @endif

                    <div>
                        <label for="approvalNotes" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Catatan {{ $approvalAction === 'setuju' ? '(Opsional)' : '*' }}
                        </label>
                        <textarea
                            id="approvalNotes"
                            wire:model="approvalNotes"
                            rows="3"
                            placeholder="Tuliskan catatan di sini..."
                            class="hallmark-field min-h-[84px] py-2 @error('approvalNotes') border-md-error @enderror"
                        ></textarea>
                        @error('approvalNotes')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/60 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeApprovalModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-5 py-2.5 rounded-full text-xs font-semibold transition-all cursor-pointer m3-press inline-flex items-center gap-1.5 {{ $approvalAction === 'setuju' ? 'bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary' : ($approvalAction === 'perbaikan' ? 'bg-md-warning hover:bg-md-warning/90 text-md-on-primary' : 'bg-md-error hover:bg-md-error/90 text-md-on-error') }}"
                        >
                            <span wire:loading.remove wire:target="submitApproval">Konfirmasi</span>
                            <span wire:loading.inline-flex wire:target="submitApproval" class="items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Memproses...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Tombol Aksi --}}
    <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
        <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
            Aksi Dokumen Laporan
        </h2>
        @if ($isEditable)
            <div class="sticky bottom-3 z-20 rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest/95 backdrop-blur-xs px-4 py-3 shadow-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs">
                    <div>
                        <span class="text-md-on-surface-variant">Diterima:</span>
                        <strong class="font-mono text-md-on-surface tabular-nums">Rp {{ number_format((int) $ump->jumlah_total, 0, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="text-md-on-surface-variant">Realisasi:</span>
                        <strong class="font-mono text-md-primary tabular-nums">Rp {{ number_format($totalPenggunaan, 0, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="text-md-on-surface-variant">Saldo:</span>
                        <strong class="font-mono tabular-nums {{ $defisit ? 'text-md-error' : 'text-md-tertiary' }}">Rp {{ number_format($selisih, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        type="button"
                        wire:click="simpanDraft"
                        wire:loading.attr="disabled"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-md-surface-container-high hover:bg-md-primary-container text-md-on-surface hover:text-md-on-primary-container text-xs font-semibold transition-colors cursor-pointer disabled:opacity-60 m3-press inline-flex items-center gap-2"
                    >
                        <span>Simpan Draft</span>
                    </button>
                    <button
                        type="button"
                        wire:click="ajukanUMP"
                        wire:loading.attr="disabled"
                        class="min-h-[44px] px-5 py-2 rounded-full bg-md-tertiary hover:bg-md-tertiary/90 text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer disabled:opacity-60 m3-press inline-flex items-center gap-2"
                    >
                        <span>Ajukan / Tanda Tangan PJ</span>
                    </button>
                </div>
            </div>
        @endif

        @if ($isEditable)
            <p class="text-xs text-md-on-surface-variant">
                Simpan draft untuk memperbarui saldo, kekurangan, dan pembulatan. Ajukan setelah seluruh baris pengeluaran lengkap.
            </p>
        @else
            <p class="text-xs text-md-on-surface-variant">
                Laporan berstatus <span class="font-semibold text-md-on-surface">{{ $this->getStatusBadge($ump->status)['label'] }}</span>.
                Form tidak dapat diubah; hubungi Bagian Keuangan untuk perubahan.
            </p>
        @endif
    </div>
</div>
