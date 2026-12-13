<div class="space-y-6">
    {{-- 1. Executive Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <p class="text-xs text-md-on-surface-variant">
                Assalamu'alaikum, <span class="font-semibold text-md-on-surface">{{ auth()->user()?->name }}</span>
                <span class="mx-1.5 text-md-outline-variant">/</span>
                <span>Kondisi Anggaran Tahun {{ $daftarTahun->firstWhere('id', $tahunAnggaranId)?->tahun ?? date('Y') }}</span>
            </p>
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Dashboard Monitoring Anggaran
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <span class="inline-flex min-h-[40px] items-center gap-2 rounded-lg bg-md-surface-container-low px-3 text-xs text-md-on-surface-variant tabular-nums">
                <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                <span>Data per <strong class="font-semibold text-md-on-surface">{{ $timestamp }}</strong></span>
            </span>
            @can('create-permohonan')
                <a
                    href="{{ route('permohonan.create') }}"
                    wire:navigate
                    class="hallmark-control inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-full bg-md-primary px-5 text-xs font-semibold text-md-on-primary hover:bg-md-primary-hover transition-colors whitespace-nowrap"
                >
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Ajukan Permohonan</span>
                </a>
            @endcan
        </div>
    </header>

    {{-- 2. Unified Action-First Task Strip (hairline divided, zero icon-box clutter) --}}
    <nav aria-label="Ringkasan tugas cepat" class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant">
        <a
            href="{{ route('permohonan.index') }}"
            wire:navigate
            class="hallmark-control flex flex-col justify-between p-4 transition-colors hover:bg-md-surface-container-low/70 {{ ($quickTasks['permohonan'] ?? 0) > 0 ? 'bg-md-primary-container/25' : '' }}"
        >
            <span class="text-xs font-medium text-md-on-surface-variant">Antrean Permohonan</span>
            <span class="mt-1 text-lg font-bold text-md-primary tabular-nums">{{ $quickTasks['permohonan'] ?? 0 }} <span class="text-xs font-medium text-md-on-surface-variant">dokumen</span></span>
        </a>

        @can('verifikasi-keuangan')
            <a
                href="{{ route('keuangan.verifikasi') }}"
                wire:navigate
                class="hallmark-control flex flex-col justify-between p-4 transition-colors hover:bg-md-surface-container-low/70 {{ ($quickTasks['verifikasi_keuangan'] ?? 0) > 0 ? 'bg-md-warning-container/40' : '' }}"
            >
                <span class="text-xs font-medium text-md-on-surface-variant">Antrean Keuangan</span>
                <span class="mt-1 text-lg font-bold {{ ($quickTasks['verifikasi_keuangan'] ?? 0) > 0 ? 'text-md-on-warning-container' : 'text-md-primary' }} tabular-nums">{{ $quickTasks['verifikasi_keuangan'] ?? 0 }} <span class="text-xs font-medium text-md-on-surface-variant">antrean</span></span>
            </a>
        @else
            <a
                href="{{ route('pencairan.index') }}"
                wire:navigate
                class="hallmark-control flex flex-col justify-between p-4 transition-colors hover:bg-md-surface-container-low/70"
            >
                <span class="text-xs font-medium text-md-on-surface-variant">Pencairan PPD</span>
                <span class="mt-1.5 text-xs font-semibold text-md-primary">Lihat Daftar PPD</span>
            </a>
        @endcan

        <a
            href="{{ route('ump.index') }}"
            wire:navigate
            class="hallmark-control flex flex-col justify-between p-4 transition-colors hover:bg-md-surface-container-low/70 {{ ($quickTasks['ump'] ?? 0) > 0 ? 'bg-md-secondary-container/50' : '' }}"
        >
            <span class="text-xs font-medium text-md-on-surface-variant">Laporan (UMP)</span>
            <span class="mt-1 text-lg font-bold text-md-primary tabular-nums">{{ $quickTasks['ump'] ?? 0 }} <span class="text-xs font-medium text-md-on-surface-variant">tugas</span></span>
        </a>

        <a
            href="{{ route('profile') }}"
            wire:navigate
            class="hallmark-control flex flex-col justify-between p-4 transition-colors hover:bg-md-surface-container-low/70 {{ ($quickTasks['pending_signatures'] ?? 0) > 0 ? 'bg-md-warning-container/40' : '' }}"
        >
            <span class="text-xs font-medium text-md-on-surface-variant">Konfirmasi TTD</span>
            <span class="mt-1 text-lg font-bold {{ ($quickTasks['pending_signatures'] ?? 0) > 0 ? 'text-md-on-warning-container' : 'text-md-primary' }} tabular-nums">{{ $quickTasks['pending_signatures'] ?? 0 }} <span class="text-xs font-medium text-md-on-surface-variant">dokumen</span></span>
        </a>
    </nav>

    {{-- 3. Pengingat Tanda Tangan Digital Tertunda --}}
    @if ($pendingSignatureReminders->isNotEmpty())
        <section aria-label="Pengingat Tanda Tangan Digital" class="rounded-2xl border border-md-warning-outline bg-md-warning-container/60 p-4 sm:p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-md-on-warning-container">
                        Pengingat: {{ $pendingSignatureReminders->count() }} Dokumen Menunggu Tanda Tangan Digital Anda
                    </h2>
                    <p class="text-xs text-md-on-warning-container mt-0.5">
                        Dokumen berikut diajukan atau disetujui sementara melalui perwakilan (TU, Admin, atau Keuangan) atas nama Anda. Buka dokumen untuk menyetujui dan membubuhkan tanda tangan digital Anda untuk cetak PDF.
                    </p>
                </div>
                @if (! auth()->user()?->hasDigitalSignature())
                    <a
                        href="{{ route('profile') }}"
                        wire:navigate
                        class="hallmark-control inline-flex min-h-[44px] items-center rounded-full bg-md-warning px-4 text-xs font-semibold text-md-on-warning hover:bg-md-warning-hover transition-colors shrink-0 self-start sm:self-auto whitespace-nowrap"
                    >
                        Unggah TTD (354&times;236 px) di Profil
                    </a>
                @endif
            </div>

            <div class="divide-y divide-md-outline-variant/70 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-lowest">
                @foreach ($pendingSignatureReminders as $remApproval)
                    @php
                        $remDoc = $remApproval->approvable;
                        $remIsUmp = $remDoc instanceof \App\Models\Ump;
                        $remNo = $remIsUmp ? ($remDoc->pencairan?->no_ppd ?? 'Laporan') : ($remDoc?->no_pengajuan ?? 'Permohonan');
                        $remTitle = $remIsUmp ? ($remDoc->tujuan ?? '-') : ($remDoc?->nama_kegiatan ?? '-');
                        $remUrl = $remIsUmp ? route('ump.detail', $remDoc->id) : route('permohonan.detail', $remDoc->id);
                        $remStage = (new \App\Services\DigitalSignatureService)->labelTahap($remApproval);
                    @endphp
                    <a
                        href="{{ $remUrl }}"
                        wire:navigate
                        class="hallmark-control flex items-center justify-between gap-3 px-4 py-3 hover:bg-md-surface-container-low transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-md-primary">{{ $remNo }}</span>
                                <span class="rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-warning-container">{{ $remStage }}</span>
                            </div>
                            <p class="text-xs text-md-on-surface-variant truncate mt-0.5">{{ $remTitle }}</p>
                        </div>
                        <span class="text-xs font-semibold text-md-primary shrink-0">Buka TTD</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. Two-Column Action Queues: Antrean Persetujuan Saya & Pos Kritis --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Panel Kiri: Antrean Persetujuan Saya --}}
        <section class="rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest flex flex-col justify-between overflow-hidden">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/60 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-md-primary">Antrean Persetujuan Saya</h2>
                    <span class="rounded-sm bg-md-primary-container px-2 py-0.5 text-xs font-semibold text-md-on-primary-container tabular-nums">
                        {{ $antreanPersetujuan->count() }} Dokumen
                    </span>
                </div>

                @if ($antreanPersetujuan->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-medium text-md-on-surface">Tidak ada dokumen pending</p>
                        <p class="text-xs text-md-on-surface-variant mt-1">Semua permohonan dana dan laporan untuk Anda telah tuntas diproses.</p>
                    </div>
                @else
                    <div class="divide-y divide-md-outline-variant/65">
                        @foreach ($antreanPersetujuan as $doc)
                            <a
                                href="{{ $doc['url'] }}"
                                wire:navigate
                                class="hallmark-control flex items-start justify-between gap-3 px-5 py-3.5 hover:bg-md-surface-container-low/60 transition-colors"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-sm px-1.5 py-0.5 text-[10px] font-semibold {{ $doc['jenis'] === 'ump' ? 'bg-md-secondary-container text-md-on-secondary-container' : 'bg-md-primary-container text-md-on-primary-container' }}">
                                            {{ $doc['jenis'] === 'ump' ? 'Laporan' : ucfirst($doc['jenis']) }}
                                        </span>
                                        <span class="font-mono text-xs font-bold text-md-primary truncate">{{ $doc['no_dokumen'] }}</span>
                                    </div>
                                    <p class="text-sm font-medium text-md-on-surface truncate mt-0.5">{{ $doc['judul'] }}</p>
                                    <p class="text-xs text-md-on-surface-variant mt-0.5">{{ $doc['pengaju'] }} ({{ $doc['unit'] }})</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="font-mono text-xs font-bold text-md-on-surface tabular-nums">Rp {{ number_format($doc['nominal'], 0, ',', '.') }}</p>
                                    <span class="inline-block mt-1 rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-medium text-md-on-warning-container">
                                        {{ $doc['status_label'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            <p class="border-t border-md-outline-variant/70 px-5 py-2.5 text-[11px] text-md-on-surface-variant">
                Klik baris dokumen untuk memproses persetujuan
            </p>
        </section>

        {{-- Panel Kanan: Perlu Perhatian (Pos Kritis) --}}
        <section class="rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest flex flex-col justify-between overflow-hidden">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/60 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-md-primary">Perlu Perhatian (Pos Kritis)</h2>
                    <span class="rounded-sm px-2 py-0.5 text-xs font-semibold tabular-nums {{ $perluPerhatian->isNotEmpty() ? 'bg-md-error-container text-md-on-error-container' : 'bg-md-tertiary-container text-md-on-tertiary-container' }}">
                        {{ $perluPerhatian->count() }} Pos
                    </span>
                </div>

                @if ($perluPerhatian->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <p class="text-sm font-medium text-md-on-surface">Kondisi Anggaran Prima</p>
                        <p class="text-xs text-md-on-surface-variant mt-1">Tidak ada pos anggaran yang melampaui batas Limit (80%) atau Over Budget (100%).</p>
                    </div>
                @else
                    <div class="divide-y divide-md-outline-variant/65">
                        @foreach ($perluPerhatian as $item)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-md-primary">{{ $item['kode'] }}</span>
                                        <span class="text-xs font-medium text-md-on-surface truncate">{{ $item['nama'] }}</span>
                                    </div>
                                    <p class="text-xs text-md-on-surface-variant mt-0.5 tabular-nums">
                                        Pemakaian: Rp {{ number_format(($item['dana_terikat'] ?? 0) + ($item['realisasi'] ?? 0), 0, ',', '.') }} / Plafon: Rp {{ number_format($item['effective_budget'] ?? 0, 0, ',', '.') }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-sm px-2 py-0.5 text-xs font-semibold tabular-nums {{ $item['status'] === 'Over Budget' ? 'bg-md-error-container text-md-on-error-container' : 'bg-md-warning-container text-md-on-warning-container' }}">
                                    {{ $item['pemakaian_persen'] }}% ({{ $item['status'] }})
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <p class="border-t border-md-outline-variant/70 px-5 py-2.5 text-[11px] text-md-on-surface-variant">
                Ambang batas: Limit &ge; 80%, Over Budget &gt; 100%
            </p>
        </section>
    </div>

    {{-- 5. Filter Monitoring Strip --}}
    <section aria-label="Filter Monitoring" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xs font-semibold text-md-primary">Filter Monitoring</h2>
            <button
                type="button"
                wire:click="resetFilters"
                class="hallmark-control text-xs font-semibold text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4 cursor-pointer"
            >
                Reset Filter
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="dash-ta" class="block text-xs font-medium text-md-on-surface-variant mb-1">Tahun Anggaran</label>
                <select
                    id="dash-ta"
                    wire:model.live="tahunAnggaranId"
                    class="hallmark-field w-full text-xs rounded-xl bg-md-surface-container-lowest min-h-[44px] py-2.5 px-3 text-md-on-surface"
                >
                    @foreach ($daftarTahun as $ta)
                        <option value="{{ $ta->id }}">TA {{ $ta->tahun }} ({{ ucfirst($ta->status) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dash-bulan" class="block text-xs font-medium text-md-on-surface-variant mb-1">Bulan s.d.</label>
                <select
                    id="dash-bulan"
                    wire:model.live="bulanSd"
                    class="hallmark-field w-full text-xs rounded-xl bg-md-surface-container-lowest min-h-[44px] py-2.5 px-3 text-md-on-surface"
                >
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
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Kode Anggaran</label>
                <x-searchable-select
                    wire:model.live="kodeAnggaranId"
                    :options="$daftarKodeAnggaran"
                    placeholder="Semua Pos Anggaran"
                    null-label="Semua Pos Anggaran"
                    search-placeholder="Cari kode atau nama pos…"
                />
            </div>

            <div>
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Sumber Dana</label>
                <x-searchable-select
                    wire:model.live="sumberDanaId"
                    :options="$daftarSumberDana"
                    placeholder="Semua Sumber Dana"
                    null-label="Semua Sumber Dana"
                    search-placeholder="Cari sumber dana…"
                />
            </div>

            <div>
                <label class="block text-xs font-medium text-md-on-surface-variant mb-1">Unit / Divisi</label>
                <x-searchable-select
                    wire:model.live="unitId"
                    :options="$daftarUnit"
                    placeholder="Semua Unit & Divisi"
                    null-label="Semua Unit & Divisi"
                    search-placeholder="Cari unit atau divisi…"
                />
            </div>
        </div>
    </section>

    {{-- 6. Unified Financial Ledger KPI Strip (1 calm 5-column ledger bar, zero icon-coin cards) --}}
    <dl class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant">
        <div class="p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <dt class="text-xs font-medium text-md-on-surface-variant">Plafon RAB</dt>
                @if (is_null($kpiBudget))
                    <dd class="mt-1.5 text-sm font-semibold text-md-on-surface-variant">N/A (filter divisi)</dd>
                @else
                    <dd class="mt-1.5 font-mono text-base font-bold text-md-primary tabular-nums">
                        Rp {{ number_format($kpiBudget, 0, ',', '.') }}
                    </dd>
                @endif
            </div>
            <span class="mt-2 text-[11px] text-md-on-surface-variant">Plafon disahkan tingkat induk</span>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <dt class="text-xs font-medium text-md-on-warning-container">Dana Terikat</dt>
                <dd class="mt-1.5 font-mono text-base font-bold text-md-on-surface tabular-nums">
                    Rp {{ number_format($kpiTerikat, 0, ',', '.') }}
                </dd>
            </div>
            <span class="mt-2 text-[11px] text-md-on-surface-variant">Disetujui keuangan &amp; cair</span>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <dt class="text-xs font-medium text-md-tertiary">Realisasi</dt>
                <dd class="mt-1.5 font-mono text-base font-bold text-md-tertiary tabular-nums">
                    Rp {{ number_format($kpiRealisasi, 0, ',', '.') }}
                </dd>
            </div>
            <span class="mt-2 text-[11px] text-md-on-surface-variant">Berdasarkan Laporan selesai</span>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <dt class="text-xs font-medium text-md-on-surface-variant">Sisa Tersedia</dt>
                @if (is_null($kpiSisa))
                    <dd class="mt-1.5 text-sm font-semibold text-md-on-surface-variant">N/A (filter divisi)</dd>
                @else
                    <dd class="mt-1.5 font-mono text-base font-bold text-md-primary tabular-nums">
                        Rp {{ number_format($kpiSisa, 0, ',', '.') }}
                    </dd>
                @endif
            </div>
            <span class="mt-2 text-[11px] text-md-on-surface-variant">Budget - Terikat - Realisasi</span>
        </div>

        <div class="p-4 sm:p-5 sm:col-span-2 xl:col-span-1 flex flex-col justify-between">
            <div>
                <dt class="text-xs font-medium text-md-on-surface-variant">Serapan Anggaran</dt>
                @if (is_null($kpiSerapan))
                    <dd class="mt-1.5 text-sm font-semibold text-md-on-surface-variant">N/A</dd>
                @else
                    <dd class="mt-1.5 font-mono text-xl font-bold text-md-on-surface tabular-nums">{{ $kpiSerapan }}%</dd>
                @endif
            </div>
            <div class="mt-3 w-full bg-md-surface-container rounded-full h-1.5 overflow-hidden">
                <div class="bg-md-primary h-1.5 rounded-full" style="width: {{ min(100, $kpiSerapan ?? 0) }}%"></div>
            </div>
        </div>
    </dl>

    {{-- 7. Monthly Chart --}}
    <section class="min-w-0 rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest p-5 sm:p-6" aria-labelledby="budget-chart-title">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 id="budget-chart-title" class="text-base font-bold tracking-tight text-md-primary">
                    Dana Terikat dan Realisasi Bulanan
                </h2>
                <p id="budget-chart-period" class="mt-0.5 text-xs text-md-on-surface-variant">
                    {{ count($chartLabels) > 1 ? 'Jan s.d. ' : '' }}{{ end($chartLabels) }}
                    {{ $daftarTahun->firstWhere('id', $tahunAnggaranId)?->tahun }}
                </p>
            </div>
            @if ($kpiBudget !== null)
                <dl class="rounded-xl bg-md-surface-container-low px-3.5 py-2">
                    <dt class="text-xs font-medium text-md-on-surface-variant">Plafon RAB tahunan</dt>
                    <dd class="mt-0.5 font-mono text-sm font-bold text-md-primary tabular-nums">Rp {{ number_format($kpiBudget, 0, ',', '.') }}</dd>
                </dl>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-md-outline-variant/60 pt-4 text-xs font-semibold text-md-on-surface">
            <span class="inline-flex items-center gap-2">
                <span class="size-2.5 rounded-sm bg-md-warning" aria-hidden="true"></span> Dana Terikat
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="size-2.5 rounded-sm bg-md-tertiary" aria-hidden="true"></span> Realisasi
            </span>
        </div>

        <div class="mt-3" wire:ignore>
            <div class="relative h-56 min-w-0 sm:h-72 xl:h-80" hidden>
                <canvas id="budgetChart" role="img" aria-labelledby="budget-chart-title" aria-describedby="budget-chart-period"></canvas>
            </div>
            <p class="rounded-xl bg-md-surface-container-low px-4 py-6 text-center text-sm text-md-on-surface-variant" data-chart-message>
                Grafik tidak tersedia. Buka tabel bulanan untuk melihat nominal.
            </p>
        </div>

        <details class="mt-3 border-t border-md-outline-variant/60">
            <summary class="hallmark-control min-h-[44px] cursor-pointer content-center rounded-md text-xs font-semibold text-md-primary">
                Lihat data bulanan
            </summary>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-md-on-surface">
                    <caption class="sr-only">Nominal dana terikat dan realisasi per bulan</caption>
                    <thead class="bg-md-surface-container-low text-md-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-left font-medium">Bulan</th>
                            <th scope="col" class="px-3 py-2 text-right font-medium">Dana Terikat</th>
                            <th scope="col" class="px-3 py-2 text-right font-medium">Realisasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-md-outline-variant/60">
                        @foreach ($chartLabels as $index => $month)
                            <tr>
                                <th scope="row" class="px-3 py-2 text-left font-medium">{{ $month }}</th>
                                <td class="px-3 py-2 text-right font-mono whitespace-nowrap tabular-nums">Rp {{ number_format($chartTerikat[$index], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-mono whitespace-nowrap tabular-nums">Rp {{ number_format($chartRealisasi[$index], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    {{-- 8. Monitoring Table + Integrated Far-Left 'Semua' Health Filter Rail --}}
    <section aria-label="Tabel Monitoring Hierarki & Pos Anggaran" class="space-y-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container-low p-1" role="tablist" aria-label="Filter kesehatan pos anggaran">
                <button
                    type="button"
                    wire:click="setStatusFilter('')"
                    role="tab"
                    aria-selected="{{ $statusFilter === '' ? 'true' : 'false' }}"
                    class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $statusFilter === '' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                >
                    <span>Semua</span>
                </button>
                @foreach (['Aman' => 'bg-md-tertiary', 'Limit' => 'bg-md-warning', 'Over Budget' => 'bg-md-error', 'Tanpa Budget' => 'bg-md-outline'] as $st => $dotClass)
                    <button
                        type="button"
                        wire:click="setStatusFilter('{{ $st }}')"
                        role="tab"
                        aria-selected="{{ $statusFilter === $st ? 'true' : 'false' }}"
                        class="hallmark-control inline-flex min-h-[44px] lg:min-h-[38px] items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer whitespace-nowrap {{ $statusFilter === $st ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $dotClass }}"></span>
                        <span>{{ $st }}</span>
                        <span class="tabular-nums text-[11px] text-md-on-surface-variant">{{ $healthSummary[$st] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="relative w-full lg:w-72">
                <label for="dash-search" class="sr-only">Cari kode atau nama pos</label>
                <input
                    id="dash-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kode atau nama pos…"
                    class="hallmark-field min-h-[44px] w-full rounded-xl bg-md-surface-container-lowest px-3.5 text-xs text-md-on-surface"
                />
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
            <div class="border-b border-md-outline-variant/80 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-md-primary">Tabel Monitoring Hierarki &amp; Pos Anggaran</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-md-on-surface divide-y divide-md-outline-variant">
                    <thead class="bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                        <tr>
                            <th class="py-3 pl-5 pr-3 cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('kode')">
                                Kode {!! $sortBy === 'kode' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 px-3 cursor-pointer hover:text-md-primary" wire:click="toggleSort('nama')">
                                Pos Anggaran {!! $sortBy === 'nama' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('effective_budget')">
                                Plafon RAB {!! $sortBy === 'effective_budget' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('dana_terikat')">
                                Dana Terikat {!! $sortBy === 'dana_terikat' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('realisasi')">
                                Realisasi {!! $sortBy === 'realisasi' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 pl-3 pr-5 text-right cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('sisa_tersedia')">
                                Sisa Tersedia {!! $sortBy === 'sisa_tersedia' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('pemakaian_persen')">
                                Serapan {!! $sortBy === 'pemakaian_persen' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
                            <th class="py-3 pl-4 pr-5 cursor-pointer hover:text-md-primary whitespace-nowrap" wire:click="toggleSort('status')">
                                Status {!! $sortBy === 'status' ? ($sortDir === 'asc' ? '↑' : '↓') : '' !!}
                            </th>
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
                                    <a
                                        href="{{ route('master.kode-anggaran') }}"
                                        wire:navigate
                                        class="hallmark-control hover:underline underline-offset-4"
                                        title="Buka Master Anggaran"
                                    >
                                        {{ $row['kode'] }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div style="padding-left: {{ $indentPx }}px">
                                        {{ $row['nama'] }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                    @if ($unitId)
                                        <span class="text-md-on-surface-variant">-</span>
                                    @else
                                        Rp {{ number_format($row['effective_budget'], 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap tabular-nums text-md-on-warning-container">
                                    Rp {{ number_format($row['dana_terikat'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap tabular-nums text-md-tertiary">
                                    Rp {{ number_format($row['realisasi'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 pl-3 pr-5 text-right font-mono whitespace-nowrap tabular-nums font-semibold text-md-on-surface">
                                    @if ($unitId)
                                        <span class="text-md-on-surface-variant">-</span>
                                    @else
                                        Rp {{ number_format($row['sisa_tersedia'], 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono tabular-nums">
                                    {{ $row['pemakaian_persen'] }}%
                                </td>
                                <td class="py-2.5 pl-4 pr-5 whitespace-nowrap">
                                    @if ($row['status'] === 'Aman')
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                            Aman
                                        </span>
                                    @elseif ($row['status'] === 'Limit')
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                            Limit
                                        </span>
                                    @elseif ($row['status'] === 'Over Budget')
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-error">
                                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-error"></span>
                                            Over Budget
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-surface-variant">
                                            <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-outline"></span>
                                            Tanpa Budget
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-md-on-surface-variant">
                                    Tidak ada data pos anggaran yang sesuai dengan kriteria filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Chart.js CDN script --}}
    @assets
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    @endassets

    @script
    <script>
        const canvas = document.getElementById('budgetChart');
        const plot = canvas?.parentElement;
        const message = plot?.nextElementSibling;
        const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
        const axisLabel = (value) => {
            const absolute = Math.abs(value);
            if (absolute >= 1_000_000_000) return `${rupiah.format(value / 1_000_000_000)} M`;
            if (absolute >= 1_000_000) return `${rupiah.format(value / 1_000_000)} jt`;
            if (absolute >= 1_000) return `${rupiah.format(value / 1_000)} rb`;
            return rupiah.format(value);
        };

        let chart;

        const renderChart = ({ labels, terikat, realisasi }) => {
            if (!canvas) return;

            const hasData = terikat.some(Boolean) || realisasi.some(Boolean);
            if (hasData && typeof Chart === 'undefined') return;

            plot.hidden = !hasData;
            message.hidden = hasData;
            if (!hasData) {
                message.textContent = 'Belum ada dana terikat atau realisasi pada bulan yang dipilih.';
                return;
            }

            if (chart) {
                chart.data.labels = labels;
                chart.data.datasets[0].data = terikat;
                chart.data.datasets[1].data = realisasi;
                chart.update('none');
                return;
            }

            const css = getComputedStyle(document.documentElement);
            const warningColor = css.getPropertyValue('--color-md-warning').trim() || '#B45309';
            const warningHover = css.getPropertyValue('--color-md-warning-hover').trim() || '#92400E';
            const tertiaryColor = css.getPropertyValue('--color-md-tertiary').trim() || '#006C4C';
            const tertiaryHover = css.getPropertyValue('--color-md-tertiary-hover').trim() || '#005239';
            const primaryColor = css.getPropertyValue('--color-md-primary').trim() || '#0F2F57';
            const outlineVariant = css.getPropertyValue('--color-md-outline-variant').trim() || '#CBD5E1';
            const surfaceVariant = css.getPropertyValue('--color-md-surface-variant').trim() || '#E2E6EE';
            const onSurfaceVariant = css.getPropertyValue('--color-md-on-surface-variant').trim() || '#424750';

            chart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Dana Terikat', data: terikat, backgroundColor: warningColor, hoverBackgroundColor: warningHover },
                        { label: 'Realisasi', data: realisasi, backgroundColor: tertiaryColor, hoverBackgroundColor: tertiaryHover },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    interaction: { mode: 'index', intersect: false },
                    datasets: { bar: { borderRadius: 4, maxBarThickness: 28, categoryPercentage: 0.72 } },
                    font: { family: getComputedStyle(canvas).fontFamily },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: primaryColor,
                            padding: 10,
                            callbacks: {
                                label: ({ dataset, parsed }) => `${dataset.label}: Rp ${rupiah.format(parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: outlineVariant },
                            ticks: { color: onSurfaceVariant, maxRotation: 0 },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: surfaceVariant, drawTicks: false },
                            ticks: { color: onSurfaceVariant, maxTicksLimit: 5, padding: 8, callback: axisLabel },
                        },
                    },
                },
            });
        };

        renderChart({ labels: @js($chartLabels), terikat: @js($chartTerikat), realisasi: @js($chartRealisasi) });
        $wire.on('chart-updated', renderChart);
        document.addEventListener('livewire:navigating', () => chart?.destroy(), { once: true });
    </script>
    @endscript
</div>
