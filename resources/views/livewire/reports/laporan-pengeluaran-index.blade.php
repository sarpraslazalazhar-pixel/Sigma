<div class="space-y-5">
    {{-- 1. Editorial Workbench Header + Primary CTA --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold text-md-primary tracking-tight">
                Laporan Pengeluaran Bulanan
            </h1>
            <p class="text-xs sm:text-sm text-md-on-surface-variant mt-1">
                Matriks realisasi penyerapan anggaran per bulan (Januari s.d Desember) sesuai standar pelaporan institusi.
            </p>
        </div>

        <div class="shrink-0">
            <button
                type="button"
                wire:click="exportExcel"
                wire:loading.attr="disabled"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 rounded-full bg-md-tertiary hover:bg-md-tertiary-hover text-md-on-tertiary text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <span wire:loading.remove wire:target="exportExcel" class="inline-flex items-center gap-1.5">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor Excel (.xlsx)</span>
                </span>
                <span wire:loading.inline-flex wire:target="exportExcel" class="items-center gap-1.5">
                    <svg aria-hidden="true" class="animate-spin w-4 h-4 text-md-on-tertiary shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Mengunduh...</span>
                </span>
            </button>
        </div>
    </header>

    {{-- 2. Unified Hairline KPI Ledger Strip --}}
    <dl class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-outline-variant grid grid-cols-2 lg:grid-cols-4 gap-px">
        <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
            <dt class="text-xs font-medium text-md-on-surface-variant">Total Plafon RAB</dt>
            <dd class="mt-1 font-mono text-base sm:text-lg font-bold text-md-on-surface tabular-nums">
                Rp {{ number_format($totalPlafonAll, 0, ',', '.') }}
            </dd>
        </div>

        <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
            <dt class="text-xs font-medium text-md-on-warning-container">Total Realisasi</dt>
            <dd class="mt-1 font-mono text-base sm:text-lg font-bold text-md-on-surface tabular-nums">
                Rp {{ number_format($totalPengeluaranAll, 0, ',', '.') }}
            </dd>
        </div>

        <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
            <dt class="text-xs font-medium text-md-primary">Sisa Anggaran</dt>
            <dd class="mt-1 font-mono text-base sm:text-lg font-bold text-md-primary tabular-nums">
                Rp {{ number_format($sisaAll, 0, ',', '.') }}
            </dd>
        </div>

        <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
            <dt class="text-xs font-medium text-md-tertiary">Serapan Kumulatif</dt>
            <dd class="mt-1 font-mono text-base sm:text-lg font-bold text-md-tertiary tabular-nums">
                {{ $serapanAll }}%
            </dd>
        </div>
    </dl>

    {{-- 3. Compact Filter Toolbar --}}
    <section aria-label="Filter laporan pengeluaran" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3 sm:space-y-0 sm:flex sm:items-center sm:justify-between sm:gap-4">
        <div class="flex items-center gap-2.5">
            <label for="ta-filter" class="text-xs font-medium text-md-on-surface-variant shrink-0">
                Tahun Anggaran:
            </label>
            <select
                id="ta-filter"
                wire:model.live="tahun_anggaran_id"
                class="hallmark-field min-h-[44px] rounded-xl bg-md-surface-container-lowest px-3 py-2 text-xs text-md-on-surface cursor-pointer"
            >
                @foreach ($years as $year)
                    <option value="{{ $year->id }}">
                        TA {{ $year->tahun }} ({{ ucfirst($year->status) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 sm:max-w-md sm:ml-auto">
            <div class="relative flex-1">
                <label for="pengeluaran-search" class="sr-only">Cari kode atau nama pos</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-md-on-surface-variant">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    id="pengeluaran-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kode atau nama pos..."
                    class="hallmark-field block w-full min-h-[44px] pl-9 pr-3 py-2 rounded-xl bg-md-surface-container-lowest text-xs text-md-on-surface placeholder:text-md-on-surface-variant"
                />
            </div>

            <select
                id="bulan-filter"
                aria-label="Filter bulan"
                wire:model.live="selectedMonth"
                class="hallmark-field min-h-[44px] rounded-xl bg-md-surface-container-lowest px-3 py-2 text-xs text-md-on-surface shrink-0 cursor-pointer"
            >
                <option value="">Semua Bulan (Jan - Des)</option>
                @foreach ($monthNames as $num => $name)
                    <option value="{{ $num }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
    </section>

    <div
        wire:loading.block
        wire:target="tahun_anggaran_id,search,selectedMonth"
        role="status"
        class="w-full rounded-xl border border-md-outline-variant bg-md-surface-container-low px-4 py-2.5 text-xs font-medium text-md-on-surface-variant"
    >
        Memperbarui matriks pengeluaran bulanan...
    </div>

    @php
        $isMonthFiltered = $selectedMonth !== null;
        $visibleMonths = $isMonthFiltered ? [$selectedMonth => $monthNames[$selectedMonth]] : $monthNames;
        $highlightMonth = ($selectedYear && (int) $selectedYear->tahun === (int) now()->year) ? (int) now()->month : null;
        $tableWidthClass = $isMonthFiltered ? 'w-full table-fixed' : 'w-[1888px] table-fixed';

        $headKode = $isMonthFiltered ? '' : 'sticky left-0 z-30';
        $headKeterangan = $isMonthFiltered ? '' : 'sticky left-[96px] z-30 border-r border-md-on-primary/15 shadow-[6px_0_8px_-6px_var(--color-md-shadow-tint)]';
        $headTotal = $isMonthFiltered ? '' : 'sticky right-[168px] z-30 border-l border-md-on-primary/15 shadow-[-6px_0_8px_-6px_var(--color-md-shadow-tint)]';
        $headSisa = $isMonthFiltered ? '' : 'sticky right-[56px] z-30';
        $headSerapan = $isMonthFiltered ? '' : 'sticky right-0 z-30';

        $bodyKode = $isMonthFiltered ? '' : 'sticky left-0 z-10';
        $bodyKeterangan = $isMonthFiltered ? '' : 'sticky left-[96px] z-10 border-r border-md-outline-variant shadow-[6px_0_8px_-6px_var(--color-md-shadow-tint)]';
        $bodyTotal = $isMonthFiltered ? '' : 'sticky right-[168px] z-10 border-l border-md-outline-variant shadow-[-6px_0_8px_-6px_var(--color-md-shadow-tint)]';
        $bodySisa = $isMonthFiltered ? '' : 'sticky right-[56px] z-10';
        $bodySerapan = $isMonthFiltered ? '' : 'sticky right-0 z-10';
    @endphp

    {{-- VIEW 1: MOBILE-FIRST (< 1024px): Flat Hairline Ledger (zero nested gray boxes) --}}
    <div class="block lg:hidden overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest divide-y divide-md-outline-variant">
        @forelse ($reportData as $row)
            @php
                $isExpanded = in_array($row['id'], $expandedMobileNodes);
            @endphp
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-sm bg-md-primary-container text-md-on-primary-container">
                                {{ $row['kode'] }}
                            </span>
                            <span class="text-[11px] font-medium text-md-on-surface-variant">
                                Depth {{ $row['depth'] }}
                            </span>
                        </div>
                        <h2 class="text-sm font-semibold text-md-on-surface leading-snug break-words">
                            {{ $row['nama'] }}
                        </h2>
                    </div>

                    <div class="text-right shrink-0">
                        <span class="text-[11px] text-md-on-surface-variant block">Serapan</span>
                        <span class="font-mono text-xs font-bold tabular-nums {{ $row['persentase_penyerapan'] > 100 ? 'text-md-error' : ($row['persentase_penyerapan'] >= 80 ? 'text-md-on-warning-container' : 'text-md-tertiary') }}">
                            {{ $row['persentase_penyerapan'] }}%
                        </span>
                    </div>
                </div>

                {{-- Progress Bar Penyerapan --}}
                <div class="w-full bg-md-surface-container rounded-full h-1.5 overflow-hidden">
                    <div
                        class="h-full rounded-full transition-all duration-300 {{ $row['persentase_penyerapan'] > 100 ? 'bg-md-error' : ($row['persentase_penyerapan'] >= 80 ? 'bg-md-warning' : 'bg-md-tertiary') }}"
                        style="width: {{ min(100, $row['persentase_penyerapan']) }}%"
                    ></div>
                </div>

                {{-- Ringkasan Nominal (Plafon vs Total): flat hairline dl --}}
                <dl class="grid grid-cols-2 gap-4 pt-2.5 border-t border-md-outline-variant/65 text-xs">
                    <div>
                        <dt class="text-[11px] text-md-on-surface-variant">RAB {{ $selectedYear ? $selectedYear->tahun : '2026' }}</dt>
                        <dd class="font-mono font-bold text-md-on-surface tabular-nums mt-0.5">
                            Rp {{ number_format($row['plafon_rab'], 0, ',', '.') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-md-on-surface-variant">Total Realisasi</dt>
                        <dd class="font-mono font-bold text-md-on-surface tabular-nums mt-0.5">
                            Rp {{ number_format($row['total_pengeluaran'], 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>

                {{-- Accordion Toggle Button (tap target >= 44px) --}}
                <button
                    type="button"
                    wire:click="toggleMobileNode({{ $row['id'] }})"
                    aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                    class="hallmark-control w-full min-h-[44px] flex items-center justify-between px-3.5 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-low hover:bg-md-surface-container text-xs font-semibold text-md-primary transition-colors cursor-pointer"
                >
                    <span>Rincian Bulanan {{ $isMonthFiltered ? $monthNames[$selectedMonth] : '(Jan - Des)' }}</span>
                    <svg aria-hidden="true" class="w-4 h-4 transform transition-transform {{ $isExpanded ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Flat Hairline 12-Month Breakdown (Tanpa Overflow Horizontal / Nested Boxes) --}}
                @if ($isExpanded)
                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2.5 pt-3 border-t border-md-outline-variant/65 text-xs">
                        @foreach ($monthNames as $mNum => $mName)
                            @if ($selectedMonth === null || $selectedMonth == $mNum)
                                <div class="border-b border-md-outline-variant/45 pb-1.5">
                                    <dt class="text-[11px] text-md-on-surface-variant">{{ $mName }}</dt>
                                    <dd class="font-mono font-semibold text-md-on-surface tabular-nums mt-0.5">
                                        Rp {{ number_format($row['months'][$mNum], 0, ',', '.') }}
                                    </dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-md-on-surface-variant text-xs">
                Tidak ada data kode anggaran untuk laporan pengeluaran.
            </div>
        @endforelse
    </div>

    {{-- VIEW 2: DESKTOP (Horizontal Scroll Container Terisolasi, >= 1024px) --}}
    <div
        class="hidden lg:block bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant overflow-hidden"
        x-data="{
            isScrollable: {{ ! $isMonthFiltered ? 'true' : 'false' }},
            isDown: false,
            isDragging: false,
            startX: 0,
            scrollLeft: 0,
            canScrollLeft: false,
            canScrollRight: true,
            init() {
                if (!this.isScrollable) return;
                this.$nextTick(() => {
                    this.updateScrollState();
                });
                const container = this.$refs.matrixContainer;
                if (container) {
                    container.addEventListener('scroll', () => this.updateScrollState(), { passive: true });
                    window.addEventListener('resize', () => this.updateScrollState(), { passive: true });
                }
            },
            updateScrollState() {
                const el = this.$refs.matrixContainer;
                if (!el) return;
                this.canScrollLeft = el.scrollLeft > 10;
                this.canScrollRight = el.scrollLeft < (el.scrollWidth - el.clientWidth - 10);
            },
            scrollBy(amount) {
                const el = this.$refs.matrixContainer;
                if (!el) return;
                el.scrollBy({ left: amount, behavior: 'smooth' });
            },
            scrollToStart() {
                const el = this.$refs.matrixContainer;
                if (!el) return;
                el.scrollTo({ left: 0, behavior: 'smooth' });
            },
            scrollToEnd() {
                const el = this.$refs.matrixContainer;
                if (!el) return;
                el.scrollTo({ left: el.scrollWidth, behavior: 'smooth' });
            },
            startDrag(e) {
                if (!this.isScrollable || e.button !== 0) return;
                this.isDown = true;
                this.isDragging = false;
                this.startX = e.pageX;
                const el = this.$refs.matrixContainer;
                this.scrollLeft = el.scrollLeft;
            },
            doDrag(e) {
                if (!this.isDown || !this.isScrollable) return;
                const walk = e.pageX - this.startX;
                if (Math.abs(walk) > 3) {
                    this.isDragging = true;
                    e.preventDefault();
                    const el = this.$refs.matrixContainer;
                    el.scrollLeft = this.scrollLeft - walk;
                }
            },
            stopDrag() {
                if (!this.isDown) return;
                this.isDown = false;
                setTimeout(() => {
                    this.isDragging = false;
                }, 50);
            }
        }"
        @mouseup.window="stopDrag()"
        @mousemove.window="doDrag($event)"
    >
        @if (! $isMonthFiltered)
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-4 py-2.5 border-b border-md-outline-variant bg-md-surface-container-low text-xs text-md-on-surface-variant">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-sm bg-md-primary-container text-md-on-primary-container shrink-0">
                        <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </span>
                    <p class="text-xs text-md-on-surface-variant font-medium">
                        <span class="font-semibold text-md-on-surface">Geser Matriks:</span>
                        Klik &amp; seret kursor mouse untuk menggeser bulan, atau gunakan tombol navigasi. Kolom kode &amp; ringkasan tetap terkunci.
                    </p>
                </div>

                {{-- Tombol Navigasi Geser Horizontal --}}
                <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-auto">
                    <button
                        type="button"
                        @click="scrollToStart()"
                        :disabled="!canScrollLeft"
                        :class="!canScrollLeft ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant' : 'bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface border-md-outline-variant cursor-pointer'"
                        class="hallmark-control min-h-[36px] px-2.5 py-1 rounded-lg border text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                        title="Geser ke awal (Januari)"
                        aria-label="Geser ke awal Januari"
                    >
                        <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                        </svg>
                        <span>Awal</span>
                    </button>

                    <button
                        type="button"
                        @click="scrollBy(-320)"
                        :disabled="!canScrollLeft"
                        :class="!canScrollLeft ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant' : 'bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface border-md-outline-variant cursor-pointer'"
                        class="hallmark-control min-h-[36px] px-2.5 py-1 rounded-lg border text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                        title="Geser ke kiri"
                        aria-label="Geser ke kiri"
                    >
                        <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Kiri</span>
                    </button>

                    <button
                        type="button"
                        @click="scrollBy(320)"
                        :disabled="!canScrollRight"
                        :class="!canScrollRight ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant' : 'bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface border-md-outline-variant cursor-pointer'"
                        class="hallmark-control min-h-[36px] px-2.5 py-1 rounded-lg border text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                        title="Geser ke kanan"
                        aria-label="Geser ke kanan"
                    >
                        <span>Kanan</span>
                        <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="scrollToEnd()"
                        :disabled="!canScrollRight"
                        :class="!canScrollRight ? 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant' : 'bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface border-md-outline-variant cursor-pointer'"
                        class="hallmark-control min-h-[36px] px-2.5 py-1 rounded-lg border text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                        title="Geser ke akhir (Desember)"
                        aria-label="Geser ke akhir Desember"
                    >
                        <span>Akhir</span>
                        <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <div
            x-ref="matrixContainer"
            @mousedown="startDrag($event)"
            class="overflow-x-auto max-w-full focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-md-primary [&::-webkit-scrollbar]:h-2.5 [&::-webkit-scrollbar-track]:bg-md-surface-container-low [&::-webkit-scrollbar-thumb]:bg-md-outline-variant hover:[&::-webkit-scrollbar-thumb]:bg-md-outline [&::-webkit-scrollbar-thumb]:rounded-full transition-[cursor]"
            :class="{
                'cursor-grab': isScrollable && !isDragging,
                'cursor-grabbing select-none [&_*]:select-none': isDragging
            }"
            tabindex="0"
            role="region"
            aria-label="Matriks laporan pengeluaran bulanan"
        >
            <table
                class="{{ $tableWidthClass }} text-left text-xs whitespace-nowrap"
                :class="isScrollable ? (isDragging ? 'cursor-grabbing' : 'cursor-grab') : ''"
            >
                <colgroup>
                    @if ($isMonthFiltered)
                        <col class="w-[88px]">
                        <col>
                        <col class="w-[112px]">
                        <col class="w-[112px]">
                        <col class="w-[112px]">
                        <col class="w-[112px]">
                        <col class="w-[64px]">
                    @else
                        <col class="w-[96px]">
                        <col class="w-[200px]">
                        <col class="w-[112px]">
                        @foreach ($visibleMonths as $mNum => $mName)
                            <col class="w-[100px]">
                        @endforeach
                        <col class="w-[112px]">
                        <col class="w-[112px]">
                        <col class="w-[56px]">
                    @endif
                </colgroup>
                <thead class="bg-md-primary text-md-on-primary font-semibold text-xs">
                    <tr>
                        <th scope="col" class="py-3 px-2.5 text-left bg-md-primary {{ $headKode }}">Kode Pos</th>
                        <th scope="col" class="py-3 px-3 text-left bg-md-primary truncate {{ $headKeterangan }}" title="Keterangan Pos Anggaran">Keterangan Pos Anggaran</th>
                        <th scope="col" class="py-3 px-2.5 text-right bg-md-primary text-[11px]">RAB {{ $selectedYear ? $selectedYear->tahun : '2026' }} (Rp)</th>
                        @foreach ($visibleMonths as $mNum => $mName)
                            <th scope="col" class="py-3 px-2.5 text-right {{ $highlightMonth === $mNum ? 'bg-md-primary-hover' : 'bg-md-primary' }}">
                                {{ $isMonthFiltered ? $mName : substr($mName, 0, 3) }}
                            </th>
                        @endforeach
                        <th scope="col" class="py-3 px-2.5 text-right bg-md-primary {{ $headTotal }}">Total (Rp)</th>
                        <th scope="col" class="py-3 pl-2.5 pr-4 text-right bg-md-primary {{ $headSisa }}">Sisa (Rp)</th>
                        <th scope="col" class="py-3 px-1.5 text-center bg-md-primary text-[11px] {{ $headSerapan }}">Serapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/65">
                    @forelse ($reportData as $row)
                        @php
                            $paddingLeft = ($row['depth'] - 1) * 16;
                            $rowBg = $row['depth'] === 1 ? 'bg-md-surface-container-low group-hover:bg-md-surface-container' : 'bg-md-surface-container-lowest group-hover:bg-md-surface-container-low';
                            $summaryCellBg = $row['depth'] === 1 ? 'bg-md-surface-container group-hover:bg-md-surface-container-high' : 'bg-md-surface-container-low group-hover:bg-md-surface-container';
                        @endphp
                        <tr class="group transition-colors {{ $row['depth'] === 1 ? 'font-bold' : '' }}">
                            {{-- Sticky Column 1: Kode --}}
                            <td class="py-3 px-2.5 font-mono {{ $bodyKode }} {{ $rowBg }}">
                                <span class="px-2 py-0.5 rounded-sm bg-md-primary-container text-md-on-primary-container font-bold text-[11px]">
                                    {{ $row['kode'] }}
                                </span>
                            </td>

                            {{-- Sticky Column 2: Nama --}}
                            <td class="py-3 px-3 overflow-hidden {{ $bodyKeterangan }} {{ $rowBg }}" title="{{ $row['nama'] }}">
                                <span class="flex min-w-0 items-center gap-1.5" style="padding-left: {{ $paddingLeft }}px">
                                    @if ($row['depth'] > 1)
                                        <span class="text-md-outline shrink-0">└</span>
                                    @endif
                                    <span class="truncate min-w-0 text-md-on-surface">{{ $row['nama'] }}</span>
                                </span>
                            </td>

                            {{-- Plafon RAB --}}
                            <td class="py-3 px-2.5 text-right font-mono font-semibold tabular-nums text-md-on-surface {{ $rowBg }}">
                                {{ number_format($row['plafon_rab'], 0, ',', '.') }}
                            </td>

                            {{-- Bulan (terfilter / 12 bulan) --}}
                            @foreach ($visibleMonths as $mNum => $mName)
                                <td class="py-3 px-2.5 text-right font-mono tabular-nums text-md-on-surface-variant {{ $highlightMonth === $mNum ? 'bg-md-primary-container/60 group-hover:bg-md-primary-container text-md-on-primary-container' : $rowBg }}">
                                    {{ $row['months'][$mNum] > 0 ? number_format($row['months'][$mNum], 0, ',', '.') : '-' }}
                                </td>
                            @endforeach

                            {{-- Total Realisasi --}}
                            <td class="py-3 px-2.5 text-right font-mono font-bold tabular-nums text-md-on-surface {{ $bodyTotal }} {{ $summaryCellBg }}">
                                {{ number_format($row['total_pengeluaran'], 0, ',', '.') }}
                            </td>

                            {{-- Sisa --}}
                            <td class="py-3 pl-2.5 pr-4 text-right font-mono font-semibold tabular-nums text-md-on-surface {{ $bodySisa }} {{ $summaryCellBg }}">
                                {{ number_format($row['sisa_anggaran'], 0, ',', '.') }}
                            </td>

                            {{-- % Penyerapan --}}
                            <td class="py-3 px-1.5 text-center {{ $bodySerapan }} {{ $summaryCellBg }}">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm font-mono text-[10px] font-bold tabular-nums {{ $row['persentase_penyerapan'] > 100 ? 'bg-md-error-container text-md-on-error-container' : ($row['persentase_penyerapan'] >= 80 ? 'bg-md-warning-container text-md-on-warning-container' : 'bg-md-tertiary-container text-md-on-tertiary-container') }}">
                                    {{ $row['persentase_penyerapan'] }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + count($visibleMonths) }}" class="py-8 text-center text-md-on-surface-variant">
                                Tidak ada data pos anggaran yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
