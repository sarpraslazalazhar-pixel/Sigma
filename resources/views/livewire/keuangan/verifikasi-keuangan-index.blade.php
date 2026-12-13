<div
    class="space-y-5"
    @keydown.escape.window="if ($wire.selectedPermohonanId || $wire.expandedHistoryId || $wire.dokumenDipilih || $wire.approvalTargetId) { $wire.tutupDrawer(); }"
>
    {{-- 1. EDITORIAL WORKBENCH HEADER + INTEGRATED MODE TABS --}}
    <header class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Verifikasi Keuangan
            </h1>

            {{-- Real Pending Financial Figures (zero card chrome, pure tabular ledger readout) --}}
            <dl class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                <div class="flex items-baseline gap-2">
                    <dt class="text-md-on-surface-variant">Menunggu Keuangan</dt>
                    <dd class="font-mono font-bold text-md-primary tabular-nums">
                        Rp {{ number_format($pendingTotalDiminta, 0, ',', '.') }}
                    </dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3.5 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-2">
                    <dt class="text-md-on-surface-variant">Siap PPD</dt>
                    <dd class="font-mono font-bold text-md-tertiary tabular-nums">
                        Rp {{ number_format($siapCairTotal, 0, ',', '.') }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Flush Bottom-Rule Mode Switcher (single-row on 390px+, wraps gracefully on ultra-narrow screens) --}}
        <div class="flex flex-wrap items-center gap-x-4 sm:gap-x-6 gap-y-1 border-b border-md-outline-variant" role="tablist" aria-label="Jenis antrean Verifikasi Keuangan">
            <button
                id="tab-verifikasi-permohonan"
                type="button"
                wire:click="setActiveTab('permohonan')"
                role="tab"
                aria-selected="{{ $activeTab === 'permohonan' ? 'true' : 'false' }}"
                aria-controls="panel-verifikasi-permohonan"
                class="hallmark-control relative inline-flex min-h-[44px] shrink-0 items-center gap-1.5 sm:gap-2 whitespace-nowrap pb-2.5 text-xs sm:text-sm transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $activeTab === 'permohonan' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
            >
                <span>Verifikasi Permohonan Dana</span>
                <span class="inline-flex min-w-[20px] sm:min-w-[22px] items-center justify-center rounded-sm px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $activeTab === 'permohonan' ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-surface-container text-md-on-surface-variant' }}">
                    {{ $permohonanCounts['menunggu_keuangan'] ?? 0 }}
                </span>
            </button>

            <button
                id="tab-verifikasi-laporan"
                type="button"
                wire:click="setActiveTab('laporan')"
                role="tab"
                aria-selected="{{ $activeTab === 'laporan' ? 'true' : 'false' }}"
                aria-controls="panel-verifikasi-laporan"
                class="hallmark-control relative inline-flex min-h-[44px] shrink-0 items-center gap-1.5 sm:gap-2 whitespace-nowrap pb-2.5 text-xs sm:text-sm transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $activeTab === 'laporan' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
            >
                <span>Verifikasi Laporan (UMP)</span>
                <span class="inline-flex min-w-[20px] sm:min-w-[22px] items-center justify-center rounded-sm px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $activeTab === 'laporan' ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-surface-container text-md-on-surface-variant' }}">
                    {{ $counts['belum'] ?? 0 }}
                </span>
            </button>
        </div>
    </header>

    @if (session()->has('success'))
        <p role="status" class="rounded-xl bg-md-tertiary-container px-4 py-3 text-sm font-medium text-md-on-tertiary-container">
            {{ session('success') }}
        </p>
    @endif

    @if ($activeTab === 'permohonan')
        @php
            $pmhTabs = [
                'semua' => 'Semua',
                'menunggu_keuangan' => 'Menunggu Keuangan',
                'menunggu_tu' => 'Pos TU',
                'siap_cair' => 'Siap PPD',
            ];
        @endphp

        {{-- TAB 1: WORKBENCH PERMOHONAN DANA --}}
        <section id="panel-verifikasi-permohonan" role="tabpanel" aria-labelledby="tab-verifikasi-permohonan" class="space-y-4">
            {{-- Single Compact Toolbar: Segmented Filter Rail + Inline Search (zero duplicate dropdown) --}}
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container-low p-1" role="tablist" aria-label="Filter status Permohonan Dana">
                    @foreach ($pmhTabs as $tabKey => $tabLabel)
                        @php $isSelected = $permohonanFilter === $tabKey; @endphp
                        <button
                            type="button"
                            wire:click="setPermohonanFilter('{{ $tabKey }}')"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            aria-controls="daftar-verifikasi-permohonan"
                            class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer {{ $isSelected ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="tabular-nums text-[11px] {{ $isSelected ? 'text-md-primary font-bold' : 'text-md-on-surface-variant' }}">
                                {{ $permohonanCounts[$tabKey] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="relative w-full lg:w-80">
                    <label for="search-permohonan" class="sr-only">Cari Permohonan Dana</label>
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-md-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                    </svg>
                    <input
                        id="search-permohonan"
                        type="search"
                        name="search_permohonan"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari no., kegiatan, unit, atau pemohon…"
                        class="hallmark-field min-h-[44px] w-full rounded-xl bg-md-surface-container-lowest pl-9 pr-3.5 text-sm text-md-on-surface"
                    >
                </div>
            </div>

            {{-- Main Ledger Surface --}}
            <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
                <div wire:loading.block wire:target="setPermohonanFilter,search,resetQueueFilters,setActiveTab" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
                    Memperbarui daftar antrean…
                </div>

                {{-- Desktop Financial Ledger Table --}}
                <div id="daftar-verifikasi-permohonan" class="hidden lg:block overflow-x-auto">
                    <table class="w-full table-fixed border-collapse text-left">
                        <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-4 w-[35%]">Dokumen &amp; Kegiatan</th>
                                <th scope="col" class="py-3 px-3 w-[19%]">Unit &amp; Pemohon</th>
                                <th scope="col" class="py-3 pl-3 pr-6 text-right w-[16%]">Nominal</th>
                                <th scope="col" class="py-3 pl-4 pr-3 w-[15%]">Status</th>
                                <th scope="col" class="py-3 pl-3 pr-5 text-right w-[15%]">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-md-outline-variant/75">
                            @forelse ($permohonanItems as $pmhItem)
                                @php
                                    $nominal = $pmhItem['totalDisetujui'] ?? $pmhItem['totalSementara'];
                                    $isActiveRow = $activeDrawerPmh !== null && $activeDrawerPmh['id'] === $pmhItem['id'];
                                @endphp
                                <tr
                                    wire:key="vk-pmh-desktop-{{ $pmhItem['id'] }}"
                                    class="align-top transition-colors {{ $isActiveRow ? 'bg-md-primary-container/25' : 'hover:bg-md-surface-container-low/55' }}"
                                >
                                    {{-- Col 1: Document identity, Activity, Revision transparency cue --}}
                                    <td class="py-3.5 pl-5 pr-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                href="{{ $pmhItem['url'] }}"
                                                wire:navigate
                                                class="hallmark-control font-mono text-xs font-bold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4"
                                            >
                                                {{ $pmhItem['number'] }}
                                            </a>
                                            @if ($pmhItem['revisionCount'] > 0)
                                                <button
                                                    type="button"
                                                    wire:click="toggleHistory({{ $pmhItem['id'] }})"
                                                    class="hallmark-control inline-flex items-center whitespace-nowrap rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-warning-container hover:bg-md-warning hover:text-md-on-warning transition-colors cursor-pointer tabular-nums"
                                                >
                                                    Pernah Direvisi ({{ $pmhItem['revisionCount'] }}x)
                                                </button>
                                            @endif
                                            @if ($pmhItem['catatanOver'])
                                                <span class="inline-flex items-center rounded-sm bg-md-error-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-error-container">
                                                    Over Budget
                                                </span>
                                            @endif
                                        </div>

                                        <p class="mt-1 text-sm font-semibold text-md-on-surface leading-snug break-words">
                                            {{ $pmhItem['activity'] }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-md-on-surface-variant">
                                            {{ $pmhItem['budget'] }} · {{ $pmhItem['items']->count() }} baris
                                        </p>

                                        @if ($pmhItem['revisionCount'] > 0 && ! empty($pmhItem['latestRevisionNote']))
                                            <p class="mt-1.5 text-xs text-md-on-warning-container">
                                                <span class="font-semibold">Catatan revisi terakhir ({{ $pmhItem['latestRevisionBy'] ?? 'Pemeriksa' }}):</span>
                                                {{ \Illuminate\Support\Str::limit($pmhItem['latestRevisionNote'], 110) }}
                                            </p>
                                        @endif
                                    </td>

                                    {{-- Col 2: Unit, Pemohon, Date --}}
                                    <td class="py-3.5 px-3 text-xs">
                                        <div class="font-medium text-md-on-surface">{{ $pmhItem['unit'] }}</div>
                                        <div class="mt-0.5 text-md-on-surface-variant">{{ $pmhItem['pemohonName'] }}</div>
                                        @if ($pmhItem['date'])
                                            <div class="mt-0.5 text-[11px] text-md-on-surface-variant tabular-nums">
                                                {{ $pmhItem['date']->format('d M Y') }}
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Col 3: Right-Aligned Tabular Rupiah --}}
                                    <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                        <div class="font-mono text-sm font-bold text-md-on-surface tabular-nums">
                                            Rp {{ number_format($pmhItem['totalDiminta'], 0, ',', '.') }}
                                        </div>
                                        @if ($nominal !== null)
                                            <div class="mt-0.5 font-mono text-xs font-semibold tabular-nums {{ $pmhItem['totalDisetujui'] !== null ? 'text-md-tertiary' : 'text-md-primary' }}">
                                                {{ $pmhItem['totalSementara'] !== null ? 'Smt.' : 'Setuju' }} Rp {{ number_format($nominal, 0, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="mt-0.5 text-[11px] text-md-on-surface-variant">
                                                Belum ditetapkan
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Col 4: Semantic Dot Status (calm, zero bordered pill clutter) --}}
                                    <td class="py-3.5 pl-4 pr-3">
                                        <span class="inline-flex items-start gap-2 text-xs font-medium leading-snug {{ $pmhItem['statusBadge']['text'] }}">
                                            <span aria-hidden="true" class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $pmhItem['statusBadge']['dot'] }}"></span>
                                            <span>{{ $pmhItem['statusBadge']['label'] }}</span>
                                        </span>
                                    </td>

                                    {{-- Col 5: Restrained Actions (1 quiet Riwayat trigger + 1 primary CTA) --}}
                                    <td class="py-3.5 pl-3 pr-5 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="toggleHistory({{ $pmhItem['id'] }})"
                                                aria-expanded="{{ $expandedHistoryId === $pmhItem['id'] ? 'true' : 'false' }}"
                                                class="hallmark-control inline-flex min-h-[40px] items-center gap-1 rounded-lg px-2.5 text-xs font-medium text-md-on-surface-variant hover:bg-md-surface-container hover:text-md-primary transition-colors cursor-pointer whitespace-nowrap"
                                            >
                                                <span>Riwayat ({{ $pmhItem['history']['total_events'] }})</span>
                                            </button>

                                            @if ($pmhItem['canApproveFinance'])
                                                <button
                                                    type="button"
                                                    wire:click="pilihPermohonan({{ $pmhItem['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer whitespace-nowrap"
                                                >
                                                    Proses
                                                </button>
                                            @elseif ($pmhItem['status'] === 'diketahui_kadiv' && $pmhItem['isSelfOrPengusul'])
                                                <span class="text-[11px] text-md-on-surface-variant whitespace-nowrap">Pengajuan sendiri</span>
                                            @elseif ($pmhItem['canAssignBudget'])
                                                <a
                                                    href="{{ $pmhItem['url'] }}"
                                                    wire:navigate
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-full bg-md-warning px-4 text-xs font-semibold text-md-on-warning hover:bg-md-warning-hover transition-colors whitespace-nowrap"
                                                >
                                                    Pos TU
                                                </a>
                                            @elseif ($pmhItem['canCairkan'])
                                                <a
                                                    href="{{ $pmhItem['cairkanUrl'] }}"
                                                    wire:navigate
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-full bg-md-tertiary px-4 text-xs font-semibold text-md-on-tertiary hover:bg-md-tertiary-hover transition-colors whitespace-nowrap"
                                                >
                                                    Cairkan PPD
                                                </a>
                                            @else
                                                <a
                                                    href="{{ $pmhItem['url'] }}"
                                                    wire:navigate
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-lg border border-md-outline-variant px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors whitespace-nowrap"
                                                >
                                                    Rincian
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="text-sm font-medium text-md-on-surface">
                                            {{ $search !== '' || $permohonanFilter !== 'semua'
                                                ? 'Tidak ada Permohonan Dana yang cocok dengan filter atau pencarian.'
                                                : 'Belum ada Permohonan Dana di antrean verifikasi.' }}
                                        </p>
                                        @if ($search !== '' || $permohonanFilter !== 'semua')
                                            <button
                                                type="button"
                                                wire:click="resetQueueFilters"
                                                class="hallmark-control mt-3 inline-flex min-h-[44px] items-center justify-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                            >
                                                Tampilkan semua antrean
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Compact Ledger List (< 1024px) --}}
                <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
                    @forelse ($permohonanItems as $pmhItem)
                        @php $nominal = $pmhItem['totalDisetujui'] ?? $pmhItem['totalSementara']; @endphp
                        <li wire:key="vk-pmh-mobile-{{ $pmhItem['id'] }}" class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a
                                        href="{{ $pmhItem['url'] }}"
                                        wire:navigate
                                        class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all"
                                    >
                                        {{ $pmhItem['number'] }}
                                    </a>
                                    <p class="mt-0.5 text-sm font-semibold text-md-on-surface leading-snug break-words">
                                        {{ $pmhItem['activity'] }}
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="font-mono text-sm font-bold text-md-on-surface tabular-nums">
                                        Rp {{ number_format($pmhItem['totalDiminta'], 0, ',', '.') }}
                                    </div>
                                    @if ($nominal !== null)
                                        <div class="font-mono text-[11px] font-semibold tabular-nums {{ $pmhItem['totalDisetujui'] !== null ? 'text-md-tertiary' : 'text-md-primary' }}">
                                            {{ $pmhItem['totalSementara'] !== null ? 'Smt.' : 'Setuju' }} Rp {{ number_format($nominal, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-md-on-surface-variant">
                                <span>{{ $pmhItem['unit'] }}</span>
                                <span>{{ $pmhItem['pemohonName'] }}</span>
                                <span class="inline-flex items-center gap-1.5 font-medium {{ $pmhItem['statusBadge']['text'] }}">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $pmhItem['statusBadge']['dot'] }}"></span>
                                    {{ $pmhItem['statusBadge']['label'] }}
                                </span>
                                @if ($pmhItem['revisionCount'] > 0)
                                    <span class="inline-flex items-center rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-warning-container">
                                        Pernah Direvisi ({{ $pmhItem['revisionCount'] }}x)
                                    </span>
                                @endif
                            </div>

                            @if ($pmhItem['revisionCount'] > 0 && ! empty($pmhItem['latestRevisionNote']))
                                <p class="text-xs text-md-on-warning-container">
                                    <span class="font-semibold">Catatan revisi terakhir:</span>
                                    {{ \Illuminate\Support\Str::limit($pmhItem['latestRevisionNote'], 110) }}
                                </p>
                            @endif

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                <button
                                    type="button"
                                    wire:click="toggleHistory({{ $pmhItem['id'] }})"
                                    class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-outline-variant px-3 text-xs font-medium text-md-on-surface hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                >
                                    Riwayat ({{ $pmhItem['history']['total_events'] }})
                                </button>
                                @if ($pmhItem['canApproveFinance'])
                                    <button
                                        type="button"
                                        wire:click="pilihPermohonan({{ $pmhItem['id'] }})"
                                        wire:loading.attr="disabled"
                                        class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-primary px-5 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover cursor-pointer whitespace-nowrap"
                                    >
                                        Proses Keuangan
                                    </button>
                                @elseif ($pmhItem['canAssignBudget'])
                                    <a href="{{ $pmhItem['url'] }}" wire:navigate class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-warning px-4 text-xs font-semibold text-md-on-warning whitespace-nowrap">
                                        Pos TU
                                    </a>
                                @elseif ($pmhItem['canCairkan'])
                                    <a href="{{ $pmhItem['cairkanUrl'] }}" wire:navigate class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-tertiary px-4 text-xs font-semibold text-md-on-tertiary whitespace-nowrap">
                                        Cairkan PPD
                                    </a>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center space-y-3">
                            <p class="text-sm font-medium text-md-on-surface">
                                {{ $search !== '' || $permohonanFilter !== 'semua'
                                    ? 'Tidak ada Permohonan Dana yang cocok dengan filter atau pencarian.'
                                    : 'Belum ada Permohonan Dana di antrean verifikasi.' }}
                            </p>
                            @if ($search !== '' || $permohonanFilter !== 'semua')
                                <button
                                    type="button"
                                    wire:click="resetQueueFilters"
                                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                >
                                    Tampilkan semua antrean
                                </button>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </div>
        </section>
    @else
        @php
            $statusTabs = [
                'semua' => 'Semua',
                'belum' => 'Menunggu Verifikasi',
                'menunggu_persetujuan' => 'Persetujuan Keu',
                'perbaikan' => 'Perlu Perbaikan',
                'terverifikasi' => 'Terverifikasi',
            ];
        @endphp

        {{-- TAB 2: WORKBENCH LAPORAN (UMP) --}}
        <section id="panel-verifikasi-laporan" role="tabpanel" aria-labelledby="tab-verifikasi-laporan" class="space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container-low p-1" role="tablist" aria-label="Filter status verifikasi Laporan">
                    @foreach ($statusTabs as $tabKey => $tabLabel)
                        @php $isSelected = $filterStatus === $tabKey; @endphp
                        <button
                            type="button"
                            wire:click="setFilterStatus('{{ $tabKey }}')"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            aria-controls="daftar-verifikasi-laporan"
                            class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer {{ $isSelected ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="tabular-nums text-[11px] {{ $isSelected ? 'text-md-primary font-bold' : 'text-md-on-surface-variant' }}">
                                {{ $counts[$tabKey] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="relative w-full lg:w-80">
                    <label for="search-laporan" class="sr-only">Cari Laporan UMP</label>
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-md-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                    </svg>
                    <input
                        id="search-laporan"
                        type="search"
                        name="search_laporan"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari No. PPD, kegiatan, unit, atau PJ…"
                        class="hallmark-field min-h-[44px] w-full rounded-xl bg-md-surface-container-lowest pl-9 pr-3.5 text-sm text-md-on-surface"
                    >
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
                <div wire:loading.block wire:target="setFilterStatus,search,resetQueueFilters,setActiveTab" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
                    Memperbarui daftar laporan…
                </div>

                {{-- Desktop Ledger Table (Tab 2) --}}
                <div id="daftar-verifikasi-laporan" class="hidden lg:block overflow-x-auto">
                    <table class="w-full table-fixed border-collapse text-left">
                        <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-4 w-[31%]">PPD &amp; Kegiatan</th>
                                <th scope="col" class="py-3 px-3 w-[17%]">Unit &amp; PJ</th>
                                <th scope="col" class="py-3 pl-3 pr-6 text-right w-[20%]">Realisasi &amp; Saldo</th>
                                <th scope="col" class="py-3 pl-4 pr-3 w-[16%]">Status</th>
                                <th scope="col" class="py-3 pl-3 pr-5 text-right w-[16%]">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-md-outline-variant/75">
                            @forelse ($items as $item)
                                @php $isActiveUmp = ($activeDrawerUmp !== null && $activeDrawerUmp['id'] === $item['id']) || $focusId === $item['id']; @endphp
                                <tr
                                    wire:key="vk-ump-desktop-{{ $item['id'] }}"
                                    class="align-top transition-colors {{ $isActiveUmp ? 'bg-md-primary-container/25' : 'hover:bg-md-surface-container-low/55' }}"
                                >
                                    <td class="py-3.5 pl-5 pr-4">
                                        <a
                                            href="{{ $item['url'] }}"
                                            wire:navigate
                                            class="hallmark-control font-mono text-xs font-bold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4"
                                        >
                                            {{ $item['number'] }}
                                        </a>
                                        <p class="mt-1 text-sm font-semibold text-md-on-surface leading-snug break-words">
                                            {{ $item['activity'] }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-md-on-surface-variant tabular-nums">
                                            {{ $item['itemsCount'] }} baris · {{ $item['buktiCount'] }} bukti transaksi
                                        </p>
                                        @if ($item['note'] !== null)
                                            <p class="mt-1.5 text-xs text-md-on-surface-variant">
                                                <span class="font-semibold text-md-on-surface">Catatan{{ $item['reviewer'] ? ' ('.$item['reviewer'].')' : '' }}:</span>
                                                {{ \Illuminate\Support\Str::limit($item['note'], 110) }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3 text-xs">
                                        <div class="font-medium text-md-on-surface">{{ $item['unit'] ?: '-' }}</div>
                                        <div class="mt-0.5 text-md-on-surface-variant">{{ $item['pjName'] }}</div>
                                        @if ($item['date'])
                                            <div class="mt-0.5 text-[11px] text-md-on-surface-variant tabular-nums">
                                                {{ $item['date']->format('d M Y') }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap font-mono text-xs tabular-nums">
                                        <div class="text-sm font-bold text-md-on-surface">
                                            Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                        </div>
                                        <div class="mt-0.5 text-md-on-surface-variant">
                                            Pakai Rp {{ number_format($item['usedAmount'], 0, ',', '.') }}
                                        </div>
                                        @if ($item['kekurangan'] > 0 || $item['saldo'] < 0)
                                            <div class="mt-0.5 font-semibold text-md-error">
                                                Defisit Rp {{ number_format(abs($item['saldo']), 0, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="mt-0.5 font-semibold text-md-tertiary">
                                                Saldo Rp {{ number_format($item['saldo'], 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-4 pr-3">
                                        <span class="inline-flex items-start gap-2 text-xs font-medium leading-snug {{ $item['statusBadge']['text'] }}">
                                            <span aria-hidden="true" class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $item['statusBadge']['dot'] }}"></span>
                                            <span>{{ $item['statusBadge']['label'] }}</span>
                                        </span>
                                        @if ($item['verified'])
                                            <div class="mt-1 text-[11px] text-md-tertiary font-medium">
                                                Terverifikasi{{ $item['reviewer'] ? ' · '.$item['reviewer'] : '' }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3.5 pl-3 pr-5 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            @if ($item['canReview'])
                                                <button
                                                    type="button"
                                                    wire:click="pilih({{ $item['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer whitespace-nowrap"
                                                >
                                                    Periksa
                                                </button>
                                            @elseif ($item['isResponsible'] && ! $item['verified'] && ! $item['returned'])
                                                <span class="max-w-[13rem] text-right text-[11px] leading-snug text-md-on-surface-variant">
                                                    Anda adalah PJ Laporan ini (tidak dapat memverifikasi sendiri).
                                                </span>
                                            @endif

                                            @if ($item['canUnverify'])
                                                <button
                                                    type="button"
                                                    wire:click="batalVerifikasi({{ $item['id'] }})"
                                                    wire:confirm="Batalkan verifikasi dan kembalikan Laporan ke antrean?"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-lg border border-md-outline-variant px-2.5 text-xs font-medium text-md-on-surface-variant hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                                >
                                                    Batal Verif.
                                                </button>
                                            @endif

                                            @if ($item['canApprove'])
                                                <button
                                                    type="button"
                                                    wire:click="bukaPersetujuan({{ $item['id'] }}, 'setuju')"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-full bg-md-tertiary px-3.5 text-xs font-semibold text-md-on-tertiary hover:bg-md-tertiary-hover cursor-pointer whitespace-nowrap"
                                                >
                                                    Setujui
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="bukaPersetujuan({{ $item['id'] }}, 'perbaikan')"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-lg border border-md-warning-outline px-2.5 text-xs font-semibold text-md-on-warning-container hover:bg-md-warning-container cursor-pointer whitespace-nowrap"
                                                >
                                                    Revisi
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="bukaPersetujuan({{ $item['id'] }}, 'batal')"
                                                    wire:loading.attr="disabled"
                                                    class="hallmark-control inline-flex min-h-[40px] items-center justify-center rounded-lg px-2 text-xs font-semibold text-md-error hover:bg-md-error-container/40 cursor-pointer whitespace-nowrap"
                                                >
                                                    Void
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="text-sm font-medium text-md-on-surface">
                                            {{ $search !== '' || $filterStatus !== 'semua'
                                                ? 'Tidak ada Laporan yang cocok dengan filter atau pencarian.'
                                                : 'Belum ada Laporan di antrean atau riwayat verifikasi.' }}
                                        </p>
                                        @if ($search !== '' || $filterStatus !== 'semua')
                                            <button
                                                type="button"
                                                wire:click="resetQueueFilters"
                                                class="hallmark-control mt-3 inline-flex min-h-[44px] items-center justify-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                            >
                                                Tampilkan semua antrean
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Compact List (Tab 2) --}}
                <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
                    @forelse ($items as $item)
                        <li wire:key="vk-ump-mobile-{{ $item['id'] }}" class="p-4 space-y-2.5 {{ $focusId === $item['id'] ? 'bg-md-primary-container/25' : '' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ $item['url'] }}" wire:navigate class="hallmark-control font-mono text-xs font-bold text-md-primary hover:underline underline-offset-4 break-all">
                                        {{ $item['number'] }}
                                    </a>
                                    <p class="mt-0.5 text-sm font-semibold text-md-on-surface leading-snug break-words">{{ $item['activity'] }}</p>
                                    <p class="mt-0.5 text-xs text-md-on-surface-variant tabular-nums">
                                        {{ $item['itemsCount'] }} baris · {{ $item['buktiCount'] }} bukti transaksi
                                    </p>
                                </div>
                                <div class="shrink-0 text-right font-mono tabular-nums">
                                    <div class="text-sm font-bold text-md-on-surface">Rp {{ number_format($item['amount'], 0, ',', '.') }}</div>
                                    <div class="text-[11px] font-semibold {{ ($item['kekurangan'] > 0 || $item['saldo'] < 0) ? 'text-md-error' : 'text-md-tertiary' }}">
                                        {{ ($item['kekurangan'] > 0 || $item['saldo'] < 0) ? 'Defisit' : 'Saldo' }} Rp {{ number_format(abs($item['saldo']), 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-md-on-surface-variant">
                                @if ($item['unit']) <span>{{ $item['unit'] }}</span> @endif
                                <span>PJ: {{ $item['pjName'] }}</span>
                                <span class="inline-flex items-center gap-1.5 font-medium {{ $item['statusBadge']['text'] }}">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $item['statusBadge']['dot'] }}"></span>
                                    {{ $item['statusBadge']['label'] }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                <a href="{{ $item['url'] }}" wire:navigate class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-outline-variant px-3 text-xs font-medium text-md-primary whitespace-nowrap">
                                    Detail
                                </a>
                                @if ($item['canReview'])
                                    <button type="button" wire:click="pilih({{ $item['id'] }})" wire:loading.attr="disabled" class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-primary px-5 text-xs font-semibold text-md-on-primary cursor-pointer whitespace-nowrap">
                                        Periksa Kelengkapan
                                    </button>
                                @elseif ($item['isResponsible'] && ! $item['verified'] && ! $item['returned'])
                                    <p class="w-full text-right text-[11px] text-md-on-surface-variant">
                                        Anda adalah PJ Laporan ini (tidak dapat memverifikasi sendiri).
                                    </p>
                                @endif
                                @if ($item['canApprove'])
                                    <button type="button" wire:click="bukaPersetujuan({{ $item['id'] }}, 'setuju')" wire:loading.attr="disabled" class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-tertiary px-4 text-xs font-semibold text-md-on-tertiary cursor-pointer whitespace-nowrap">
                                        Setujui
                                    </button>
                                    <button type="button" wire:click="bukaPersetujuan({{ $item['id'] }}, 'perbaikan')" wire:loading.attr="disabled" class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-warning-outline px-3 text-xs font-semibold text-md-on-warning-container cursor-pointer whitespace-nowrap">
                                        Minta Perbaikan
                                    </button>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center space-y-3">
                            <p class="text-sm font-medium text-md-on-surface">
                                {{ $search !== '' || $filterStatus !== 'semua'
                                    ? 'Tidak ada Laporan yang cocok dengan filter atau pencarian.'
                                    : 'Belum ada Laporan di antrean atau riwayat verifikasi.' }}
                            </p>
                            @if ($search !== '' || $filterStatus !== 'semua')
                                <button type="button" wire:click="resetQueueFilters" class="hallmark-control inline-flex min-h-[44px] items-center justify-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary cursor-pointer whitespace-nowrap">
                                    Tampilkan semua antrean
                                </button>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </div>
        </section>
    @endif

    {{-- ===================================================================== --}}
    {{-- SLIDE-OVER INSPECTOR DRAWER: PERMOHONAN DANA (KEPUTUSAN + RIWAYAT)    --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'permohonan' && $activeDrawerPmh !== null)
        @php
            $pmh = $activeDrawerPmh;
            $showKeputusanTab = $pmh['canApproveFinance'];
            $effectiveDrawerTab = ($drawerTab === 'keputusan' && $showKeputusanTab) ? 'keputusan' : 'riwayat';
            $itemIdsJs = $pmh['items']->pluck('id')->values()->all();
        @endphp

        <div class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-labelledby="drawer-pmh-title">
            {{-- Backdrop --}}
            <div wire:click="tutupDrawer" class="fixed inset-0 bg-md-scrim transition-opacity" aria-hidden="true"></div>

            {{-- Right-Anchored Sheet --}}
            <div
                x-data="{
                    confirmOpen: false,
                    confirmAndProcess: false,
                    lastTrigger: null,
                    itemIds: @js($itemIdsJs),
                    requestedTotal: {{ (int) $pmh['totalDiminta'] }},
                    get approvedTotal() {
                        let sum = 0;
                        const map = $wire.permohonanApprovedAmounts || {};
                        for (const id of this.itemIds) {
                            const raw = map[id];
                            const num = Number(String(raw ?? 0).replace(/\D/g, '')) || 0;
                            sum += num;
                        }
                        return sum;
                    },
                    formatRp(n) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(n));
                    },
                    openConfirm(andProcess, el) {
                        this.lastTrigger = el;
                        this.confirmAndProcess = andProcess;
                        this.confirmOpen = true;
                        this.$nextTick(() => this.$refs.cancelConfirmBtn?.focus());
                    },
                    closeConfirm() {
                        this.confirmOpen = false;
                        this.$nextTick(() => this.lastTrigger?.focus());
                    }
                }"
                class="relative z-10 flex h-full w-full max-w-2xl flex-col bg-md-surface-container-lowest border-l border-md-outline-variant shadow-lg"
            >
                {{-- Sticky Drawer Header --}}
                <div class="shrink-0 border-b border-md-outline-variant bg-md-surface-container-low/65 px-5 pt-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-md-primary">{{ $pmh['number'] }}</span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $pmh['statusBadge']['text'] }}">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $pmh['statusBadge']['dot'] }}"></span>
                                    {{ $pmh['statusBadge']['label'] }}
                                </span>
                                @if ($pmh['revisionCount'] > 0)
                                    <span class="inline-flex items-center rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-warning-container">
                                        Pernah Direvisi ({{ $pmh['revisionCount'] }}x)
                                    </span>
                                @endif
                            </div>
                            <h2 id="drawer-pmh-title" class="mt-1.5 text-base font-bold text-md-on-surface leading-snug break-words">
                                {{ $pmh['activity'] }}
                            </h2>
                            <dl class="mt-1.5 flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-md-on-surface-variant">
                                <div class="flex gap-1"><dt class="font-medium">Unit:</dt><dd class="text-md-on-surface">{{ $pmh['unit'] }}</dd></div>
                                <div class="flex gap-1"><dt class="font-medium">Pos:</dt><dd class="text-md-on-surface">{{ $pmh['budget'] }}</dd></div>
                                <div class="flex gap-1"><dt class="font-medium">Pemohon:</dt><dd class="text-md-on-surface">{{ $pmh['pemohonName'] }}</dd></div>
                            </dl>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <a
                                href="{{ $pmh['url'] }}"
                                wire:navigate
                                class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container whitespace-nowrap"
                            >
                                Buka Rincian
                            </a>
                            <button
                                type="button"
                                wire:click="tutupDrawer"
                                aria-label="Tutup panel pemeriksaan"
                                class="hallmark-control inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl text-md-on-surface-variant hover:bg-md-surface-container hover:text-md-on-surface cursor-pointer"
                            >
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Drawer Internal Mode Tabs --}}
                    <div class="mt-4 flex flex-wrap items-center gap-6" role="tablist" aria-label="Tab panel pemeriksaan">
                        @if ($showKeputusanTab)
                            <button
                                type="button"
                                wire:click="switchDrawerTab('keputusan')"
                                role="tab"
                                aria-selected="{{ $effectiveDrawerTab === 'keputusan' ? 'true' : 'false' }}"
                                class="hallmark-control relative inline-flex min-h-[44px] items-center gap-1.5 pb-2 text-xs whitespace-nowrap transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $effectiveDrawerTab === 'keputusan' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
                            >
                                <span>Keputusan Keuangan</span>
                            </button>
                        @endif
                        <button
                            type="button"
                            wire:click="switchDrawerTab('riwayat')"
                            role="tab"
                            aria-selected="{{ $effectiveDrawerTab === 'riwayat' ? 'true' : 'false' }}"
                            class="hallmark-control relative inline-flex min-h-[44px] items-center gap-1.5 pb-2 text-xs whitespace-nowrap transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $effectiveDrawerTab === 'riwayat' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
                        >
                            <span>Riwayat &amp; Revisi</span>
                            <span class="rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-surface tabular-nums">
                                {{ $pmh['history']['total_events'] }}
                            </span>
                        </button>
                    </div>
                </div>

                {{-- Scrollable Drawer Body --}}
                <div class="flex-1 overflow-y-auto px-5 py-5 space-y-5">
                    @if ($effectiveDrawerTab === 'riwayat')
                        <div id="riwayat-pmh-{{ $pmh['id'] }}">
                            @include('livewire.partials.permohonan-history-timeline', [
                                'history' => $pmh['history'],
                                'compact' => false,
                            ])
                        </div>
                    @else
                        @if ($confirmingCancelPermohonan)
                            <div class="space-y-3 rounded-xl bg-md-error-container/45 p-4">
                                <h3 class="text-sm font-bold text-md-on-error-container">Konfirmasi Pembatalan (Void) Permohonan</h3>
                                <p class="text-xs text-md-on-error-container">
                                    Permohonan yang di-void tidak dapat diajukan ulang atau dicairkan.
                                </p>
                                <label for="batal-pmh-{{ $pmh['id'] }}" class="sr-only">Alasan pembatalan</label>
                                <textarea
                                    id="batal-pmh-{{ $pmh['id'] }}"
                                    wire:model="permohonanCancelNotes"
                                    rows="3"
                                    maxlength="1000"
                                    aria-invalid="{{ $errors->has('permohonanCancelNotes') ? 'true' : 'false' }}"
                                    placeholder="Tuliskan alasan pembatalan (minimal 5 karakter)…"
                                    class="hallmark-field w-full rounded-xl bg-md-surface-container-lowest px-3.5 py-2.5 text-sm text-md-on-surface"
                                ></textarea>
                                @error('permohonanCancelNotes')
                                    <p role="alert" class="text-xs font-medium text-md-error">{{ $message }}</p>
                                @enderror
                                <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                    <button
                                        type="button"
                                        wire:click="$set('confirmingCancelPermohonan', false)"
                                        class="hallmark-control min-h-[44px] rounded-lg border border-md-outline bg-md-surface-container-lowest px-4 text-xs font-semibold text-md-on-surface hover:bg-md-surface-container cursor-pointer whitespace-nowrap"
                                    >
                                        Kembali
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="batalkanPermohonan({{ $pmh['id'] }})"
                                        wire:loading.attr="disabled"
                                        class="hallmark-control min-h-[44px] rounded-full bg-md-error px-5 text-xs font-semibold text-md-on-error hover:bg-md-error-hover cursor-pointer whitespace-nowrap"
                                    >
                                        Konfirmasi Batalkan (Void)
                                    </button>
                                </div>
                            </div>
                        @else
                            {{-- Live Financial Delta Strip --}}
                            <dl class="grid grid-cols-3 gap-3 rounded-xl bg-md-surface-container-low px-4 py-3 text-xs">
                                <div>
                                    <dt class="text-md-on-surface-variant">Total Diajukan</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold text-md-on-surface tabular-nums">
                                        Rp {{ number_format($pmh['totalDiminta'], 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-md-on-surface-variant">Total Disetujui</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold text-md-primary tabular-nums" x-text="formatRp(approvedTotal)">
                                        Rp {{ number_format($pmh['totalDiminta'], 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-md-on-surface-variant">Selisih</dt>
                                    <dd
                                        class="mt-0.5 text-sm font-bold tabular-nums"
                                        :class="approvedTotal === requestedTotal ? 'text-md-tertiary' : (approvedTotal < requestedTotal ? 'text-md-on-warning-container' : 'text-md-error')"
                                        x-text="approvedTotal === requestedTotal ? 'Sesuai' : ((approvedTotal < requestedTotal ? '-' : '+') + formatRp(approvedTotal - requestedTotal))"
                                    >
                                        Sesuai
                                    </dd>
                                </div>
                            </dl>

                            @if ($pmh['catatanOver'])
                                <div class="rounded-xl border border-md-error/40 bg-md-error-container/40 px-4 py-3 text-xs text-md-on-error-container">
                                    <span class="font-bold">Catatan Over Budget:</span> {{ $pmh['catatanOver'] }}
                                </div>
                            @endif

                            {{-- Itemized Nominal Table --}}
                            <div class="space-y-2">
                                <h3 class="text-xs font-semibold text-md-on-surface-variant">
                                    Rincian Item &amp; Penetapan Nominal
                                </h3>
                                <div class="overflow-x-auto rounded-xl border border-md-outline-variant">
                                    <table class="w-full text-left text-xs">
                                        <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 font-medium text-md-on-surface-variant">
                                            <tr>
                                                <th class="py-2.5 px-3">Uraian</th>
                                                <th class="py-2.5 px-3 text-right whitespace-nowrap">Diminta</th>
                                                <th class="py-2.5 px-3 w-44 text-right whitespace-nowrap">Disetujui (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-md-outline-variant/65">
                                            @foreach ($pmh['items'] as $pmhRow)
                                                <tr wire:key="drawer-pmh-row-{{ $pmh['id'] }}-{{ $pmhRow->id }}">
                                                    <td class="py-2.5 px-3 font-medium text-md-on-surface">{{ $pmhRow->uraian }}</td>
                                                    <td class="py-2.5 px-3 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap">
                                                        Rp {{ number_format($pmhRow->jumlah_diminta, 0, ',', '.') }}
                                                    </td>
                                                    <td class="py-2.5 px-3 text-right">
                                                        <div
                                                            x-data="{
                                                                display: '',
                                                                init() {
                                                                    let val = $wire.get('permohonanApprovedAmounts.{{ $pmhRow->id }}');
                                                                    if (val || val === 0) {
                                                                        this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                                                    }
                                                                    $watch('$wire.permohonanApprovedAmounts[{{ $pmhRow->id }}]', (v) => {
                                                                        if (v === null || v === undefined || v === '') {
                                                                            this.display = '';
                                                                            return;
                                                                        }
                                                                        const clean = v.toString().replace(/\D/g, '');
                                                                        const formatted = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                                        if (this.display !== formatted) {
                                                                            this.display = formatted;
                                                                        }
                                                                    });
                                                                },
                                                                onInput(e) {
                                                                    let clean = e.target.value.replace(/\D/g, '');
                                                                    this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                                    e.target.value = this.display;
                                                                    $wire.set('permohonanApprovedAmounts.{{ $pmhRow->id }}', clean !== '' ? parseInt(clean, 10) : null, false);
                                                                }
                                                            }"
                                                            class="relative flex items-center"
                                                        >
                                                            <span class="pointer-events-none absolute left-2.5 text-[11px] font-semibold text-md-on-surface-variant">Rp</span>
                                                            <input
                                                                type="text"
                                                                x-model="display"
                                                                @input="onInput($event)"
                                                                @blur="if (display === '') { display = '0'; $wire.set('permohonanApprovedAmounts.{{ $pmhRow->id }}', 0, false); }"
                                                                inputmode="numeric"
                                                                placeholder="0"
                                                                aria-label="Nominal disetujui (Rp) untuk {{ $pmhRow->uraian }}"
                                                                aria-invalid="{{ $errors->has('permohonanApprovedAmounts.' . $pmhRow->id) ? 'true' : 'false' }}"
                                                                class="hallmark-field w-full min-h-[44px] rounded-lg bg-md-surface-container-lowest pl-8 pr-2.5 py-1 text-right font-mono text-xs font-bold text-md-on-surface tabular-nums"
                                                                required
                                                            />
                                                        </div>
                                                        @error('permohonanApprovedAmounts.' . $pmhRow->id)
                                                            <p role="alert" class="mt-1 text-right text-[11px] text-md-error">{{ $message }}</p>
                                                        @enderror
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @error('permohonanApprovedAmounts')
                                    <p role="alert" class="text-xs font-medium text-md-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="catatan-keu-{{ $pmh['id'] }}" class="mb-1 block text-xs font-semibold text-md-on-surface-variant">
                                    Catatan Keuangan (Opsional)
                                </label>
                                <textarea
                                    id="catatan-keu-{{ $pmh['id'] }}"
                                    wire:model="permohonanNotes"
                                    rows="2"
                                    maxlength="1000"
                                    aria-invalid="{{ $errors->has('permohonanNotes') ? 'true' : 'false' }}"
                                    placeholder="Catatan verifikasi atau alasan penyesuaian nominal…"
                                    class="hallmark-field w-full rounded-xl bg-md-surface-container-lowest px-3.5 py-2.5 text-sm text-md-on-surface"
                                ></textarea>
                                @error('permohonanNotes')
                                    <p role="alert" class="mt-1 text-xs font-medium text-md-error">{{ $message }}</p>
                                @enderror
                            </div>

                            @include('livewire.partials.approval-read-carefully-warning')
                        @endif
                    @endif
                </div>

                {{-- Sticky Bottom Action Footer (Keputusan Keuangan) --}}
                @if ($effectiveDrawerTab === 'keputusan' && ! $confirmingCancelPermohonan)
                    <div class="shrink-0 border-t border-md-outline-variant bg-md-surface-container-lowest px-5 py-4 flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="bukaBatalPermohonan({{ $pmh['id'] }})"
                                wire:loading.attr="disabled"
                                class="hallmark-control min-h-[44px] rounded-lg border border-md-outline-variant px-3.5 text-xs font-semibold text-md-error hover:bg-md-error-container/40 transition-colors cursor-pointer whitespace-nowrap"
                            >
                                Batalkan
                            </button>
                            <a
                                href="{{ route('permohonan.detail', ['id' => $pmh['id'], 'tolak' => 1]) }}"
                                wire:navigate
                                class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg border border-md-outline-variant px-3.5 text-xs font-semibold text-md-error hover:bg-md-error-container/40 transition-colors whitespace-nowrap"
                            >
                                Tolak Pengajuan
                            </a>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="openConfirm(false, $el)"
                                wire:loading.attr="disabled"
                                class="hallmark-control min-h-[44px] rounded-full bg-md-tertiary-container px-5 text-xs font-semibold text-md-on-tertiary-container hover:bg-md-tertiary hover:text-md-on-tertiary transition-colors cursor-pointer whitespace-nowrap"
                            >
                                Setujui
                            </button>
                            <button
                                type="button"
                                @click="openConfirm(true, $el)"
                                wire:loading.attr="disabled"
                                class="hallmark-control min-h-[44px] rounded-full bg-md-primary px-6 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer whitespace-nowrap"
                            >
                                Setujui &amp; Proses
                            </button>
                        </div>
                    </div>

                    {{-- Confirmation Modal Over Drawer --}}
                    <div
                        x-show="confirmOpen"
                        @keydown.escape.window.stop="if (confirmOpen) closeConfirm()"
                        x-cloak
                        class="fixed inset-0 z-[60] grid place-items-center p-4 bg-md-scrim"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Konfirmasi Persetujuan Permohonan"
                    >
                        <div
                            @click.outside="closeConfirm()"
                            class="w-full max-w-md space-y-4 rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest p-6 shadow-lg"
                        >
                            <div class="flex items-center justify-between border-b border-md-outline-variant pb-3">
                                <h3 class="text-base font-bold text-md-primary" x-text="confirmAndProcess ? 'Konfirmasi Setujui & Proses PPD' : 'Konfirmasi Persetujuan Sementara'"></h3>
                                <button
                                    type="button"
                                    @click="closeConfirm()"
                                    aria-label="Tutup dialog"
                                    class="hallmark-control inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl text-md-on-surface-variant hover:bg-md-surface-container cursor-pointer"
                                >
                                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            @include('livewire.partials.approval-read-carefully-warning')

                            <p class="text-xs text-md-on-surface" x-text="confirmAndProcess ? 'Permohonan siap diproses ke PPD dan tidak bisa ditolak lagi.' : 'Nominal disimpan, tetapi permohonan belum bisa dicairkan dan masih bisa ditolak.'"></p>

                            <div class="flex items-center justify-end gap-2.5 border-t border-md-outline-variant pt-3">
                                <button
                                    type="button"
                                    x-ref="cancelConfirmBtn"
                                    @click="closeConfirm()"
                                    class="hallmark-control min-h-[44px] rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low cursor-pointer whitespace-nowrap"
                                >
                                    Periksa Kembali
                                </button>
                                <button
                                    type="button"
                                    wire:loading.attr="disabled"
                                    @click="confirmOpen = false; if (confirmAndProcess) { $wire.setujuiDanProsesPermohonan({{ $pmh['id'] }}); } else { $wire.setujuiPermohonan({{ $pmh['id'] }}); }"
                                    class="hallmark-control min-h-[44px] rounded-full px-5 text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                                    :class="confirmAndProcess ? 'bg-md-primary hover:bg-md-primary-hover text-md-on-primary' : 'bg-md-tertiary hover:bg-md-tertiary-hover text-md-on-tertiary'"
                                    x-text="confirmAndProcess ? 'Setujui & Proses' : 'Setujui Sementara'"
                                ></button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- SLIDE-OVER INSPECTOR DRAWER: LAPORAN (UMP)                            --}}
    {{-- ===================================================================== --}}
    @if ($activeTab === 'laporan' && $activeDrawerUmp !== null)
        @php $ump = $activeDrawerUmp; @endphp
        <div class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-labelledby="drawer-ump-title">
            <div wire:click="tutupDrawer" class="fixed inset-0 bg-md-scrim" aria-hidden="true"></div>

            <div class="relative z-10 flex h-full w-full max-w-xl flex-col bg-md-surface-container-lowest border-l border-md-outline-variant shadow-lg">
                <div class="shrink-0 border-b border-md-outline-variant bg-md-surface-container-low/65 px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-bold text-md-primary">{{ $ump['number'] }}</span>
                            <h2 id="drawer-ump-title" class="mt-1 text-base font-bold text-md-on-surface leading-snug break-words">
                                {{ $ump['activity'] }}
                            </h2>
                            <dl class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-md-on-surface-variant">
                                <div class="flex gap-1"><dt class="font-medium">Unit:</dt><dd class="text-md-on-surface">{{ $ump['unit'] ?: '-' }}</dd></div>
                                <div class="flex gap-1"><dt class="font-medium">PJ:</dt><dd class="text-md-on-surface">{{ $ump['pjName'] }}</dd></div>
                                <div class="tabular-nums">{{ $ump['itemsCount'] }} baris · {{ $ump['buktiCount'] }} bukti transaksi</div>
                            </dl>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <a href="{{ $ump['url'] }}" wire:navigate class="hallmark-control inline-flex min-h-[44px] items-center rounded-lg px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container whitespace-nowrap">
                                Detail UMP
                            </a>
                            <button
                                type="button"
                                wire:click="tutupDrawer"
                                aria-label="Tutup panel laporan"
                                class="hallmark-control inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl text-md-on-surface-variant hover:bg-md-surface-container cursor-pointer"
                            >
                                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto px-5 py-5 space-y-5">
                    <dl class="grid grid-cols-3 gap-3 rounded-xl bg-md-surface-container-low px-4 py-3 text-xs font-mono tabular-nums">
                        <div>
                            <dt class="font-sans text-md-on-surface-variant">Dana Diterima</dt>
                            <dd class="mt-0.5 text-sm font-bold text-md-primary">Rp {{ number_format($ump['amount'], 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="font-sans text-md-on-surface-variant">Penggunaan</dt>
                            <dd class="mt-0.5 text-sm font-bold text-md-on-surface">Rp {{ number_format($ump['usedAmount'], 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="font-sans text-md-on-surface-variant">Saldo / Defisit</dt>
                            <dd class="mt-0.5 text-sm font-bold {{ ($ump['kekurangan'] > 0 || $ump['saldo'] < 0) ? 'text-md-error' : 'text-md-tertiary' }}">
                                {{ ($ump['kekurangan'] > 0 || $ump['saldo'] < 0) ? 'Defisit ' : '' }}Rp {{ number_format(abs($ump['saldo']), 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>

                    @if ($ump['canReview'] && $dokumenDipilih === $ump['id'])
                        <form id="panel-periksa-ump-{{ $ump['id'] }}" wire:submit="verifikasi({{ $ump['id'] }})" class="space-y-4">
                            <div>
                                <label for="catatan-verifikasi-{{ $ump['id'] }}" class="block text-sm font-semibold text-md-primary">
                                    Periksa Kelengkapan Laporan
                                </label>
                                <p id="petunjuk-catatan-{{ $ump['id'] }}" class="mt-1 text-xs text-md-on-surface-variant">
                                    Catatan opsional untuk verifikasi; wajib diisi minimal 5 karakter jika dikembalikan ke PJ untuk perbaikan.
                                </p>
                                <textarea
                                    id="catatan-verifikasi-{{ $ump['id'] }}"
                                    wire:model="catatan"
                                    aria-describedby="petunjuk-catatan-{{ $ump['id'] }}{{ $errors->has('catatan') ? ' kesalahan-catatan' : '' }}"
                                    aria-invalid="{{ $errors->has('catatan') ? 'true' : 'false' }}"
                                    rows="4"
                                    maxlength="1000"
                                    placeholder="Tuliskan catatan pemeriksaan atau alasan perbaikan…"
                                    class="hallmark-field mt-2 w-full rounded-xl bg-md-surface-container-lowest px-3.5 py-2.5 text-sm text-md-on-surface"
                                ></textarea>
                                @error('catatan')
                                    <p id="kesalahan-catatan" role="alert" class="mt-1.5 text-xs font-medium text-md-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-md-outline-variant">
                                <button type="button" wire:click="kembalikan({{ $ump['id'] }})" wire:loading.attr="disabled"
                                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-lg border border-md-warning-outline bg-md-warning-container px-4 text-xs font-semibold text-md-on-warning-container hover:bg-md-warning hover:text-md-on-warning transition-colors cursor-pointer">
                                    Kembalikan untuk Perbaikan
                                </button>
                                <button type="submit" wire:loading.attr="disabled"
                                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-full bg-md-primary px-5 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer">
                                    Verifikasi &amp; Minta Persetujuan
                                </button>
                            </div>
                        </form>
                    @elseif ($ump['canApprove'] && $approvalTargetId === $ump['id'])
                        <form id="panel-persetujuan-ump-{{ $ump['id'] }}" wire:submit="prosesPersetujuan({{ $ump['id'] }})" class="space-y-4">
                            <div>
                                <h3 class="text-sm font-bold text-md-primary">
                                    @if ($approvalAction === 'setuju')
                                        Konfirmasi Persetujuan Laporan
                                    @elseif ($approvalAction === 'perbaikan')
                                        Minta Perbaikan Laporan
                                    @else
                                        Konfirmasi Void Laporan
                                    @endif
                                </h3>
                                <p class="mt-1 text-xs text-md-on-surface-variant">
                                    @if ($approvalAction === 'setuju')
                                        Persetujuan dicatat dengan nama dan jabatan Anda pada tahap berjalan.
                                    @elseif ($approvalAction === 'perbaikan')
                                        Laporan dikembalikan ke Penanggung Jawab untuk perbaikan dan harus melalui Verifikasi Keuangan ulang.
                                    @else
                                        Laporan yang di-void tidak dapat diproses lebih lanjut.
                                    @endif
                                </p>
                            </div>

                            @if ($approvalAction === 'setuju')
                                @include('livewire.partials.approval-read-carefully-warning', [
                                    'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh rincian penggunaan dana, saldo/kekurangan, nomor bukti, serta lampiran nota Laporan dengan teliti sebelum menyetujui.',
                                ])
                            @endif

                            <div>
                                <label for="approval-notes-{{ $ump['id'] }}" class="mb-1 block text-xs font-semibold text-md-on-surface-variant">
                                    Catatan {{ $approvalAction === 'setuju' ? '(Opsional)' : '(Wajib, minimal 5 karakter)' }}
                                </label>
                                <textarea
                                    id="approval-notes-{{ $ump['id'] }}"
                                    wire:model="approvalNotes"
                                    aria-describedby="{{ $errors->has('approvalNotes') ? 'kesalahan-persetujuan' : '' }}"
                                    aria-invalid="{{ $errors->has('approvalNotes') ? 'true' : 'false' }}"
                                    rows="4"
                                    maxlength="1000"
                                    placeholder="Tuliskan catatan di sini…"
                                    class="hallmark-field w-full rounded-xl bg-md-surface-container-lowest px-3.5 py-2.5 text-sm text-md-on-surface"
                                ></textarea>
                                @error('approvalNotes')
                                    <p id="kesalahan-persetujuan" role="alert" class="mt-1.5 text-xs font-medium text-md-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-md-outline-variant">
                                <button type="button" wire:click="tutupPersetujuan" wire:loading.attr="disabled"
                                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-on-surface-variant hover:bg-md-surface-container transition-colors cursor-pointer">
                                    Tutup
                                </button>
                                <button type="submit" wire:loading.attr="disabled"
                                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-full px-5 text-xs font-semibold transition-colors cursor-pointer {{ $approvalAction === 'setuju' ? 'bg-md-tertiary text-md-on-tertiary hover:bg-md-tertiary-hover' : ($approvalAction === 'perbaikan' ? 'bg-md-warning text-md-on-warning hover:bg-md-warning-hover' : 'bg-md-error text-md-on-error hover:bg-md-error-hover') }}">
                                    Konfirmasi
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
