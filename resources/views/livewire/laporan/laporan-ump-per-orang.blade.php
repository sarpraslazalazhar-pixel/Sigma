<div
    class="space-y-5"
    @keydown.escape.window="if ($wire.selectedUserId) { $wire.closeUserDetail(); }"
>
    {{-- 1. Editorial Workbench Header + Primary CTA --}}
    <header class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-md-on-surface-variant">Laporan Keuangan</p>
                <h1 class="text-2xl font-bold tracking-tight text-md-primary mt-0.5">
                    Rekap Laporan per Orang
                </h1>
                <p class="text-xs sm:text-sm text-md-on-surface-variant mt-0.5">
                    Pemantauan keterlibatan PJ dan seluruh penerima dana dalam Laporan (UMP), frekuensi pelaporan, serta total penggunaan dana per orang.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    class="hallmark-control inline-flex min-h-[44px] w-full sm:w-auto items-center justify-center gap-2 rounded-full bg-md-tertiary px-5 text-xs font-semibold text-md-on-tertiary hover:bg-md-tertiary-hover transition-colors cursor-pointer whitespace-nowrap"
                >
                    <span wire:loading.remove wire:target="exportExcel" class="inline-flex items-center gap-1.5">
                        <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Excel (.xlsx)</span>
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
        </div>

        {{-- 2. Unified Hairline KPI Ledger Strip (1 calm 4-column bar, zero icon-coin cards) --}}
        <dl class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-outline-variant grid grid-cols-2 lg:grid-cols-4 gap-px">
            <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
                <div>
                    <dt class="text-xs font-medium text-md-on-surface-variant">Total Dokumen Laporan</dt>
                    <dd class="mt-1 font-mono text-lg sm:text-xl font-bold tracking-tight text-md-primary tabular-nums">
                        {{ number_format($totalLaporan, 0, ',', '.') }}
                        <span class="font-sans text-xs font-medium text-md-on-surface-variant">Laporan</span>
                    </dd>
                </div>
                <span class="mt-1 text-[11px] text-md-on-surface-variant tabular-nums">
                    Dana diterima Rp {{ number_format($totalDanaDiterima, 0, ',', '.') }}
                </span>
            </div>

            <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
                <div>
                    <dt class="text-xs font-medium text-md-tertiary">Total Penggunaan Dana</dt>
                    <dd class="mt-1 font-mono text-lg sm:text-xl font-bold tracking-tight text-md-tertiary tabular-nums">
                        Rp {{ number_format($totalPenggunaan, 0, ',', '.') }}
                    </dd>
                </div>
                <span class="mt-1 text-[11px] text-md-on-surface-variant">Akumulasi rincian penggunaan terlapor</span>
            </div>

            <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
                <div>
                    <dt class="text-xs font-medium text-md-on-surface-variant">Pengguna Terlibat</dt>
                    <dd class="mt-1 font-mono text-lg sm:text-xl font-bold tracking-tight text-md-primary tabular-nums">
                        {{ number_format($totalOrang, 0, ',', '.') }}
                        <span class="font-sans text-xs font-medium text-md-on-surface-variant">Orang</span>
                    </dd>
                </div>
                <span class="mt-1 text-[11px] text-md-on-surface-variant">PJ &amp; penerima dana tercatat</span>
            </div>

            <div class="bg-md-surface-container-lowest p-4 flex flex-col justify-between">
                <div>
                    <dt class="text-xs font-medium text-md-on-surface-variant">Rata-rata per Laporan</dt>
                    <dd class="mt-1 font-mono text-lg sm:text-xl font-bold tracking-tight text-md-on-surface tabular-nums">
                        Rp {{ number_format($rataRata, 0, ',', '.') }}
                    </dd>
                </div>
                <span class="mt-1 text-[11px] text-md-on-surface-variant">Rata-rata penggunaan per dokumen</span>
            </div>
        </dl>

        {{-- 3. Flush Bottom-Rule Mode Tabs + Active Period Indicator --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-md-outline-variant">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1" role="tablist" aria-label="Tampilan Rekap Laporan">
                <button
                    type="button"
                    wire:click="setTab('rekap')"
                    role="tab"
                    aria-selected="{{ $activeTab === 'rekap' ? 'true' : 'false' }}"
                    class="hallmark-control relative inline-flex min-h-[44px] shrink-0 items-center gap-2 whitespace-nowrap pb-2.5 text-xs sm:text-sm transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $activeTab === 'rekap' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
                >
                    <span>Rekapitulasi per Orang</span>
                    <span class="inline-flex min-w-[22px] items-center justify-center rounded-sm px-1.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums {{ $activeTab === 'rekap' ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-surface-container text-md-on-surface-variant' }}">
                        {{ $totalOrang }}
                    </span>
                </button>

                <button
                    type="button"
                    wire:click="setTab('laporan')"
                    role="tab"
                    aria-selected="{{ $activeTab === 'laporan' ? 'true' : 'false' }}"
                    class="hallmark-control relative inline-flex min-h-[44px] shrink-0 items-center gap-2 whitespace-nowrap pb-2.5 text-xs sm:text-sm transition-colors cursor-pointer after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] {{ $activeTab === 'laporan' ? 'font-semibold text-md-primary after:bg-md-primary' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface after:bg-transparent' }}"
                >
                    <span>Semua Dokumen Laporan</span>
                    <span class="inline-flex min-w-[22px] items-center justify-center rounded-sm px-1.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums {{ $activeTab === 'laporan' ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-surface-container text-md-on-surface-variant' }}">
                        {{ $totalLaporan }}
                    </span>
                </button>
            </div>

            <div class="flex items-center gap-2 pb-2.5">
                <span class="text-xs text-md-on-surface-variant">Tahun Anggaran:</span>
                @if ($tahunFilter === 'all')
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-md-warning-container px-2.5 py-1 text-xs font-semibold text-md-on-warning-container">
                        <span>Semua Waktu (Lintas Tahun)</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>TA {{ $selectedYear?->tahun ?? '-' }}</span>
                        @if ($selectedYear?->status === 'aktif')
                            <span class="rounded-sm bg-md-tertiary-container px-1.5 py-0.5 text-[10px] font-semibold text-md-on-tertiary-container">Aktif</span>
                        @elseif ($selectedYear?->status === 'draft')
                            <span class="rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[10px] font-semibold text-md-on-warning-container">Draft</span>
                        @else
                            <span class="rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[10px] font-semibold text-md-on-surface-variant">Ditutup</span>
                        @endif
                    </span>
                @endif
            </div>
        </div>
    </header>

    {{-- 4. Compact Filter Toolbar --}}
    <section aria-label="Filter Rekap Laporan" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        {{-- Top Row: Search + Period Selector + Reset --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-lg">
                <label for="search" class="sr-only">Cari nama PJ/penerima, jabatan, no PPD, atau kegiatan</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-md-on-surface-variant">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    type="text"
                    id="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama PJ/penerima, jabatan, no PPD, atau kegiatan..."
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest pl-9 pr-10 py-2 text-xs text-md-on-surface placeholder:text-md-on-surface-variant"
                />
                @if ($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        aria-label="Hapus pencarian"
                        title="Hapus pencarian"
                        class="hallmark-control absolute inset-y-0 right-0 flex min-w-[44px] items-center justify-center rounded-r-xl text-md-on-surface-variant hover:text-md-on-surface cursor-pointer"
                    >
                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container p-1" role="group" aria-label="Rentang tahun anggaran">
                    <button
                        type="button"
                        wire:click="$set('tahunFilter', '')"
                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $tahunFilter === '' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        TA {{ $selectedYear?->tahun ?? '-' }} (Sesuai Pilihan)
                    </button>
                    <button
                        type="button"
                        wire:click="$set('tahunFilter', 'all')"
                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $tahunFilter === 'all' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        Semua Waktu
                    </button>
                </div>

                @if ($this->activeFilterCount > 0)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1.5 rounded-lg border border-md-error/40 bg-md-error-container/60 px-3 text-xs font-semibold text-md-on-error-container hover:bg-md-error-container transition-colors cursor-pointer whitespace-nowrap"
                    >
                        <svg aria-hidden="true" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Reset ({{ $this->activeFilterCount }})</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Second Row: Detailed Multi-Filter Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-2 border-t border-md-outline-variant/65">
            <div>
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Unit / Divisi</label>
                <x-searchable-select
                    wire:model.live="unitFilter"
                    :options="$unitOptions"
                    placeholder="Semua Unit & Divisi"
                    null-label="Semua Unit & Divisi"
                    search-placeholder="Ketik nama unit atau divisi..."
                />
            </div>

            <div>
                <label for="bulanFilter" class="block text-xs font-medium text-md-on-surface-variant mb-1">Bulan Laporan</label>
                <select
                    id="bulanFilter"
                    wire:model.live="bulanFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest py-2.5 px-3 text-xs text-md-on-surface cursor-pointer"
                >
                    <option value="">Semua Bulan (1 Tahun Penuh)</option>
                    <option value="1">Januari</option>
                    <option value="2">Februari</option>
                    <option value="3">Maret</option>
                    <option value="4">April</option>
                    <option value="5">Mei</option>
                    <option value="6">Juni</option>
                    <option value="7">Juli</option>
                    <option value="8">Agustus</option>
                    <option value="9">September</option>
                    <option value="10">Oktober</option>
                    <option value="11">November</option>
                    <option value="12">Desember</option>
                </select>
            </div>

            <div>
                <label for="sumberDanaFilter" class="block text-xs font-medium text-md-on-surface-variant mb-1">Sumber Dana</label>
                <select
                    id="sumberDanaFilter"
                    wire:model.live="sumberDanaFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest py-2.5 px-3 text-xs text-md-on-surface cursor-pointer"
                >
                    <option value="">Semua Sumber Dana</option>
                    @foreach ($sumberDanaList as $sd)
                        <option value="{{ $sd->id }}">{{ $sd->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="statusFilter" class="block text-xs font-medium text-md-on-surface-variant mb-1">Status Laporan</label>
                <select
                    id="statusFilter"
                    wire:model.live="statusFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest py-2.5 px-3 text-xs text-md-on-surface cursor-pointer"
                >
                    <option value="">Semua Status Aktif &amp; Selesai</option>
                    <option value="selesai">Selesai</option>
                    <option value="proses">Proses Persetujuan</option>
                    <option value="draft">Draft / Perlu Perbaikan</option>
                </select>
            </div>

            <div>
                <label for="sortBy" class="block text-xs font-medium text-md-on-surface-variant mb-1">Urutkan Data</label>
                <select
                    id="sortBy"
                    wire:model.live="sortBy"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest py-2.5 px-3 text-xs text-md-on-surface cursor-pointer"
                >
                    <option value="nominal_desc">Penggunaan Terbesar (#1 Teratas)</option>
                    <option value="nominal_asc">Penggunaan Terkecil</option>
                    <option value="laporan_desc">Frekuensi Laporan Terbanyak</option>
                    <option value="laporan_asc">Frekuensi Laporan Terendah</option>
                    <option value="name_asc">Nama Pengguna (A - Z)</option>
                </select>
            </div>
        </div>

        {{-- Active Filter Chips --}}
        @if ($this->activeFilterCount > 0)
            <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-md-outline-variant/65 text-xs">
                <span class="text-xs font-medium text-md-on-surface-variant mr-1">Filter aktif:</span>

                @if ($tahunFilter === 'all')
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-warning-container px-2.5 py-1 text-xs font-semibold text-md-on-warning-container">
                        <span>Waktu: Semua Tahun</span>
                        <button type="button" wire:click="removeFilter('tahun')" aria-label="Hapus filter waktu" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-warning hover:text-md-on-warning cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($bulanFilter !== '')
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <span>Bulan: {{ \Carbon\Carbon::create(2026, (int) $bulanFilter, 1)->translatedFormat('F') }}</span>
                        <button type="button" wire:click="removeFilter('bulan')" aria-label="Hapus filter bulan" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-primary hover:text-md-on-primary cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($unitFilter !== '')
                    @php $uName = collect($unitOptions)->firstWhere('id', (string) $unitFilter)['nama'] ?? 'Unit Terpilih'; @endphp
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <span class="truncate max-w-[200px]">Unit: {{ $uName }}</span>
                        <button type="button" wire:click="removeFilter('unit')" aria-label="Hapus filter unit" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-primary hover:text-md-on-primary cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($sumberDanaFilter !== '')
                    @php $sdName = $sumberDanaList->firstWhere('id', (int) $sumberDanaFilter)?->nama ?? 'Sumber Dana'; @endphp
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <span>Sumber: {{ $sdName }}</span>
                        <button type="button" wire:click="removeFilter('sumber_dana')" aria-label="Hapus filter sumber dana" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-primary hover:text-md-on-primary cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($statusFilter !== '')
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <span>Status: {{ $this->statusFilterLabel }}</span>
                        <button type="button" wire:click="removeFilter('status')" aria-label="Hapus filter status" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-primary hover:text-md-on-primary cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($search !== '')
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-primary-container px-2.5 py-1 text-xs font-semibold text-md-on-primary-container">
                        <span>Cari: "{{ $search }}"</span>
                        <button type="button" wire:click="removeFilter('search')" aria-label="Hapus filter pencarian" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-primary hover:text-md-on-primary cursor-pointer font-bold">&times;</button>
                    </span>
                @endif

                @if ($sortBy !== 'nominal_desc')
                    <span class="inline-flex items-center gap-1 rounded-lg bg-md-surface-container px-2.5 py-1 text-xs font-semibold text-md-on-surface">
                        <span>Urut: {{ $this->sortLabel }}</span>
                        <button type="button" wire:click="removeFilter('sort')" aria-label="Hapus filter urutan" class="hallmark-control ml-0.5 inline-flex min-h-[24px] min-w-[24px] items-center justify-center rounded-sm hover:bg-md-surface-container-highest cursor-pointer font-bold">&times;</button>
                    </span>
                @endif
            </div>
        @endif
    </section>

    {{-- 5. Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div
            wire:loading.block
            wire:target="setTab,search,tahunFilter,bulanFilter,unitFilter,sumberDanaFilter,statusFilter,sortBy,removeFilter,resetFilters,openUserDetail"
            role="status"
            class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant"
        >
            Memperbarui data rekap laporan...
        </div>

        {{-- TAB 1: REKAPITULASI PER ORANG --}}
        @if ($activeTab === 'rekap')
            @if ($rekapPerUser->isEmpty())
                <div class="px-6 py-14 text-center">
                    <div class="max-w-sm mx-auto space-y-3">
                        <div>
                            <h3 class="text-sm font-semibold text-md-on-surface">Tidak Ada Data Laporan</h3>
                            <p class="text-xs text-md-on-surface-variant mt-1">
                                Belum ada dokumen Laporan (UMP) pada tahun anggaran atau filter yang dipilih.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="hallmark-control inline-flex min-h-[44px] items-center justify-center rounded-lg border border-md-outline px-4 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low cursor-pointer"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-md-outline-variant">
                        <thead class="bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 text-center w-12">#</th>
                                <th scope="col" class="py-3 px-3">Pengguna / Pelaksana</th>
                                <th scope="col" class="py-3 px-3">Unit / Divisi</th>
                                <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Frekuensi Laporan</th>
                                <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">Total Penggunaan (Rp)</th>
                                <th scope="col" class="py-3 pl-4 pr-3 w-44">Kontribusi</th>
                                <th scope="col" class="py-3 px-3">Pos Anggaran</th>
                                <th scope="col" class="py-3 pl-3 pr-5 text-right w-32">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-md-outline-variant/65 font-medium text-md-on-surface">
                            @foreach ($rekapPerUser as $index => $row)
                            <tr class="hover:bg-md-surface-container-low/55 transition-colors">
                                {{-- Ranking --}}
                                <td class="py-3.5 pl-5 pr-3 text-center font-mono font-bold text-md-on-surface-variant tabular-nums">
                                    @if ($index === 0 && $row['total_penggunaan'] > 0)
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-md-warning-container text-xs font-bold text-md-on-warning-container" title="Peringkat #1 Penggunaan">
                                            1
                                        </span>
                                    @elseif ($index === 1 && $row['total_penggunaan'] > 0)
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-md-primary-container text-xs font-bold text-md-on-primary-container" title="Peringkat #2 Penggunaan">
                                            2
                                        </span>
                                    @elseif ($index === 2 && $row['total_penggunaan'] > 0)
                                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-md-surface-container text-xs font-bold text-md-on-surface" title="Peringkat #3 Penggunaan">
                                            3
                                        </span>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </td>

                                {{-- Pengguna --}}
                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-xl bg-md-primary text-md-on-primary flex items-center justify-center font-bold text-xs shrink-0">
                                            {{ $row['initials'] }}
                                        </div>
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                wire:click="openUserDetail({{ $row['user_id'] }})"
                                                class="hallmark-control font-semibold text-md-on-surface hover:text-md-primary-hover hover:underline underline-offset-4 text-xs text-left truncate block transition-colors cursor-pointer"
                                            >
                                                {{ $row['name'] }}
                                            </button>
                                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                <span class="text-[11px] text-md-on-surface-variant truncate">{{ $row['jabatan'] }}</span>
                                                <span class="inline-flex items-center rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[10px] font-medium text-md-on-surface-variant">
                                                    {{ $row['leveling_nama'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Unit / Divisi --}}
                                <td class="py-3.5 px-3 text-md-on-surface-variant text-xs">
                                    {{ $row['unit'] }}
                                </td>

                                {{-- Frekuensi Laporan & Peran --}}
                                <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-lg bg-md-primary-container px-2.5 py-1 font-mono text-xs font-semibold text-md-on-primary-container tabular-nums">
                                        {{ $row['laporan_count'] }}x Laporan
                                    </span>
                                    <div class="text-[11px] text-md-on-surface-variant mt-1">
                                        {{ $row['peran_ringkas'] }} &bull; {{ $row['item_count'] }} baris
                                    </div>
                                </td>

                                {{-- Total Penggunaan --}}
                                <td class="py-3.5 pl-3 pr-6 text-right font-mono font-bold text-md-on-surface tabular-nums text-sm whitespace-nowrap">
                                    Rp {{ number_format($row['total_penggunaan'], 0, ',', '.') }}
                                </td>

                                {{-- Kontribusi --}}
                                <td class="py-3.5 pl-4 pr-3">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-md-on-surface-variant font-medium">
                                            <span>Porsi Penggunaan</span>
                                            <span class="font-mono font-semibold text-md-on-surface tabular-nums">{{ $row['persentase'] }}%</span>
                                        </div>
                                        <div class="w-full bg-md-surface-container rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-md-primary h-1.5 rounded-full" style="width: {{ min(100, $row['persentase']) }}%"></div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Pos Anggaran Digunakan --}}
                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-flex items-center rounded-sm bg-md-surface-container px-2 py-0.5 text-[11px] font-semibold text-md-primary">
                                            {{ count($row['pos_anggaran']) }} Pos
                                        </span>
                                        @foreach ($row['pos_anggaran']->take(2) as $pos)
                                            <span class="inline-flex items-center rounded-sm border border-md-outline-variant bg-md-surface-container-low px-1.5 py-0.5 font-mono text-[10px] text-md-on-surface-variant" title="{{ $pos->nama }}">
                                                {{ $pos->kode }}
                                            </span>
                                        @endforeach
                                        @if (count($row['pos_anggaran']) > 2)
                                            <span class="text-[11px] text-md-on-surface-variant">+{{ count($row['pos_anggaran']) - 2 }} lainnya</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Action Button --}}
                                <td class="py-3.5 pl-3 pr-5 text-right">
                                    <button
                                        type="button"
                                        wire:click="openUserDetail({{ $row['user_id'] }})"
                                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest px-3 text-xs font-semibold text-md-primary hover:bg-md-primary-container/50 transition-colors cursor-pointer whitespace-nowrap"
                                    >
                                        <span>Rincian</span>
                                        <svg aria-hidden="true" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        {{-- TAB 2: SEMUA DOKUMEN LAPORAN BESERTA PENGGUNA TERLIBAT --}}
        @else
            @if ($allUmps->isEmpty())
                <div class="px-6 py-12 text-center text-xs text-md-on-surface-variant">
                    Tidak ada dokumen Laporan pada filter yang dipilih.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-md-outline-variant">
                        <thead class="bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3 whitespace-nowrap">No. PPD &amp; Tanggal</th>
                                <th scope="col" class="py-3 px-3">Kegiatan / Tujuan</th>
                                <th scope="col" class="py-3 px-3">Pengguna Terlibat (PJ &amp; Penerima)</th>
                                <th scope="col" class="py-3 px-3">Unit / Pos Anggaran</th>
                                <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">Penggunaan (Rp)</th>
                                <th scope="col" class="py-3 pl-4 pr-3 whitespace-nowrap">Status</th>
                                <th scope="col" class="py-3 pl-3 pr-5 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-md-outline-variant/65 font-medium text-md-on-surface">
                            @foreach ($allUmps as $ump)
                            @php
                                $badge = \App\Services\RekapLaporanPerOrang::statusBadge($ump);
                                $statusTone = match (true) {
                                    $ump->status === 'selesai' => ['dot' => 'bg-md-tertiary', 'text' => 'text-md-tertiary'],
                                    $ump->status === 'dibatalkan' => ['dot' => 'bg-md-error', 'text' => 'text-md-error'],
                                    $ump->status === 'perlu_perbaikan' || ($ump->status === 'ttd_manager_keuangan' && $ump->verifikasi_keuangan_at === null) => ['dot' => 'bg-md-warning', 'text' => 'text-md-on-warning-container'],
                                    in_array($ump->status, ['ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan'], true) => ['dot' => 'bg-md-primary', 'text' => 'text-md-primary'],
                                    default => ['dot' => 'bg-md-outline', 'text' => 'text-md-on-surface-variant'],
                                };
                                $participants = $umpParticipants[$ump->id] ?? [];
                                $docPenggunaan = $ump->items->isNotEmpty() ? (int) $ump->items->sum('jumlah') : (int) $ump->total_penggunaan;
                            @endphp
                            <tr class="hover:bg-md-surface-container-low/55 transition-colors align-top">
                                <td class="py-3.5 pl-5 pr-3 whitespace-nowrap">
                                    <div class="font-mono font-bold text-md-primary">{{ $ump->pencairan?->no_ppd ?? '-' }}</div>
                                    <div class="font-mono text-[11px] text-md-on-surface-variant tabular-nums mt-0.5">
                                        {{ $ump->tgl_terima ? $ump->tgl_terima->format('d/m/Y') : ($ump->created_at?->format('d/m/Y') ?? '-') }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="font-semibold text-md-on-surface">{{ $ump->tujuan ?: ($ump->pencairan?->permohonan?->nama_kegiatan ?? '-') }}</div>
                                    <div class="font-mono text-[11px] text-md-on-surface-variant">{{ $ump->pencairan?->permohonan?->no_pengajuan ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-3">
                                    <ul class="divide-y divide-md-outline-variant/50">
                                        @foreach ($participants as $part)
                                            <li class="flex items-center justify-between gap-2 py-1 first:pt-0 last:pb-0 text-[11px]">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="rounded-sm px-1.5 py-0.5 text-[10px] font-semibold shrink-0 {{ $part['is_pj'] ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-tertiary-container text-md-on-tertiary-container' }}">
                                                        {{ $part['peran'] }}
                                                    </span>
                                                    <span class="font-medium text-md-on-surface truncate">{{ $part['name'] }}</span>
                                                </div>
                                                <span class="font-mono font-semibold text-md-on-surface tabular-nums shrink-0">
                                                    Rp {{ number_format($part['nominal_penggunaan'], 0, ',', '.') }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="text-md-on-surface-variant">{{ $ump->pencairan?->permohonan?->unit?->nama_lengkap ?? '-' }}</div>
                                    @if ($ump->pencairan?->permohonan?->kodeAnggaran)
                                        <div class="font-mono text-[11px] font-bold text-md-primary mt-0.5">
                                            {{ $ump->pencairan->permohonan->kodeAnggaran->kode }} &bull; {{ $ump->pencairan->permohonan->kodeAnggaran->nama }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                                    <div class="font-mono font-bold text-md-on-surface tabular-nums">
                                        Rp {{ number_format($docPenggunaan, 0, ',', '.') }}
                                    </div>
                                    <div class="font-mono text-[11px] text-md-on-surface-variant tabular-nums">
                                        dr Rp {{ number_format($ump->jumlah_total, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="py-3.5 pl-4 pr-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $statusTone['text'] }}">
                                        <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full {{ $statusTone['dot'] }}"></span>
                                        <span>{{ $badge['label'] }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('ump.detail', $ump->id) }}"
                                        wire:navigate
                                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[36px] items-center gap-1 rounded-lg border border-md-outline-variant px-3 text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors"
                                    >
                                        <span>Buka</span>
                                        <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-on-surface-variant shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>

    {{-- 6. MODAL RINCIAN LAPORAN PER ORANG --}}
    @if ($selectedUserSummary)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-md-scrim flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-ump-user-title"
        >
            <div
                @click.outside="$wire.closeUserDetail()"
                class="bg-md-surface-container-lowest rounded-2xl shadow-lg max-w-4xl w-full p-5 sm:p-6 space-y-5 border border-md-outline-variant"
            >
                {{-- Modal Header --}}
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-md-outline-variant">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="h-11 w-11 rounded-xl bg-md-primary text-md-on-primary flex items-center justify-center font-bold text-sm shrink-0">
                            {{ $selectedUserSummary['initials'] }}
                        </div>
                        <div class="min-w-0">
                            <h3 id="modal-ump-user-title" class="text-base font-bold text-md-primary truncate">
                                {{ $selectedUserSummary['name'] }}
                            </h3>
                            <p class="text-xs text-md-on-surface-variant mt-0.5">
                                {{ $selectedUserSummary['jabatan'] }} &bull; <span class="font-semibold text-md-on-surface">{{ $selectedUserSummary['unit'] }}</span>
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="closeUserDetail"
                        aria-label="Tutup rincian"
                        title="Tutup rincian"
                        class="hallmark-control inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl text-md-on-surface-variant hover:bg-md-surface-container hover:text-md-on-surface cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Unified Modal Summary Strip --}}
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl bg-md-surface-container-low px-4 py-3 text-xs">
                    <div>
                        <dt class="font-medium text-md-on-surface-variant">Frekuensi Laporan</dt>
                        <dd class="mt-0.5 font-mono text-base font-bold text-md-primary tabular-nums">
                            {{ $selectedUserSummary['laporan_count'] }} <span class="font-sans text-xs font-medium text-md-on-surface-variant">laporan</span>
                        </dd>
                        <span class="text-[11px] text-md-on-surface-variant">{{ $selectedUserSummary['peran_ringkas'] }}</span>
                    </div>
                    <div>
                        <dt class="font-medium text-md-tertiary">Total Penggunaan Orang Ini</dt>
                        <dd class="mt-0.5 font-mono text-base font-bold text-md-tertiary tabular-nums">
                            Rp {{ number_format($selectedUserSummary['total_penggunaan'], 0, ',', '.') }}
                        </dd>
                        <span class="text-[11px] text-md-on-surface-variant">{{ $selectedUserSummary['item_count'] }} baris pengeluaran</span>
                    </div>
                    <div>
                        <dt class="font-medium text-md-on-surface-variant">Rata-rata per Laporan</dt>
                        <dd class="mt-0.5 font-mono text-base font-bold text-md-on-surface tabular-nums">
                            Rp {{ number_format(round($selectedUserSummary['total_penggunaan'] / max(1, $selectedUserSummary['laporan_count'])), 0, ',', '.') }}
                        </dd>
                        <span class="text-[11px] text-md-on-surface-variant">Porsi {{ $selectedUserSummary['persentase'] }}% dari total</span>
                    </div>
                </dl>

                {{-- Pos Anggaran Digunakan --}}
                @if ($selectedUserSummary['pos_anggaran']->isNotEmpty())
                    <div class="space-y-1.5">
                        <span class="text-xs font-semibold text-md-on-surface block">Pos / Mata Anggaran yang Digunakan:</span>
                        <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto p-2 bg-md-surface-container-low/60 rounded-xl border border-md-outline-variant/70">
                            @foreach ($selectedUserSummary['pos_anggaran'] as $pos)
                                <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface">
                                    <span class="font-mono font-bold text-md-primary">{{ $pos->kode }}</span>
                                    <span class="text-md-on-surface-variant truncate max-w-[220px]">{{ $pos->nama }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Riwayat Tabel Laporan --}}
                <div class="space-y-2">
                    <span class="text-xs font-semibold text-md-on-surface block">Riwayat Keterlibatan pada Dokumen Laporan:</span>
                    <div class="max-h-64 overflow-y-auto border border-md-outline-variant rounded-xl">
                        <table class="w-full text-left text-xs divide-y divide-md-outline-variant">
                            <thead class="bg-md-surface-container-low text-xs font-medium text-md-on-surface-variant sticky top-0">
                                <tr>
                                    <th scope="col" class="py-2.5 px-3 whitespace-nowrap">No. PPD &amp; Tanggal</th>
                                    <th scope="col" class="py-2.5 px-3">Kegiatan &amp; Pengguna Lain</th>
                                    <th scope="col" class="py-2.5 px-3 whitespace-nowrap">Peran</th>
                                    <th scope="col" class="py-2.5 pl-3 pr-6 text-right whitespace-nowrap">Penggunaan Orang Ini</th>
                                    <th scope="col" class="py-2.5 pl-4 pr-3 whitespace-nowrap">Status</th>
                                    <th scope="col" class="py-2.5 px-3 text-right whitespace-nowrap">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-md-outline-variant/65 font-medium text-md-on-surface">
                                @foreach ($selectedUserSummary['laporan_items'] as $entry)
                                    @php
                                        $entryUmp = $entry['ump'];
                                        $entryBadge = \App\Services\RekapLaporanPerOrang::statusBadge($entryUmp);
                                        $entryTone = match (true) {
                                            $entryUmp->status === 'selesai' => ['dot' => 'bg-md-tertiary', 'text' => 'text-md-tertiary'],
                                            $entryUmp->status === 'dibatalkan' => ['dot' => 'bg-md-error', 'text' => 'text-md-error'],
                                            $entryUmp->status === 'perlu_perbaikan' || ($entryUmp->status === 'ttd_manager_keuangan' && $entryUmp->verifikasi_keuangan_at === null) => ['dot' => 'bg-md-warning', 'text' => 'text-md-on-warning-container'],
                                            in_array($entryUmp->status, ['ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan'], true) => ['dot' => 'bg-md-primary', 'text' => 'text-md-primary'],
                                            default => ['dot' => 'bg-md-outline', 'text' => 'text-md-on-surface-variant'],
                                        };
                                    @endphp
                                    <tr class="hover:bg-md-surface-container-low/55 align-top">
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="font-mono font-bold text-md-primary">{{ $entryUmp->pencairan?->no_ppd ?? '-' }}</div>
                                            <div class="font-mono text-[10px] text-md-on-surface-variant tabular-nums">
                                                {{ $entryUmp->tgl_terima ? $entryUmp->tgl_terima->format('d/m/Y') : '-' }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-semibold text-md-on-surface">{{ $entryUmp->tujuan ?: ($entryUmp->pencairan?->permohonan?->nama_kegiatan ?? '-') }}</div>
                                            <div class="font-mono text-[10px] text-md-on-surface-variant">{{ $entryUmp->pencairan?->permohonan?->no_pengajuan }}</div>
                                            @if (! empty($entry['peserta_lain']))
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @foreach ($entry['peserta_lain'] as $other)
                                                        <span class="inline-flex items-center rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[10px] text-md-on-surface-variant">
                                                            {{ $other['name'] }} ({{ $other['peran'] }})
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-sm px-2 py-0.5 text-[11px] font-semibold {{ $entry['is_pj'] ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-tertiary-container text-md-on-tertiary-container' }}">
                                                {{ $entry['peran'] }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 pl-3 pr-6 text-right whitespace-nowrap">
                                            <div class="font-mono font-bold text-md-on-surface tabular-nums">
                                                Rp {{ number_format($entry['nominal_penggunaan'], 0, ',', '.') }}
                                            </div>
                                            <div class="font-mono text-[10px] text-md-on-surface-variant tabular-nums">
                                                {{ $entry['item_count'] }} baris &bull; dr total Rp {{ number_format($entry['total_penggunaan_laporan'], 0, ',', '.') }}
                                            </div>
                                        </td>
                                        <td class="py-2.5 pl-4 pr-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $entryTone['text'] }}">
                                                <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full {{ $entryTone['dot'] }}"></span>
                                                <span>{{ $entryBadge['label'] }}</span>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <a
                                                href="{{ route('ump.detail', $entryUmp->id) }}"
                                                wire:navigate
                                                class="hallmark-control inline-flex min-h-[36px] items-center rounded-lg border border-md-outline-variant px-2.5 text-xs font-semibold text-md-primary hover:bg-md-primary-container/50 transition-colors"
                                            >
                                                Buka
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-end pt-3 border-t border-md-outline-variant">
                    <button
                        type="button"
                        wire:click="closeUserDetail"
                        class="hallmark-control min-h-[44px] px-5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold cursor-pointer transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
