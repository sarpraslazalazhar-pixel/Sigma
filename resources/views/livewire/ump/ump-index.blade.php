<div class="space-y-5">
    {{-- Header + Compact Financial Readout --}}
    <header class="space-y-4 border-b border-md-outline-variant pb-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Laporan
            </h1>
        </div>

        <dl class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <dt class="text-md-on-surface-variant">Total Laporan Berjalan</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-primary tabular-nums">{{ number_format($metrics['berjalan'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Total Dana Diterima</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-on-surface tabular-nums">Rp {{ number_format($metrics['diterima'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Total Realisasi Penggunaan</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-tertiary tabular-nums">
                    Rp {{ number_format($metrics['realisasi'], 0, ',', '.') }}
                    <span class="sr-only">Akumulasi realisasi penggunaan</span>
                </dd>
            </div>
            <div>
                <dt class="text-md-on-surface-variant">Saldo Tersisa</dt>
                <dd class="mt-0.5 font-mono text-base font-bold text-md-primary tabular-nums">Rp {{ number_format($metrics['saldo'], 0, ',', '.') }}</dd>
            </div>
        </dl>
    </header>

    {{-- Unified Filter Bar --}}
    <section aria-label="Filter Laporan" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-6">
                <label for="ump-filter-search" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Pencarian
                </label>
                <div class="relative">
                    <input
                        type="search"
                        id="ump-filter-search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari No PPD, tujuan, atau nama PJ…"
                        class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest text-sm text-md-on-surface pl-9 pr-3.5"
                    />
                    <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="lg:col-span-3">
                <label for="ump-filter-status" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Status Laporan
                </label>
                <select
                    id="ump-filter-status"
                    wire:model.live="statusFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest text-xs text-md-on-surface px-3"
                >
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="perlu_perbaikan">Perlu Perbaikan</option>
                    <option value="ttd_pj">Menunggu Diperiksa</option>
                    <option value="ttd_manager_keuangan">Verifikasi / TTD Mgr Keuangan</option>
                    <option value="ttd_kepala_keuangan">Menunggu TTD Kepala Keuangan</option>
                    <option value="dibatalkan">Void</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="ump-filter-unit" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Unit / Divisi
                </label>
                <x-searchable-select
                    wire:model.live="unitFilter"
                    :options="$units"
                    placeholder="Semua Unit / Divisi"
                    null-label="Semua Unit / Divisi"
                    search-placeholder="Cari unit atau divisi…"
                />
            </div>
        </div>

        @if ($search !== '' || $statusFilter !== '' || $unitFilter !== '')
            <div class="flex items-center justify-between pt-2 border-t border-md-outline-variant/70 text-xs">
                <span class="text-md-on-surface-variant">Filter diterapkan</span>
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="hallmark-control text-xs font-semibold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4 cursor-pointer"
                >
                    Reset Filter
                </button>
            </div>
        @endif
    </section>

    {{-- Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="search,statusFilter,unitFilter,resetFilters" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui daftar laporan…
        </div>

        {{-- Mobile Compact List (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @forelse ($umpList as $item)
                @php
                    $badge = $this->getStatusBadge($item->status, $item);
                    $permohonan = $item->pencairan?->permohonan;
                @endphp
                <li class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('ump.detail', $item->id) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all">
                                {{ $item->pencairan?->no_ppd ?? '-' }}
                            </a>
                            <h2 class="mt-0.5 text-sm font-semibold text-md-on-surface leading-snug break-words">
                                {{ $item->tujuan }}
                            </h2>
                        </div>
                        <div class="shrink-0 text-right font-mono tabular-nums">
                            <div class="text-sm font-bold text-md-on-surface">
                                Rp {{ number_format($item->jumlah_total, 0, ',', '.') }}
                            </div>
                            <div class="text-[11px] font-semibold {{ $item->saldo < 0 ? 'text-md-error' : 'text-md-tertiary' }}">
                                Saldo Rp {{ number_format($item->saldo, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-md-on-surface-variant">
                        <span>{{ $permohonan?->unit?->nama ?? '-' }}</span>
                        <span>PJ: {{ $item->pj?->name ?? '-' }}</span>
                        <span class="inline-flex items-center rounded-sm px-2 py-0.5 text-[11px] font-semibold border {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="flex justify-end pt-1">
                        <a
                            href="{{ route('ump.detail', $item->id) }}"
                            wire:navigate
                            class="hallmark-control min-h-[44px] inline-flex items-center justify-center rounded-lg border border-md-outline-variant px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors whitespace-nowrap"
                        >
                            Buka Form Laporan
                        </a>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-xs text-md-on-surface-variant">
                    Tidak ada Laporan yang ditemukan.
                </li>
            @endforelse
        </ul>

        {{-- Desktop Financial Ledger Table (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[15%]">No. PPD &amp; Tgl</th>
                        <th scope="col" class="py-3 px-3 w-[23%]">Tujuan &amp; PJ</th>
                        <th scope="col" class="py-3 px-3 w-[14%]">Unit &amp; Jatuh Tempo</th>
                        <th scope="col" class="py-3 pl-3 pr-6 text-right w-[20%]">Realisasi &amp; Saldo</th>
                        <th scope="col" class="py-3 pl-4 pr-3 w-[15%]">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[13%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @forelse ($umpList as $item)
                        @php
                            $badge = $this->getStatusBadge($item->status, $item);
                            $permohonan = $item->pencairan?->permohonan;
                            $isOverdue = $item->jatuh_tempo && $item->status !== 'selesai' && now()->gt($item->jatuh_tempo);
                        @endphp
                        <tr class="align-top hover:bg-md-surface-container-low/55 transition-colors">
                            <td class="py-3.5 pl-5 pr-3">
                                <a href="{{ route('ump.detail', $item->id) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all">
                                    {{ $item->pencairan?->no_ppd ?? '-' }}
                                </a>
                                <span class="block text-[11px] text-md-on-surface-variant mt-0.5 tabular-nums">
                                    {{ $item->tgl_terima?->format('d M Y') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="text-sm font-semibold text-md-on-surface leading-snug break-words" title="{{ $item->tujuan }}">
                                    {{ $item->tujuan }}
                                </p>
                                <span class="text-xs text-md-on-surface-variant block mt-0.5">
                                    PJ: {{ $item->pj?->name ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="font-medium text-md-on-surface block truncate">{{ $permohonan?->unit?->nama ?? '-' }}</span>
                                <span class="block mt-0.5 text-[11px] tabular-nums {{ $isOverdue ? 'text-md-error font-semibold' : 'text-md-on-surface-variant' }}">
                                    Tempo: {{ $item->jatuh_tempo ? $item->jatuh_tempo->format('d/m/Y') : '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right font-mono whitespace-nowrap tabular-nums">
                                <div class="text-sm font-bold text-md-on-surface">
                                    Rp {{ number_format($item->jumlah_total, 0, ',', '.') }}
                                </div>
                                <div class="mt-0.5 text-md-tertiary font-medium">
                                    Pakai Rp {{ number_format($item->total_penggunaan, 0, ',', '.') }}
                                </div>
                                <div class="mt-0.5 font-semibold {{ $item->saldo < 0 ? 'text-md-error' : 'text-md-on-surface-variant' }}">
                                    Saldo Rp {{ number_format($item->saldo, 0, ',', '.') }}
                                </div>
                                @if ($item->kekurangan > 0)
                                    <div class="mt-0.5 text-[11px] font-bold text-md-error">
                                        Kekurangan: Rp {{ number_format($item->kekurangan, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 pl-4 pr-3">
                                <span class="inline-flex items-center rounded-sm px-2 py-0.5 text-[11px] font-semibold border {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('ump.detail', $item->id) }}"
                                    wire:navigate
                                    class="hallmark-control inline-flex min-h-[38px] items-center rounded-lg border border-md-outline-variant px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors"
                                >
                                    Buka Form Laporan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-5 text-center text-md-on-surface-variant text-sm">
                                Tidak ada Laporan yang sesuai kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($umpList->hasPages())
        <div class="pt-1">
            {{ $umpList->links() }}
        </div>
    @endif
</div>
