<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Permohonan Dana
            </h1>
        </div>
        @can('create-permohonan')
            <div class="shrink-0">
                <a
                    href="{{ route('permohonan.create') }}"
                    wire:navigate
                    class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-1.5 px-5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors w-full sm:w-auto whitespace-nowrap"
                >
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Buat Permohonan Baru</span>
                </a>
            </div>
        @endcan
    </header>

    {{-- Unified Filter Toolbar --}}
    <section aria-label="Filter Permohonan Dana" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-6">
                <label for="filter-search" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Pencarian
                </label>
                <div class="relative">
                    <input
                        type="search"
                        id="filter-search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nomor pengajuan, nama kegiatan, atau program…"
                        class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest text-sm text-md-on-surface pl-9 pr-3.5"
                    />
                    <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="lg:col-span-3">
                <label for="filter-status" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Status Pengajuan
                </label>
                <select
                    id="filter-status"
                    wire:model.live="statusFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest text-xs text-md-on-surface px-3"
                >
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="menunggu_tu">Menunggu Pos Anggaran TU</option>
                    <option value="diajukan">Menunggu Persetujuan</option>
                    <option value="menunggu_kadiv">Menunggu Pemeriksaan Kadiv</option>
                    <option value="diketahui_kadiv">Menunggu Persetujuan Keuangan</option>
                    <option value="disetujui_keuangan">Disetujui Keuangan</option>
                    <option value="perlu_perbaikan">Perlu Perbaikan</option>
                    <option value="ditolak">Ditolak</option>
                    <option value="dibatalkan">Void</option>
                    <option value="dicairkan">Dicairkan</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="filter-unit" class="block text-xs font-medium text-md-on-surface-variant mb-1">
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
            Memperbarui daftar permohonan…
        </div>

        {{-- Mobile Compact Ledger List (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @forelse ($permohonanList as $item)
                @php
                    $badge = $this->getStatusBadge($item->status, $item->persetujuan_sementara !== null);
                @endphp
                <li class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('permohonan.detail', $item->id) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all">
                                {{ $item->no_pengajuan ?: 'DRAFT' }}
                            </a>
                            <h2 class="mt-0.5 text-sm font-semibold text-md-on-surface leading-snug break-words">
                                {{ $item->nama_kegiatan }}
                            </h2>
                        </div>
                        <div class="shrink-0 text-right font-mono tabular-nums">
                            <div class="text-sm font-bold text-md-on-surface">
                                Rp {{ number_format($item->total_diminta, 0, ',', '.') }}
                            </div>
                            @if ($item->total_disetujui !== null && $item->total_disetujui !== $item->total_diminta)
                                <div class="text-[11px] font-semibold text-md-tertiary">
                                    Acc Rp {{ number_format($item->total_disetujui, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-md-on-surface-variant">
                        <span>{{ $item->unit?->nama ?? '-' }}</span>
                        <span class="truncate max-w-[220px]">{{ $item->kodeAnggaran ? ($item->kodeAnggaran->kode . ' - ' . $item->kodeAnggaran->nama) : 'Belum ditetapkan TU' }}</span>
                        <span class="inline-flex items-center rounded-sm px-2 py-0.5 text-[11px] font-semibold border {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="flex justify-end pt-1">
                        <a
                            href="{{ route('permohonan.detail', $item->id) }}"
                            wire:navigate
                            class="hallmark-control min-h-[44px] inline-flex items-center justify-center rounded-lg border border-md-outline-variant px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors whitespace-nowrap"
                        >
                            Lihat Rincian
                        </a>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-xs text-md-on-surface-variant">
                    Tidak ada dokumen permohonan yang ditemukan.
                </li>
            @endforelse
        </ul>

        {{-- Desktop Financial Ledger Table (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[17%]">No. Pengajuan</th>
                        <th scope="col" class="py-3 px-3 w-[28%]">Kegiatan &amp; Pos Anggaran</th>
                        <th scope="col" class="py-3 px-3 w-[17%]">Unit &amp; Pemohon</th>
                        <th scope="col" class="py-3 pl-3 pr-6 text-right w-[15%]">Nominal</th>
                        <th scope="col" class="py-3 pl-4 pr-3 w-[14%]">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[9%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @forelse ($permohonanList as $item)
                        @php
                            $badge = $this->getStatusBadge($item->status, $item->persetujuan_sementara !== null);
                        @endphp
                        <tr class="align-top hover:bg-md-surface-container-low/55 transition-colors">
                            <td class="py-3.5 pl-5 pr-3">
                                <a href="{{ route('permohonan.detail', $item->id) }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4 break-all">
                                    {{ $item->no_pengajuan ?: 'DRAFT' }}
                                </a>
                                @if ($item->submitted_at)
                                    <span class="block text-[11px] text-md-on-surface-variant mt-0.5 tabular-nums">
                                        {{ $item->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                    </span>
                                @elseif ($item->tgl_mulai)
                                    <span class="block text-[11px] text-md-on-surface-variant mt-0.5 tabular-nums">
                                        {{ $item->tgl_mulai->format('d M Y') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="font-semibold text-sm text-md-on-surface leading-snug break-words" title="{{ $item->nama_kegiatan }}">
                                    {{ $item->nama_kegiatan }}
                                </p>
                                <p class="text-xs text-md-on-surface-variant mt-0.5 truncate" title="{{ $item->kodeAnggaran?->nama ?? 'Belum ditetapkan TU' }}">
                                    {{ $item->kodeAnggaran ? ($item->kodeAnggaran->kode . ' - ' . $item->kodeAnggaran->nama) : 'Pos Anggaran: Belum ditetapkan TU' }}
                                </p>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="font-medium text-md-on-surface block truncate">{{ $item->unit?->nama ?? '-' }}</span>
                                <span class="text-xs text-md-on-surface-variant block truncate mt-0.5">{{ $item->user?->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap font-mono tabular-nums">
                                <div class="text-sm font-bold text-md-on-surface">
                                    Rp {{ number_format($item->total_diminta, 0, ',', '.') }}
                                </div>
                                @if ($item->total_disetujui !== null && $item->total_disetujui !== $item->total_diminta)
                                    <div class="mt-0.5 text-xs font-semibold text-md-tertiary">
                                        Acc Rp {{ number_format($item->total_disetujui, 0, ',', '.') }}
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
                                    href="{{ route('permohonan.detail', $item->id) }}"
                                    wire:navigate
                                    class="hallmark-control inline-flex min-h-[38px] items-center rounded-lg border border-md-outline-variant px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors"
                                >
                                    Rincian
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-5 text-center text-md-on-surface-variant text-sm">
                                Tidak ada dokumen permohonan yang sesuai kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($permohonanList->hasPages())
        <div class="pt-1">
            {{ $permohonanList->links() }}
        </div>
    @endif
</div>
