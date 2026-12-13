<div class="space-y-5">
    {{-- Header + Inline Tabular Summary Strip --}}
    <header class="space-y-4 border-b border-md-outline-variant pb-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                    Pencairan PPD (Perintah Pencairan Dana)
                </h1>
            </div>
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                @if (! $canManage)
                    <span class="inline-flex items-center rounded-lg bg-md-surface-container-low px-3 py-1.5 text-xs font-medium text-md-on-surface-variant">
                        Mode Baca Saja
                    </span>
                @endif
                <button
                    type="button"
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    class="hallmark-control inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-md-tertiary px-5 text-xs font-semibold text-md-on-tertiary hover:bg-md-tertiary-hover transition-colors cursor-pointer whitespace-nowrap"
                >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Export Excel PPD</span>
                </button>
            </div>
        </div>

        {{-- Unified Ledger Readout (replaces 4 separate stat cards) --}}
        <dl class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <dt class="text-md-on-surface-variant">Total Berkas PPD</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-on-surface tabular-nums">{{ number_format($totalPpd, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Total Dana Dicairkan</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-tertiary tabular-nums">Rp {{ number_format($totalNominal, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Laporan Berjalan</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-on-warning-container tabular-nums">{{ number_format($umpBerjalan, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Laporan Tuntas Selesai</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-primary tabular-nums">{{ number_format($umpSelesai, 0, ',', '.') }}</dd>
            </div>
        </dl>
    </header>

    {{-- Flash Message --}}
    @if (session()->has('success'))
        <p role="status" class="rounded-xl bg-md-tertiary-container px-4 py-3 text-sm font-medium text-md-on-tertiary-container">
            {{ session('success') }}
        </p>
    @endif

    {{-- Focused PPD Banner (when ?ppd=ID) --}}
    @if ($ppd)
        <section class="space-y-3 rounded-2xl border border-md-primary/40 bg-md-surface-container-lowest p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="break-all font-mono text-base font-bold text-md-primary">{{ $ppd->no_ppd }}</h2>
                    <p class="text-sm font-medium text-md-on-surface">{{ $ppd->permohonan->nama_kegiatan }}</p>
                    <p class="mt-1 font-mono text-sm tabular-nums text-md-on-surface-variant">
                        Rp {{ number_format($ppd->jumlah, 0, ',', '.') }} · {{ $ppd->tgl_cair?->format('d/m/Y') }}
                    </p>
                </div>
                <a href="{{ route('pencairan.index') }}" wire:navigate class="hallmark-control inline-flex min-h-[44px] items-center text-xs font-semibold text-md-primary hover:underline underline-offset-4">
                    Tutup detail PPD
                </a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pencairan.cetak-pdf', $ppd->id) }}" class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low whitespace-nowrap">
                    Buka PDF PPD
                </a>
                @if ($ppd->buktiTransfer)
                    <a
                        href="{{ route('lampiran.show', $ppd->buktiTransfer->id) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hallmark-control inline-flex min-h-[44px] items-center gap-1.5 rounded-lg bg-md-primary-container px-4 text-xs font-semibold text-md-on-primary-container hover:bg-md-surface-container-high transition-colors whitespace-nowrap"
                    >
                        <span>Lihat Bukti TF</span>
                        <span class="rounded-sm bg-md-surface-container-lowest px-1.5 py-0.5 text-[11px] font-bold text-md-primary tabular-nums">v{{ $ppd->buktiTransfer->version }}</span>
                    </a>
                @elseif ($ppd->status === 'dicairkan')
                    <span class="inline-flex min-h-[44px] items-center rounded-lg bg-md-surface-container-low px-3.5 text-xs font-medium text-md-on-surface-variant">
                        Belum Ada Bukti TF
                    </span>
                @endif
                @if ($canManageBuktiTransfer && $ppd->status === 'dicairkan')
                    <button
                        type="button"
                        wire:click="bukaModalBuktiTransfer({{ $ppd->id }})"
                        class="hallmark-control inline-flex min-h-[44px] items-center {{ $ppd->buktiTransfer ? 'rounded-lg border border-md-outline text-md-primary hover:bg-md-surface-container-low' : 'rounded-full bg-md-primary text-md-on-primary hover:bg-md-primary-hover' }} px-4 text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                    >
                        {{ $ppd->buktiTransfer ? 'Ganti TF' : 'Unggah Bukti TF' }}
                    </button>
                @endif
                @foreach ($ppd->lampiran->where('jenis', '!=', 'bukti_transfer') as $lampiran)
                    <a href="{{ route('lampiran.show', $lampiran->id) }}" class="hallmark-control inline-flex min-h-[44px] max-w-full items-center break-all rounded-lg border border-md-outline-variant px-4 text-xs text-md-primary hover:bg-md-surface-container-low">
                        {{ $lampiran->original_name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Unified Filter Bar --}}
    <section aria-label="Filter Pencairan" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-semibold text-md-primary">Filter Pencairan</h2>
            <button
                type="button"
                wire:click="resetFilters"
                class="hallmark-control text-xs font-semibold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4 cursor-pointer"
            >
                Reset Filter
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
                <label for="ppd-search" class="block text-xs font-medium text-md-on-surface-variant mb-1">Cari No PPD / Pengajuan / Kegiatan / PJ</label>
                <input
                    id="ppd-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Nomor PPD, No. Pengajuan, Kegiatan, atau Nama…"
                    class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-3 text-md-on-surface"
                />
            </div>

            <div>
                <label for="ppd-status" class="block text-xs font-medium text-md-on-surface-variant mb-1">Status Pencairan</label>
                <select
                    id="ppd-status"
                    wire:model.live="statusFilter"
                    class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-3 text-md-on-surface"
                >
                    <option value="">Semua Status PPD</option>
                    <option value="dicairkan">Dicairkan</option>
                    <option value="dibatalkan">Void</option>
                </select>
            </div>

            <div>
                <label for="ppd-ump-status" class="block text-xs font-medium text-md-on-surface-variant mb-1">Status Laporan</label>
                <select
                    id="ppd-ump-status"
                    wire:model.live="umpStatusFilter"
                    class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-3 text-md-on-surface"
                >
                    <option value="">Semua Status Laporan</option>
                    <option value="draft">Draft</option>
                    <option value="perlu_perbaikan">Perlu Perbaikan</option>
                    <option value="ttd_pj">Menunggu Diperiksa</option>
                    <option value="ttd_manager_keuangan">Verifikasi / TTD Mgr Keuangan</option>
                    <option value="ttd_kepala_keuangan">Menunggu TTD Kepala Keuangan</option>
                    <option value="selesai">Selesai (LPJ Tuntas)</option>
                    <option value="dibatalkan">Void</option>
                </select>
            </div>

            <div>
                <label for="ppd-sumber" class="block text-xs font-medium text-md-on-surface-variant mb-1">Sumber Dana</label>
                <select
                    id="ppd-sumber"
                    wire:model.live="sumberDanaFilter"
                    class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-3 text-md-on-surface"
                >
                    <option value="">Semua Sumber Dana</option>
                    @foreach ($sumberDanas as $sd)
                        <option value="{{ $sd->id }}">{{ $sd->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Unit / Divisi</label>
                <x-searchable-select
                    wire:model.live="unitFilter"
                    :options="$units"
                    placeholder="Semua Unit"
                    null-label="Semua Unit"
                    search-placeholder="Cari unit atau divisi…"
                />
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="ppd-bulan" class="block text-xs font-medium text-md-on-surface-variant mb-1">Bulan Cair</label>
                    <select
                        id="ppd-bulan"
                        wire:model.live="bulanFilter"
                        class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-2.5 text-md-on-surface"
                    >
                        <option value="">Semua Bulan</option>
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ppd-tahun" class="block text-xs font-medium text-md-on-surface-variant mb-1">Tahun Cair</label>
                    <select
                        id="ppd-tahun"
                        wire:model.live="tahunFilter"
                        class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest px-2.5 text-md-on-surface"
                    >
                        <option value="">Semua Tahun</option>
                        @foreach ($daftarTahun as $th)
                            <option value="{{ $th }}">{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="search,statusFilter,umpStatusFilter,sumberDanaFilter,unitFilter,bulanFilter,tahunFilter,resetFilters" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui daftar pencairan…
        </div>

        {{-- Mobile Compact Ledger List (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @forelse ($pencairans as $item)
                @php
                    $ump = $item->ump;
                    $isBatal = $item->status === 'dibatalkan';
                    $buktiTf = $item->buktiTransfer;
                @endphp
                <li wire:key="pencairan-card-{{ $item->id }}" class="p-4 space-y-2.5 {{ $isBatal ? 'opacity-65 bg-md-surface-container-low/60' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('pencairan.index', ['ppd' => $item->id]) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary underline underline-offset-4 break-all">
                                {{ $item->no_ppd }}
                            </a>
                            <p class="mt-0.5 text-sm font-semibold text-md-on-surface leading-snug break-words">{{ $item->permohonan?->nama_kegiatan ?? '-' }}</p>
                            <a href="{{ route('permohonan.detail', $item->permohonan_id) }}" wire:navigate class="font-mono text-[11px] text-md-primary hover:underline">
                                {{ $item->permohonan?->no_pengajuan ?? '-' }}
                            </a>
                        </div>
                        <div class="shrink-0 text-right font-mono tabular-nums">
                            <div class="text-sm font-bold text-md-on-surface">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</div>
                            <div class="text-[11px] text-md-on-surface-variant">{{ \Carbon\Carbon::parse($item->tgl_cair)->format('d/m/Y') }}</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-md-on-surface-variant">
                        <span>{{ $item->permohonan?->unit?->nama ?? '-' }}</span>
                        <span>PJ: {{ $ump?->pj?->name ?? ($item->permohonan?->user?->name ?? '-') }}</span>
                        <span class="inline-flex items-center gap-1.5 font-medium {{ $isBatal ? 'text-md-error' : 'text-md-tertiary' }}">
                            <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $isBatal ? 'bg-md-error' : 'bg-md-tertiary' }}"></span>
                            {{ $isBatal ? 'Void' : 'Dicairkan' }}
                        </span>
                        @if ($ump)
                            <a href="{{ route('ump.detail', $ump->id) }}" wire:navigate class="rounded-sm bg-md-primary-container px-1.5 py-0.5 text-[11px] font-medium text-md-on-primary-container">
                                Laporan: {{ \App\Models\Ump::statusBadge($ump->status, $ump)['label'] }}
                            </a>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                        <div>
                            @if ($buktiTf)
                                <span class="text-[11px] font-medium text-md-tertiary">TF v{{ $buktiTf->version }}</span>
                            @elseif (! $isBatal)
                                <span class="text-[11px] text-md-on-surface-variant">Belum Ada Bukti TF</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('pencairan.cetak-pdf', $item->id) }}" target="_blank" class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-outline-variant px-3 text-xs font-semibold text-md-on-surface whitespace-nowrap">
                                PDF
                            </a>
                            @if ($buktiTf)
                                <a href="{{ route('lampiran.show', $buktiTf->id) }}" target="_blank" rel="noopener noreferrer" class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg bg-md-primary-container px-3 text-xs font-semibold text-md-on-primary-container whitespace-nowrap">
                                    Lihat Bukti TF
                                </a>
                            @endif
                            @if ($canManageBuktiTransfer && ! $isBatal)
                                <button type="button" wire:click="bukaModalBuktiTransfer({{ $item->id }})" class="hallmark-control inline-flex min-h-[44px] items-center {{ $buktiTf ? 'rounded-lg border border-md-outline text-md-primary' : 'rounded-full bg-md-primary text-md-on-primary' }} px-3.5 text-xs font-semibold cursor-pointer whitespace-nowrap">
                                    {{ $buktiTf ? 'Ganti TF' : 'Unggah Bukti TF' }}
                                </button>
                            @endif
                            @if ($canManage && ! $isBatal && ($ump?->status !== 'selesai'))
                                <button type="button" wire:click="bukaModalBatal({{ $item->id }})" class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-error px-3 text-xs font-semibold text-md-error cursor-pointer whitespace-nowrap">
                                    Void
                                </button>
                            @endif
                        </div>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-xs text-md-on-surface-variant">
                    Tidak ada data pencairan PPD yang sesuai kriteria.
                </li>
            @endforelse
        </ul>

        {{-- Desktop Financial Ledger Table (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs text-md-on-surface">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[15%]">No. PPD &amp; Tgl</th>
                        <th scope="col" class="py-3 px-3 w-[23%]">Permohonan &amp; Kegiatan</th>
                        <th scope="col" class="py-3 px-3 w-[14%]">Unit &amp; PJ</th>
                        <th scope="col" class="py-3 pl-3 pr-6 text-right w-[13%]">Nominal PPD</th>
                        <th scope="col" class="py-3 pl-4 pr-3 w-[14%]">Status PPD &amp; Laporan</th>
                        <th scope="col" class="py-3 px-3 w-[12%]">Bukti TF</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[9%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @forelse ($pencairans as $item)
                        @php
                            $ump = $item->ump;
                            $isBatal = $item->status === 'dibatalkan';
                            $buktiTf = $item->buktiTransfer;
                        @endphp
                        <tr wire:key="pencairan-row-{{ $item->id }}" class="align-top transition-colors hover:bg-md-surface-container-low/55 {{ $isBatal ? 'opacity-65 bg-md-surface-container-low/40' : '' }}">
                            <td class="py-3.5 pl-5 pr-3">
                                <a href="{{ route('pencairan.index', ['ppd' => $item->id]) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all">
                                    {{ $item->no_ppd }}
                                </a>
                                <div class="mt-0.5 text-[11px] text-md-on-surface-variant tabular-nums">
                                    {{ \Carbon\Carbon::parse($item->tgl_cair)->format('d M Y') }}
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <a href="{{ route('permohonan.detail', $item->permohonan_id) }}" wire:navigate class="hallmark-control font-mono text-[11px] font-semibold text-md-primary hover:underline">
                                    {{ $item->permohonan?->no_pengajuan ?? '-' }}
                                </a>
                                <p class="mt-0.5 text-sm font-medium text-md-on-surface leading-snug break-words">
                                    {{ $item->permohonan?->nama_kegiatan ?? '-' }}
                                </p>
                                @if ($item->permohonan?->sumberDana)
                                    <span class="mt-1 inline-block rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[10px] font-medium text-md-on-surface-variant">
                                        {{ $item->permohonan->sumberDana->nama }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="font-medium text-md-on-surface truncate">{{ $item->permohonan?->unit?->nama ?? '-' }}</div>
                                <div class="mt-0.5 text-md-on-surface-variant truncate">PJ: {{ $ump?->pj?->name ?? ($item->permohonan?->user?->name ?? '-') }}</div>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right font-mono text-sm font-bold tabular-nums text-md-on-surface whitespace-nowrap">
                                Rp {{ number_format($item->jumlah, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 pl-4 pr-3 space-y-1.5">
                                <div class="inline-flex items-center gap-1.5 font-medium {{ $isBatal ? 'text-md-error' : 'text-md-tertiary' }}">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $isBatal ? 'bg-md-error' : 'bg-md-tertiary' }}"></span>
                                    <span>{{ $isBatal ? 'Void' : 'Dicairkan' }}</span>
                                </div>
                                @if ($ump)
                                    <div>
                                        <a href="{{ route('ump.detail', $ump->id) }}" wire:navigate class="hallmark-control inline-flex items-center rounded-sm px-1.5 py-0.5 text-[11px] font-medium hover:underline {{ $ump->status === 'selesai' ? 'bg-md-tertiary-container text-md-on-tertiary-container' : 'bg-md-warning-container text-md-on-warning-container' }}">
                                            {{ \App\Models\Ump::statusBadge($ump->status, $ump)['label'] }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="flex flex-col items-start gap-1">
                                    @if ($buktiTf)
                                        <a href="{{ route('lampiran.show', $buktiTf->id) }}" target="_blank" rel="noopener noreferrer" title="{{ $buktiTf->original_name }}" class="hallmark-control inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-[11px] font-semibold text-md-on-primary-container hover:bg-md-surface-container-high whitespace-nowrap">
                                            <span>Lihat Bukti TF</span>
                                            <span class="tabular-nums">v{{ $buktiTf->version }}</span>
                                        </a>
                                        @if ($canManageBuktiTransfer && ! $isBatal)
                                            <button type="button" wire:click="bukaModalBuktiTransfer({{ $item->id }})" class="hallmark-control text-[11px] font-semibold text-md-primary hover:underline cursor-pointer">
                                                Ganti TF
                                            </button>
                                        @endif
                                    @elseif (! $isBatal)
                                        <span class="text-[11px] text-md-on-surface-variant">Belum Ada Bukti TF</span>
                                        @if ($canManageBuktiTransfer)
                                            <button type="button" wire:click="bukaModalBuktiTransfer({{ $item->id }})" class="hallmark-control inline-flex items-center rounded-lg bg-md-primary px-2.5 py-1 text-[11px] font-semibold text-md-on-primary hover:bg-md-primary-hover cursor-pointer whitespace-nowrap">
                                                Unggah Bukti TF
                                            </button>
                                        @endif
                                    @else
                                        <span class="text-md-on-surface-variant">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('pencairan.cetak-pdf', $item->id) }}" target="_blank" class="hallmark-control inline-flex min-h-[36px] items-center rounded-lg border border-md-outline-variant px-2.5 text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low" title="Cetak PDF PPD">
                                        PDF
                                    </a>
                                    @if ($canManage && ! $isBatal && ($ump?->status !== 'selesai'))
                                        <button type="button" wire:click="bukaModalBatal({{ $item->id }})" class="hallmark-control inline-flex min-h-[36px] items-center rounded-lg px-2 text-xs font-semibold text-md-error hover:bg-md-error-container/40 cursor-pointer" title="Void PPD">
                                            Void
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-md-on-surface-variant text-sm">
                                Tidak ada data pencairan PPD yang sesuai kriteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pencairans->hasPages())
            <div class="p-4 border-t border-md-outline-variant">
                {{ $pencairans->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Unggah / Perbarui Bukti Transfer PPD --}}
    @if ($buktiTransferModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-md-scrim flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-bukti-tf-title">
            <div
                @click.outside="$wire.tutupModalBuktiTransfer()"
                class="bg-md-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-lg border border-md-outline-variant space-y-4"
            >
                <div class="flex items-start justify-between gap-3 border-b border-md-outline-variant/80 pb-3">
                    <div>
                        <h2 id="modal-bukti-tf-title" class="text-base font-bold text-md-primary">
                            {{ $buktiTransferHasExisting ? 'Perbarui Bukti Transfer PPD' : 'Unggah Bukti Transfer PPD' }}
                        </h2>
                        <p class="text-xs text-md-on-surface-variant font-mono mt-0.5">{{ $buktiTransferNoPpd }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="tutupModalBuktiTransfer"
                        aria-label="Tutup modal"
                        class="hallmark-control min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-md-on-surface-variant hover:bg-md-surface-container cursor-pointer"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="simpanBuktiTransfer" class="space-y-4">
                    <div>
                        <label for="indexBuktiTransferFile" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Berkas Bukti Transfer (PDF, JPG, PNG, WEBP) <span class="text-md-error">*</span>
                        </label>
                        <input
                            type="file"
                            id="indexBuktiTransferFile"
                            wire:model="buktiTransferFile"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            aria-invalid="{{ $errors->has('buktiTransferFile') ? 'true' : 'false' }}"
                            class="hallmark-field w-full min-h-[44px] text-xs rounded-xl bg-md-surface-container-lowest text-md-on-surface file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-md-primary-container file:text-md-on-primary-container file:font-semibold cursor-pointer"
                        />
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Maksimal {{ $maxLampiranLabel }}. Unggahan baru otomatis menambah nomor versi.
                        </p>
                        <div wire:loading.flex wire:target="buktiTransferFile" class="mt-1.5 items-center gap-1.5 text-xs font-medium text-md-primary">
                            <span>Mengunggah berkas…</span>
                        </div>
                        @error('buktiTransferFile')
                            <p role="alert" class="text-xs text-md-error font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-md-outline-variant/80">
                        <button
                            type="button"
                            wire:click="tutupModalBuktiTransfer"
                            class="hallmark-control min-h-[44px] px-4 rounded-lg border border-md-outline text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="simpanBuktiTransfer,buktiTransferFile"
                            class="hallmark-control min-h-[44px] px-5 rounded-full text-xs font-semibold text-md-on-primary bg-md-primary hover:bg-md-primary-hover transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <span wire:loading.remove wire:target="simpanBuktiTransfer">Simpan Bukti TF</span>
                            <span wire:loading wire:target="simpanBuktiTransfer">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Void PPD --}}
    @if ($batalModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-md-scrim flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-void-ppd-title">
            <div class="bg-md-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-lg border border-md-outline-variant space-y-4">
                <div class="border-b border-md-outline-variant/80 pb-3">
                    <h2 id="modal-void-ppd-title" class="text-base font-bold text-md-error">Void Pencairan PPD</h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">Tindakan ini tidak dapat diurungkan.</p>
                </div>

                <p class="text-xs text-md-on-surface leading-relaxed">
                    Nomor PPD tidak dapat dihapus, melainkan ditandai Void. Permohonan dana terkait akan dikembalikan ke status <strong>Disetujui Keuangan</strong>.
                </p>

                <div>
                    <label for="alasan-void-ppd" class="block text-xs font-semibold text-md-on-surface mb-1">Alasan Void <span class="text-md-error">*</span></label>
                    <textarea
                        id="alasan-void-ppd"
                        wire:model="alasanBatal"
                        rows="3"
                        aria-invalid="{{ $errors->has('alasanBatal') ? 'true' : 'false' }}"
                        placeholder="Tuliskan alasan void pencairan secara rinci…"
                        class="hallmark-field w-full text-sm rounded-xl bg-md-surface-container-lowest p-3 text-md-on-surface"
                    ></textarea>
                    @error('alasanBatal')
                        <p role="alert" class="text-xs text-md-error font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-md-outline-variant/80">
                    <button
                        type="button"
                        wire:click="tutupModalBatal"
                        class="hallmark-control min-h-[44px] px-4 rounded-lg border border-md-outline text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="prosesBatal"
                        wire:loading.attr="disabled"
                        class="hallmark-control min-h-[44px] px-5 rounded-full text-xs font-semibold text-md-on-error bg-md-error hover:bg-md-error-hover transition-colors cursor-pointer whitespace-nowrap"
                    >
                        Konfirmasi Void
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
