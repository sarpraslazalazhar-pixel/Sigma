<div class="space-y-5">
    {{-- 1. Editorial Workbench Header + Inline Financial Ledger Readout --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Monitoring Anggaran &amp; Rekap Laporan
            </h1>
            <p class="text-xs sm:text-sm text-md-on-surface-variant mt-1">
                Pusat unduh laporan resmi Excel dan pemantauan penyerapan anggaran institusi
            </p>
        </div>

        <dl class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs shrink-0">
            <div class="flex items-baseline gap-2">
                <dt class="text-md-on-surface-variant">Plafon RAB</dt>
                <dd class="font-mono font-bold text-md-primary tabular-nums">
                    @if ($unitId)
                        -
                    @else
                        Rp {{ number_format($totalBudget, 0, ',', '.') }}
                    @endif
                </dd>
            </div>
            <span aria-hidden="true" class="hidden sm:inline-block h-3.5 w-px bg-md-outline-variant"></span>
            <div class="flex items-baseline gap-2">
                <dt class="text-md-on-surface-variant">Dana Terikat</dt>
                <dd class="font-mono font-bold text-md-on-warning-container tabular-nums">
                    Rp {{ number_format($totalTerikat, 0, ',', '.') }}
                </dd>
            </div>
            <span aria-hidden="true" class="hidden sm:inline-block h-3.5 w-px bg-md-outline-variant"></span>
            <div class="flex items-baseline gap-2">
                <dt class="text-md-on-surface-variant">Realisasi</dt>
                <dd class="font-mono font-bold text-md-tertiary tabular-nums">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </dd>
            </div>
            @if (! $unitId)
                <span aria-hidden="true" class="hidden sm:inline-block h-3.5 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-2">
                    <dt class="text-md-on-surface-variant">Sisa Tersedia</dt>
                    <dd class="font-mono font-bold text-md-on-surface tabular-nums">
                        Rp {{ number_format($totalSisa, 0, ',', '.') }}
                    </dd>
                </div>
            @endif
        </dl>
    </header>

    {{-- 2. Unified Export Actions Rail (hairline divided, zero icon-box clutter) --}}
    <section
        aria-label="Pusat unduh laporan Excel"
        class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-outline-variant grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-px"
    >
        <div class="bg-md-surface-container-lowest p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-md-primary">Rekap Anggaran (RAB)</h2>
                <p class="text-xs text-md-on-surface-variant mt-1 leading-relaxed">
                    Hierarki pos, plafon, keterikatan, realisasi, dan serapan.
                </p>
            </div>
            <button
                type="button"
                wire:click="exportRekapAnggaran"
                wire:loading.attr="disabled"
                class="hallmark-control inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Rekap Anggaran (.xlsx)</span>
            </button>
        </div>

        <div class="bg-md-surface-container-lowest p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-md-primary">Rekap Permohonan Dana</h2>
                <p class="text-xs text-md-on-surface-variant mt-1 leading-relaxed">
                    Daftar pengajuan, nominal, status persetujuan, dan approver.
                </p>
            </div>
            <button
                type="button"
                wire:click="exportRekapPermohonan"
                wire:loading.attr="disabled"
                class="hallmark-control inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Rekap Permohonan (.xlsx)</span>
            </button>
        </div>

        <div class="bg-md-surface-container-lowest p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-md-primary">Rekap PPD &amp; Laporan</h2>
                <p class="text-xs text-md-on-surface-variant mt-1 leading-relaxed">
                    Pencairan kas, laporan penggunaan dana, saldo, dan tenggat.
                </p>
            </div>
            <button
                type="button"
                wire:click="exportRekapPpdUmp"
                wire:loading.attr="disabled"
                class="hallmark-control inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Rekap PPD &amp; Laporan (.xlsx)</span>
            </button>
        </div>

        <div class="bg-md-surface-container-lowest p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-md-primary">Realisasi Bulanan Matrix</h2>
                <p class="text-xs text-md-on-surface-variant mt-1 leading-relaxed">
                    Matriks Jan-Des dengan breakdown per Sumber Dana &amp; Asnaf.
                </p>
            </div>
            <button
                type="button"
                wire:click="exportRekapRealisasi"
                wire:loading.attr="disabled"
                class="hallmark-control inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full bg-md-primary px-4 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors cursor-pointer"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Realisasi Bulanan (.xlsx)</span>
            </button>
        </div>
    </section>

    {{-- 3. Unified Filter Toolbar (far-left Semua status rail + Tahun, Unit, Search) --}}
    <section aria-label="Filter data anggaran" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
                <label for="monitoring-ta" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Tahun Anggaran
                </label>
                <select
                    id="monitoring-ta"
                    wire:model.live="tahunAnggaranId"
                    class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest px-3 py-2 text-xs text-md-on-surface cursor-pointer"
                >
                    @foreach ($daftarTahun as $ta)
                        <option value="{{ $ta->id }}">TA {{ $ta->tahun }} ({{ ucfirst($ta->status) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Unit / Divisi</label>
                <x-searchable-select
                    wire:model.live="unitId"
                    :options="$daftarUnit"
                    placeholder="Semua Unit & Divisi"
                    null-label="Semua Unit & Divisi"
                    search-placeholder="Cari unit atau divisi..."
                />
            </div>

            <div>
                <label for="monitoring-search" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Cari Pos Anggaran
                </label>
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-md-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        id="monitoring-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Kode atau nama pos..."
                        class="hallmark-field w-full min-h-[44px] rounded-xl bg-md-surface-container-lowest pl-9 pr-3 py-2 text-xs text-md-on-surface"
                    />
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container p-1" role="tablist" aria-label="Filter status pos anggaran">
                <button
                    type="button"
                    wire:click="$set('statusFilter', '')"
                    role="tab"
                    aria-selected="{{ $statusFilter === '' ? 'true' : 'false' }}"
                    class="hallmark-control inline-flex min-h-[44px] lg:min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $statusFilter === '' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                >
                    Semua Status
                </button>
                @foreach ([
                    'Aman' => ['label' => 'Aman', 'dot' => 'bg-md-tertiary'],
                    'Limit' => ['label' => 'Limit (>=80%)', 'dot' => 'bg-md-warning'],
                    'Over Budget' => ['label' => 'Over Budget (>100%)', 'dot' => 'bg-md-error'],
                    'Tanpa Budget' => ['label' => 'Tanpa Budget', 'dot' => 'bg-md-outline'],
                ] as $stKey => $stMeta)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $stKey }}')"
                        role="tab"
                        aria-selected="{{ $statusFilter === $stKey ? 'true' : 'false' }}"
                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[36px] items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $statusFilter === $stKey ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $stMeta['dot'] }}"></span>
                        <span>{{ $stMeta['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Monitoring Ledger Surface --}}
    <section class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div class="flex items-center justify-between gap-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/60 px-5 py-3.5">
            <h2 class="text-sm font-semibold text-md-primary">
                Pratinjau Data Anggaran
            </h2>
            <span class="text-xs font-medium text-md-on-surface-variant tabular-nums">
                Total Pos: {{ $monitoringRows->count() }}
            </span>
        </div>

        <div
            wire:loading.block
            wire:target="tahunAnggaranId,unitId,statusFilter,search"
            role="status"
            class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant"
        >
            Memperbarui pratinjau data anggaran...
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-md-on-surface divide-y divide-md-outline-variant">
                <thead class="bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 whitespace-nowrap">Kode</th>
                        <th scope="col" class="py-3 px-3">Pos Anggaran</th>
                        <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Plafon RAB</th>
                        <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Dana Terikat</th>
                        <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Realisasi</th>
                        <th scope="col" class="py-3 px-3 text-right whitespace-nowrap">Sisa Tersedia</th>
                        <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">Pemakaian</th>
                        <th scope="col" class="py-3 pl-4 pr-5 whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/65 bg-md-surface-container-lowest">
                    @forelse ($monitoringRows as $row)
                        @php
                            $depth = $row['depth'] ?? 1;
                            $indentPx = ($depth - 1) * 16;
                        @endphp
                        <tr class="hover:bg-md-surface-container-low/55 transition-colors {{ $depth === 1 ? 'font-semibold bg-md-surface-container-low/40' : '' }}">
                            <td class="py-2.5 pl-5 pr-3 font-mono text-md-primary whitespace-nowrap">
                                {{ $row['kode'] }}
                            </td>
                            <td class="py-2.5 px-3 text-md-on-surface">
                                <div style="padding-left: {{ $indentPx }}px">
                                    {{ $row['nama'] }}
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums whitespace-nowrap">
                                @if ($unitId)
                                    <span class="text-md-on-surface-variant">-</span>
                                @else
                                    Rp {{ number_format($row['effective_budget'], 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums whitespace-nowrap text-md-on-warning-container">
                                Rp {{ number_format($row['dana_terikat'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums whitespace-nowrap text-md-tertiary">
                                Rp {{ number_format($row['realisasi'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono tabular-nums whitespace-nowrap font-semibold text-md-on-surface">
                                @if ($unitId)
                                    <span class="text-md-on-surface-variant">-</span>
                                @else
                                    Rp {{ number_format($row['sisa_tersedia'], 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="py-2.5 pl-3 pr-6 text-right font-mono tabular-nums whitespace-nowrap">
                                {{ $row['pemakaian_persen'] }}%
                            </td>
                            <td class="py-2.5 pl-4 pr-5 whitespace-nowrap">
                                @if ($row['status'] === 'Aman')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                        <span>Aman</span>
                                    </span>
                                @elseif ($row['status'] === 'Limit')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                        <span>Limit</span>
                                    </span>
                                @elseif ($row['status'] === 'Over Budget')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-error">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-error"></span>
                                        <span>Over Budget</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-surface-variant">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-outline"></span>
                                        <span>Tanpa Budget</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-md-on-surface-variant">
                                Tidak ada data pos anggaran yang memenuhi kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
