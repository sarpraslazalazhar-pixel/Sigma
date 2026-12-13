@php
    $disahkanCount = $allNodes->where('budget_status', 'disahkan')->count();
    $draftCount = $allNodes->where('budget_status', 'draft')->count();
@endphp

<div class="space-y-5 {{ $batchEditMode ? 'pb-24' : '' }}">
    {{-- Header --}}
    <header class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Master Kode Anggaran & Plafon RAB
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Pos terdaftar</dt>
                    <dd class="font-mono font-semibold text-md-primary tabular-nums">{{ $allNodes->count() }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Disahkan</dt>
                    <dd class="font-mono font-semibold text-md-tertiary tabular-nums">{{ $disahkanCount }}</dd>
                </div>
                @if ($draftCount > 0)
                    <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                    <div class="flex items-baseline gap-1.5">
                        <dt>Draft</dt>
                        <dd class="font-mono font-semibold text-md-on-warning-container tabular-nums">{{ $draftCount }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Action Controls --}}
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <button
                type="button"
                wire:click="toggleBatchEditMode"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap {{ $batchEditMode ? 'bg-md-primary-container text-md-on-primary-container border-md-primary' : 'border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface' }}"
            >
                <svg aria-hidden="true" class="w-4 h-4 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                <span>{{ $batchEditMode ? 'Keluar Mode Edit' : 'Mode Edit Plafon' }}</span>
            </button>

            <button
                type="button"
                wire:click="downloadTemplate"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                title="Unduh template Excel untuk pengisian alokasi anggaran"
            >
                <svg aria-hidden="true" class="w-4 h-4 text-md-tertiary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Template</span>
            </button>

            <button
                type="button"
                wire:click="openImportModal"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                title="Import alokasi anggaran dari file Excel"
            >
                <svg aria-hidden="true" class="w-4 h-4 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Import Excel</span>
            </button>

            <button
                type="button"
                wire:click="openCreateModal()"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Kode Utama</span>
            </button>
        </div>
    </header>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div role="status" class="rounded-xl bg-md-tertiary-container px-4 py-3 text-xs sm:text-sm font-medium text-md-on-tertiary-container flex items-center gap-2">
            <svg aria-hidden="true" class="w-4 h-4 shrink-0 text-md-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div role="alert" class="rounded-xl bg-md-error-container px-4 py-3 text-xs sm:text-sm font-medium text-md-on-error-container flex items-center gap-2">
            <svg aria-hidden="true" class="w-4 h-4 shrink-0 text-md-error" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Filters & Selector Strip --}}
    <section aria-label="Filter Kode Anggaran" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            {{-- Tahun Anggaran Selector --}}
            <div>
                <label for="ta-select" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Tahun Anggaran
                </label>
                <select
                    id="ta-select"
                    wire:model.live="tahun_anggaran_id"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}">
                            TA {{ $year->tahun }} ({{ ucfirst($year->status) }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Kelompok Kode / Prefix Filter --}}
            <div>
                <label for="prefix-filter" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Kelompok Kode Angka
                </label>
                <select
                    id="prefix-filter"
                    wire:model.live="prefixFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Kelompok Kode</option>
                    @foreach ($prefixOptions as $pref)
                        <option value="{{ $pref->kode }}">
                            Pos {{ $pref->kode }} : {{ $pref->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Nominal Plafon --}}
            <div>
                <label for="nominal-filter" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Kisaran Nominal Plafon
                </label>
                <select
                    id="nominal-filter"
                    wire:model.live="nominalFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Nominal</option>
                    <option value="gt_100m">&gt; Rp 100 Juta</option>
                    <option value="10m_100m">Rp 10 Juta - Rp 100 Juta</option>
                    <option value="lt_10m">&lt; Rp 10 Juta</option>
                    <option value="has_plafon">Memiliki Plafon Tertulis</option>
                    <option value="null_plafon">Tanpa Plafon (Mengikuti Anak)</option>
                </select>
            </div>

            {{-- Filter Tingkat / Depth --}}
            <div>
                <label for="level-filter" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Tingkat Kedalaman
                </label>
                <select
                    id="level-filter"
                    wire:model.live="levelFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Tingkat</option>
                    <option value="1">Level 1 (Induk Utama)</option>
                    <option value="2">Level 2 (Sub-Induk)</option>
                    <option value="3">Level 3</option>
                    <option value="4">Level 4 (Leaf / Akun)</option>
                </select>
            </div>
        </div>

        {{-- Row 2: Search, Leaf Only, Status, Reset --}}
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-2.5 border-t border-md-outline-variant/65">
            <div class="relative flex-1">
                <label for="kode-search" class="sr-only">Cari kode atau nama pos anggaran</label>
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-md-on-surface-variant">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    id="kode-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kode (2.4.1.1) atau nama pos anggaran..."
                    class="hallmark-field block w-full min-h-[44px] pl-9 pr-3 py-2 rounded-xl text-xs text-md-on-surface bg-md-surface-container-lowest"
                />
            </div>

            <select
                aria-label="Filter jenis pos"
                wire:model.live="leafOnly"
                class="hallmark-field min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest shrink-0"
            >
                <option value="">Semua Pos (Induk & Leaf)</option>
                <option value="1">Hanya Pos Leaf (Transaksi)</option>
            </select>

            <select
                aria-label="Filter status anggaran"
                wire:model.live="statusFilter"
                class="hallmark-field min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest shrink-0"
            >
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="disahkan">Disahkan</option>
            </select>

            @if ($this->hasActiveFilters)
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-error-container bg-md-error-container hover:bg-md-error hover:text-md-on-error transition-colors inline-flex items-center justify-center gap-1.5 shrink-0 cursor-pointer whitespace-nowrap"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Reset Filter</span>
                </button>
            @endif
        </div>
    </section>

    {{-- COLLAPSIBLE TREE CONTROLLER (Alpine.js + Livewire Synchronized) --}}
    <div
        x-data="{
            expanded: @js($expandedNodes),
            parents: @js($parentsMap),
            hasFilter: {{ $this->hasActiveFilters ? 'true' : 'false' }},
            toggle(id) {
                const idx = this.expanded.indexOf(id);
                if (idx > -1) {
                    this.expanded.splice(idx, 1);
                } else {
                    this.expanded.push(id);
                }
                $wire.set('expandedNodes', this.expanded, false);
            },
            expandAll() {
                this.expanded = @js($allParentIds);
                $wire.set('expandedNodes', this.expanded, false);
            },
            collapseAll() {
                this.expanded = [];
                $wire.set('expandedNodes', [], false);
            },
            isVisible(id, parentId) {
                if (this.hasFilter) return true;
                if (!parentId) return true;
                let curr = parentId;
                while (curr) {
                    if (!this.expanded.includes(curr)) return false;
                    curr = this.parents[curr] || null;
                }
                return true;
            }
        }"
        x-effect="expanded = @js($expandedNodes); hasFilter = {{ $this->hasActiveFilters ? 'true' : 'false' }}; parents = @js($parentsMap);"
        class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest"
    >
        {{-- Tree Toolbar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 px-5 py-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/60 text-xs">
            <div class="flex items-center gap-2 flex-wrap text-md-on-surface-variant">
                <span class="font-mono font-bold text-md-primary tabular-nums">{{ $allNodes->count() }}</span>
                <span>Pos Anggaran terdaftar</span>
                @if ($this->hasActiveFilters)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[11px] font-semibold bg-md-warning-container text-md-on-warning-container">
                        Filter Aktif (Semua Hasil Terbuka)
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="expandAll()"
                    class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface font-semibold text-xs inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                    title="Buka seluruh cabang kode anggaran"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                    <span>Buka Semua</span>
                </button>

                <button
                    type="button"
                    @click="collapseAll()"
                    class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3 py-1.5 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface font-semibold text-xs inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                    title="Tutup semua cabang (hanya tampilkan level 1)"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-on-surface-variant" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                    </svg>
                    <span>Tutup Semua</span>
                </button>
            </div>
        </div>

        <div wire:loading.block wire:target="tahun_anggaran_id,prefixFilter,nominalFilter,levelFilter,search,leafOnly,statusFilter,resetFilters,sahkanBudget,toggleActive" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui pohon kode anggaran...
        </div>

        {{-- VIEW 1: TAMPILAN MOBILE (< 1024px) --}}
        <div class="lg:hidden divide-y divide-md-outline-variant/75">
            @if ($allNodes->isEmpty())
                <div class="p-8 text-center space-y-1">
                    <p class="text-sm font-semibold text-md-on-surface">Belum ada kode anggaran</p>
                    <p class="text-xs text-md-on-surface-variant">Silakan mulai dengan menambahkan kode tingkat pertama.</p>
                </div>
            @else
                @foreach ($allNodes as $node)
                    @php
                        $calc = $calculatedData->get($node->id);
                        $hasChildren = $nodesByParent->has($node->id);
                        $levelLabel = match($node->depth) {
                            1 => 'Level 1 Induk',
                            2 => 'Level 2 Sub-Induk',
                            3 => 'Level 3 Pos',
                            default => 'Level ' . $node->depth . ' Rincian',
                        };
                        $mobileIndentPx = min(($node->depth - 1) * 10, 30);
                    @endphp

                    <div
                        x-show="isVisible({{ $node->id }}, {{ $node->parent_id ?? 'null' }})"
                        wire:key="mobile-card-{{ $node->id }}"
                        style="padding-left: {{ 16 + $mobileIndentPx }}px"
                        class="py-4 pr-4 space-y-3 {{ ! $node->is_active ? 'opacity-60' : '' }} {{ $node->depth === 1 ? 'bg-md-primary-container/20' : '' }} {{ $node->depth > 1 ? 'border-l-2 border-l-md-primary/60' : '' }}"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-xs font-bold {{ $node->depth === 1 ? 'bg-md-primary text-md-on-primary' : ($node->depth === 2 ? 'bg-md-primary-container text-md-on-primary-container' : 'bg-md-surface-container text-md-on-surface') }}">
                                    {{ $node->kode }}
                                </span>
                                <span class="text-[11px] font-medium text-md-on-surface-variant">
                                    {{ $levelLabel }}
                                </span>
                                @if ($node->budget_status === 'disahkan')
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-md-tertiary">
                                        <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-md-tertiary"></span>
                                        Disahkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-md-on-warning-container">
                                        <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-md-warning"></span>
                                        Draft
                                    </span>
                                @endif
                            </div>

                            @if ($hasChildren)
                                <button
                                    type="button"
                                    @click.stop="toggle({{ $node->id }})"
                                    class="hallmark-control min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg border border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant hover:bg-md-primary-container hover:text-md-primary transition-colors shrink-0 cursor-pointer"
                                    aria-label="Buka atau tutup cabang {{ $node->kode }}"
                                >
                                    <svg
                                        aria-hidden="true"
                                        class="w-4 h-4 transform transition-transform duration-200"
                                        :class="expanded.includes({{ $node->id }}) ? 'rotate-180 text-md-primary' : ''"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-md-on-surface leading-snug break-words">
                                {{ $node->nama }}
                            </h2>
                            @if ($node->deskripsi)
                                <p class="text-xs text-md-on-surface-variant mt-0.5 leading-relaxed">
                                    {{ $node->deskripsi }}
                                </p>
                            @endif
                        </div>

                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-md-outline-variant/60 pt-2.5 text-xs">
                            <div>
                                <dt class="text-[11px] text-md-on-surface-variant">Plafon Budget</dt>
                                <dd class="font-mono font-bold text-md-on-surface tabular-nums mt-0.5">
                                    {{ ($calc['plafon'] ?? null) !== null ? 'Rp ' . number_format($calc['plafon'], 0, ',', '.') : 'Mengikuti Anak' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] text-md-on-surface-variant">Total Anak</dt>
                                <dd class="font-mono font-semibold text-md-on-surface tabular-nums mt-0.5">
                                    Rp {{ number_format($calc['total_anak'] ?? 0, 0, ',', '.') }}
                                </dd>
                            </div>
                            @if (($calc['plafon'] ?? null) !== null && ! $calc['is_leaf'])
                                <div class="col-span-2">
                                    <dt class="text-[11px] text-md-on-surface-variant">Belum Dialokasikan</dt>
                                    <dd class="font-mono font-bold tabular-nums mt-0.5 {{ ($calc['belum_dialokasikan'] ?? 0) < 0 ? 'text-md-error' : 'text-md-tertiary' }}">
                                        Rp {{ number_format($calc['belum_dialokasikan'] ?? 0, 0, ',', '.') }}
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        <div class="flex items-center justify-end gap-2 flex-wrap border-t border-md-outline-variant/60 pt-2.5">
                            <button
                                type="button"
                                wire:click="openDetailModal({{ $node->id }})"
                                class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                                title="Lihat Detail Pos"
                            >
                                <span>Detail</span>
                            </button>

                            @if ($node->depth < 4)
                                <button
                                    type="button"
                                    wire:click="openCreateModal({{ $node->id }})"
                                    class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors inline-flex items-center gap-1 cursor-pointer"
                                >
                                    <span>+ Anak</span>
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="openEditModal({{ $node->id }})"
                                class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer"
                                title="Edit Node"
                            >
                                Edit
                            </button>

                            @if ($node->budget_status === 'draft')
                                <button
                                    type="button"
                                    wire:click="sahkanBudget({{ $node->id }})"
                                    class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-tertiary-container bg-md-tertiary-container hover:bg-md-tertiary hover:text-md-on-tertiary transition-colors cursor-pointer"
                                    title="Sahkan Budget Pos Ini"
                                >
                                    Sahkan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- VIEW 2: TAMPILAN DESKTOP (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3">Kode Pos</th>
                        <th scope="col" class="py-3 px-3">Nama Pos Anggaran</th>
                        <th scope="col" class="py-3 px-3 text-center">Tingkat</th>
                        @if ($batchEditMode && $prevYear)
                            <th scope="col" class="py-3 px-3 text-right bg-md-primary-container/30 text-md-primary whitespace-nowrap">Plafon TA {{ $prevYear->tahun }}</th>
                            <th scope="col" class="py-3 px-3 text-right bg-md-primary-container/30 text-md-primary whitespace-nowrap">Realisasi TA {{ $prevYear->tahun }}</th>
                        @endif
                        <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">{{ $batchEditMode ? 'Plafon Baru (Rp)' : 'Plafon Induk' }}</th>
                        @if (! $batchEditMode)
                            <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">Total Alokasi Anak</th>
                            <th scope="col" class="py-3 pl-3 pr-6 text-right whitespace-nowrap">Belum Dialokasikan</th>
                        @endif
                        <th scope="col" class="py-3 px-3">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @forelse ($allNodes as $node)
                        @php
                            $calc = $calculatedData->get($node->id);
                            $hasChildren = $nodesByParent->has($node->id);
                            $paddingLeft = ($node->depth - 1) * 20;
                        @endphp
                        <tr
                            x-show="isVisible({{ $node->id }}, {{ $node->parent_id ?? 'null' }})"
                            wire:key="node-row-{{ $node->id }}"
                            class="hover:bg-md-surface-container-low/55 transition-colors {{ ! $node->is_active ? 'opacity-55' : '' }} {{ $node->depth === 1 ? 'bg-md-primary-container/20 font-semibold' : '' }}"
                        >
                            <td class="py-3 pl-5 pr-3 font-mono font-bold text-md-on-surface whitespace-nowrap">
                                <div style="margin-left: {{ $paddingLeft }}px" class="inline-flex items-center gap-1.5">
                                    @if ($hasChildren)
                                        <button
                                            type="button"
                                            @click.stop="toggle({{ $node->id }})"
                                            class="hallmark-control w-6 h-6 rounded-md inline-flex items-center justify-center text-md-on-surface-variant hover:text-md-primary hover:bg-md-primary-container/60 transition-colors cursor-pointer"
                                            title="Buka / Tutup Rincian Pos"
                                            aria-label="Buka atau tutup cabang {{ $node->kode }}"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                class="w-3.5 h-3.5 transform transition-transform duration-200"
                                                :class="expanded.includes({{ $node->id }}) ? 'rotate-90 text-md-primary' : ''"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    @else
                                        <span aria-hidden="true" class="w-6 h-6 inline-flex items-center justify-center">
                                            <span class="w-1.5 h-1.5 rounded-full bg-md-outline-variant"></span>
                                        </span>
                                    @endif

                                    <span class="px-2 py-0.5 rounded-md {{ $node->depth === 1 ? 'bg-md-primary text-md-on-primary font-bold' : ($node->depth === 2 ? 'bg-md-primary-container text-md-on-primary-container font-bold' : 'bg-md-surface-container text-md-on-surface font-semibold') }} text-[11px]">
                                        {{ $node->kode }}
                                    </span>
                                </div>
                            </td>

                            <td class="py-3 px-3 text-md-on-surface">
                                <p class="{{ $node->depth === 1 ? 'font-bold text-md-primary' : 'font-semibold text-md-on-surface' }}">{{ $node->nama }}</p>
                                @if ($node->deskripsi)
                                    <p class="text-[11px] text-md-on-surface-variant mt-0.5">{{ $node->deskripsi }}</p>
                                @endif
                            </td>

                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant">
                                    Depth {{ $node->depth }}
                                </span>
                            </td>

                            @if ($batchEditMode && $prevYear)
                                @php
                                    $prevCalc = $prevTreeCalculation->get($node->id);
                                @endphp
                                <td class="py-3 px-3 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap bg-md-primary-container/15">
                                    {{ ($prevCalc['plafon'] ?? null) !== null ? 'Rp ' . number_format($prevCalc['plafon'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap bg-md-primary-container/15">
                                    {{ ($prevCalc['realisasi'] ?? null) !== null ? 'Rp ' . number_format($prevCalc['realisasi'], 0, ',', '.') : '-' }}
                                </td>
                            @endif

                            <td class="py-3 pl-3 pr-6 text-right font-mono font-semibold tabular-nums text-md-on-surface whitespace-nowrap">
                                @if ($batchEditMode && $calc['is_leaf'])
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="text-xs text-md-on-surface-variant">Rp</span>
                                        <input
                                            type="text"
                                            wire:model.defer="batchEdits.{{ $node->id }}"
                                            placeholder="{{ number_format($calc['plafon'] ?? 0, 0, ',', '.') }}"
                                            class="hallmark-field w-36 text-right px-2.5 py-1.5 text-xs font-mono font-bold rounded-lg tabular-nums bg-md-surface-container-lowest text-md-on-surface"
                                        />
                                    </div>
                                @else
                                    {{ ($calc['plafon'] ?? null) !== null ? 'Rp ' . number_format($calc['plafon'], 0, ',', '.') : '-' }}
                                @endif
                            </td>

                            @if (! $batchEditMode)
                                <td class="py-3 pl-3 pr-6 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap">
                                    Rp {{ number_format($calc['total_anak'] ?? 0, 0, ',', '.') }}
                                </td>

                                <td class="py-3 pl-3 pr-6 text-right font-mono tabular-nums font-semibold whitespace-nowrap {{ ($calc['belum_dialokasikan'] ?? 0) < 0 ? 'text-md-error' : 'text-md-tertiary' }}">
                                    @if (($calc['plafon'] ?? null) !== null && ! $calc['is_leaf'])
                                        Rp {{ number_format($calc['belum_dialokasikan'] ?? 0, 0, ',', '.') }}
                                    @else
                                        <span class="text-md-outline-variant">-</span>
                                    @endif
                                </td>
                            @endif

                            <td class="py-3 px-3 whitespace-nowrap">
                                @if ($node->budget_status === 'disahkan')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                        Disahkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                        Draft
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 pl-3 pr-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1 justify-end">
                                    <button
                                        type="button"
                                        wire:click="openDetailModal({{ $node->id }})"
                                        class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                        title="Lihat Detail Satu per Satu"
                                        aria-label="Lihat detail {{ $node->kode }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    @if ($node->depth < 4)
                                        <button
                                            type="button"
                                            wire:click="openCreateModal({{ $node->id }})"
                                            class="hallmark-control p-1.5 rounded-lg text-md-primary hover:bg-md-primary-container transition-colors cursor-pointer"
                                            title="Tambah Sub-Kode Anak"
                                            aria-label="Tambah anak pada {{ $node->kode }}"
                                        >
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                            </svg>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $node->id }})"
                                        class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                        title="Edit Node"
                                        aria-label="Edit {{ $node->kode }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    @if ($node->budget_status === 'draft')
                                        <button
                                            type="button"
                                            wire:click="sahkanBudget({{ $node->id }})"
                                            class="hallmark-control p-1.5 rounded-lg text-md-tertiary hover:bg-md-tertiary-container transition-colors cursor-pointer"
                                            title="Sahkan Budget"
                                            aria-label="Sahkan budget {{ $node->kode }}"
                                        >
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $node->id }})"
                                        class="hallmark-control p-1.5 rounded-lg transition-colors cursor-pointer {{ $node->is_active ? 'text-md-warning hover:bg-md-warning-container' : 'text-md-tertiary hover:bg-md-tertiary-container' }}"
                                        title="{{ $node->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                        aria-label="{{ $node->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $node->kode }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-md-on-surface-variant">
                                Tidak ada kode anggaran yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT KODE ANGGARAN --}}
    @if ($showModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-kode-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-lg w-full overflow-hidden"
                @click.outside="$wire.set('showModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3">
                    <div>
                        <h2 id="modal-kode-title" class="text-base font-bold text-md-primary">
                            {{ $editingId ? 'Edit Pos Anggaran' : 'Tambah Pos Anggaran Baru' }}
                        </h2>
                        <p class="text-xs text-md-on-surface-variant mt-0.5">
                            {{ $form_parent_id ? 'Menambahkan sub-kode di bawah induk' : 'Kode tingkat teratas' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showModal', false)"
                        aria-label="Tutup dialog"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="save" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    @if (! $editingId)
                        <div>
                            <label class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Kode Induk (Parent)
                            </label>
                            <x-searchable-select
                                wire:model.live="form_parent_id"
                                :options="$parentChoices"
                                placeholder="Pilih Pos Induk (Opsional)..."
                                null-label="Tanpa Induk (Tingkat 1 Teratas)"
                                search-placeholder="Ketik kode atau nama pos induk..."
                                :nullable="true"
                            />
                            @error('form_parent_id')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label for="form_kode" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Kode Pos *
                            </label>
                            <input
                                type="text"
                                id="form_kode"
                                wire:model="form_kode"
                                placeholder="Contoh: 1.1"
                                @error('form_kode') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs font-mono font-bold text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_kode')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="form_nama" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Nama Pos Anggaran *
                            </label>
                            <input
                                type="text"
                                id="form_nama"
                                wire:model="form_nama"
                                placeholder="Contoh: Operasional Kantor"
                                @error('form_nama') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_nama')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Plafon (Rupiah utuh) --}}
                    <div>
                        <label for="form_plafon" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Plafon Budget (Rp)
                        </label>
                        <div
                            x-data="{
                                display: '',
                                init() {
                                    let val = $wire.get('form_plafon');
                                    if (val || val === 0) this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                    $watch('$wire.form_plafon', (v) => {
                                        if (!v && v !== 0) { this.display = ''; return; }
                                        this.display = new Intl.NumberFormat('id-ID').format(v.toString().replace(/\D/g, ''));
                                    });
                                },
                                onInput(e) {
                                    let clean = e.target.value.replace(/\D/g, '');
                                    this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                    e.target.value = this.display;
                                    $wire.set('form_plafon', clean ? clean : '');
                                }
                            }"
                        >
                            <input
                                type="text"
                                id="form_plafon"
                                x-model="display"
                                @input="onInput($event)"
                                inputmode="numeric"
                                placeholder="Kosongkan jika mengikuti total anak"
                                @error('form_plafon') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs font-mono tabular-nums text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            />
                        </div>
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Bila dikosongkan pada kode induk, plafon akan otomatis dihitung dari total anak.
                        </p>
                        @error('form_plafon')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    @php
                        $modalTa = \App\Models\TahunAnggaran::find($tahun_anggaran_id);
                    @endphp
                    @if ($modalTa?->status === 'aktif')
                        <div>
                            <label for="form_keterangan_revisi" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Keterangan / Catatan Revisi <span class="text-md-on-warning-container font-normal">(Wajib jika mengubah plafon tahun aktif)</span>
                            </label>
                            <input
                                type="text"
                                id="form_keterangan_revisi"
                                wire:model="form_keterangan_revisi"
                                placeholder="Alasan perubahan alokasi plafon..."
                                @error('form_keterangan_revisi') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            />
                            @error('form_keterangan_revisi')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="form_deskripsi" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Deskripsi / Catatan Pos
                        </label>
                        <textarea
                            id="form_deskripsi"
                            wire:model="form_deskripsi"
                            rows="2"
                            placeholder="Catatan peruntukan pos anggaran ini..."
                            class="hallmark-field w-full rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                        ></textarea>
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/70 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('showModal', false)"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Simpan Pos
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL DETAIL POS ANGGARAN --}}
    @if ($showDetailModal && $detailNode)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-detail-kode-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto"
                @click.outside="$wire.closeDetailModal()"
            >
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-start justify-between gap-3 sticky top-0 bg-md-surface-container-lowest z-10">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-md-primary-container text-md-on-primary-container">
                                {{ $detailNode->kode }}
                            </span>
                            <span class="text-[11px] px-2 py-0.5 rounded-sm font-medium bg-md-surface-container text-md-on-surface-variant">
                                Level {{ $detailNode->depth }} ({{ $detailNode->isLeaf() ? 'Pos Leaf' : 'Pos Induk' }})
                            </span>
                            @if ($detailNode->budget_status === 'disahkan')
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                    Disahkan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                    Draft
                                </span>
                            @endif
                        </div>
                        <h2 id="modal-detail-kode-title" class="text-base sm:text-lg font-bold text-md-primary leading-snug">
                            {{ $detailNode->nama }}
                        </h2>
                    </div>
                    <button
                        type="button"
                        wire:click="closeDetailModal"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer shrink-0"
                        aria-label="Tutup Detail"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Body Content --}}
                <div class="p-6 space-y-5">
                    {{-- Financial Metrics Strip --}}
                    <div>
                        <p class="text-xs font-semibold text-md-primary mb-2.5">
                            Ringkasan Anggaran Pos
                        </p>
                        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-px bg-md-outline-variant/70 rounded-xl overflow-hidden border border-md-outline-variant text-xs">
                            <div class="p-3 bg-md-surface-container-lowest">
                                <dt class="text-[11px] text-md-on-surface-variant">Plafon Pos</dt>
                                <dd class="font-mono font-bold text-md-on-surface text-sm tabular-nums mt-1">
                                    {{ ($detailMetrics['plafon'] ?? null) !== null ? 'Rp ' . number_format($detailMetrics['plafon'], 0, ',', '.') : 'Mengikuti Anak' }}
                                </dd>
                            </div>

                            <div class="p-3 bg-md-surface-container-lowest">
                                <dt class="text-[11px] text-md-on-surface-variant">Total Alokasi Anak</dt>
                                <dd class="font-mono font-bold text-md-on-surface text-sm tabular-nums mt-1">
                                    Rp {{ number_format($detailMetrics['total_anak'] ?? 0, 0, ',', '.') }}
                                </dd>
                            </div>

                            <div class="p-3 bg-md-surface-container-lowest">
                                <dt class="text-[11px] text-md-on-surface-variant">Dana Terikat</dt>
                                <dd class="font-mono font-bold text-md-on-warning-container text-sm tabular-nums mt-1">
                                    Rp {{ number_format($detailMetrics['dana_terikat'] ?? 0, 0, ',', '.') }}
                                </dd>
                            </div>

                            <div class="p-3 bg-md-surface-container-lowest">
                                <dt class="text-[11px] text-md-on-surface-variant">Realisasi</dt>
                                <dd class="font-mono font-bold text-md-tertiary text-sm tabular-nums mt-1">
                                    Rp {{ number_format($detailMetrics['realisasi'] ?? 0, 0, ',', '.') }}
                                </dd>
                            </div>

                            <div class="p-3 bg-md-primary-container/45 col-span-2">
                                <dt class="text-[11px] font-semibold text-md-on-primary-container">Sisa Anggaran Tersedia</dt>
                                <dd class="font-mono font-extrabold text-md-primary text-base tabular-nums mt-1">
                                    Rp {{ number_format($detailMetrics['sisa_tersedia'] ?? 0, 0, ',', '.') }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Context Hierarki (Induk & Anak) --}}
                    <div class="space-y-4 pt-2 border-t border-md-outline-variant/70">
                        <div>
                            <p class="text-xs font-semibold text-md-primary mb-1.5">
                                Pos Induk (Parent)
                            </p>
                            @if ($detailNode->parent)
                                <div class="p-3 rounded-xl border border-md-outline-variant flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-sm bg-md-surface-container text-md-primary shrink-0">
                                            {{ $detailNode->parent->kode }}
                                        </span>
                                        <span class="text-xs font-semibold text-md-on-surface truncate">
                                            {{ $detailNode->parent->nama }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="openDetailModal({{ $detailNode->parent->id }})"
                                        class="hallmark-control min-h-[38px] px-3 py-1.5 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-primary hover:bg-md-primary-container transition-colors shrink-0 cursor-pointer"
                                    >
                                        Lihat Induk
                                    </button>
                                </div>
                            @else
                                <p class="text-xs text-md-on-surface-variant">
                                    Pos ini adalah tingkat tertinggi (Level 1 Induk Utama).
                                </p>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-md-primary mb-1.5">
                                Daftar Pos Anak Langsung (Sub-Pos)
                            </p>
                            @if ($detailNode->children->isNotEmpty())
                                <div class="divide-y divide-md-outline-variant/65 rounded-xl border border-md-outline-variant max-h-48 overflow-y-auto">
                                    @foreach ($detailNode->children as $child)
                                        <div class="px-3 py-2.5 flex items-center justify-between gap-2 text-xs hover:bg-md-surface-container-low/55 transition-colors">
                                            <div class="min-w-0 flex items-center gap-2">
                                                <span class="font-mono font-bold text-md-primary px-1.5 py-0.5 rounded-sm bg-md-surface-container shrink-0">
                                                    {{ $child->kode }}
                                                </span>
                                                <span class="font-medium text-md-on-surface truncate">
                                                    {{ $child->nama }}
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="font-mono font-semibold text-md-on-surface-variant tabular-nums">
                                                    {{ $child->getPlafonEfektif($tahun_anggaran_id) ? 'Rp ' . number_format($child->getPlafonEfektif($tahun_anggaran_id), 0, ',', '.') : '-' }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="openDetailModal({{ $child->id }})"
                                                    class="hallmark-control p-1 rounded-lg text-md-primary hover:bg-md-primary-container transition-colors cursor-pointer"
                                                    title="Lihat Pos Ini"
                                                    aria-label="Lihat detail {{ $child->kode }}"
                                                >
                                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-md-tertiary-container text-md-on-tertiary-container text-xs flex items-center gap-2">
                                    <svg aria-hidden="true" class="w-4 h-4 shrink-0 text-md-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Pos Leaf (Ujung Hierarki): Pos ini siap digunakan sebagai akun belanja pada Form Permohonan Dana.</span>
                                </div>
                            @endif
                        </div>

                        @if ($detailNode->deskripsi)
                            <div>
                                <p class="text-xs font-semibold text-md-primary mb-1">
                                    Deskripsi & Catatan
                                </p>
                                <p class="text-xs text-md-on-surface-variant leading-relaxed">
                                    {{ $detailNode->deskripsi }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="px-6 py-4 border-t border-md-outline-variant/80 flex items-center justify-between gap-2.5 bg-md-surface-container-low/70 flex-wrap">
                    <button
                        type="button"
                        wire:click="closeDetailModal"
                        class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>

                    <div class="flex items-center gap-2 flex-wrap">
                        @if ($detailNode->depth < 4)
                            <button
                                type="button"
                                wire:click="openCreateModal({{ $detailNode->id }}); closeDetailModal();"
                                class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Anak</span>
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="openEditModal({{ $detailNode->id }}); closeDetailModal();"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                        >
                            Edit Pos
                        </button>

                        @if ($detailNode->budget_status === 'draft')
                            <button
                                type="button"
                                wire:click="sahkanBudget({{ $detailNode->id }})"
                                class="hallmark-control min-h-[44px] px-5 py-2 rounded-full text-xs font-semibold text-md-on-tertiary bg-md-tertiary hover:bg-md-tertiary-hover transition-colors cursor-pointer"
                            >
                                Sahkan Budget
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- STICKY FOOTER BAR FOR BATCH EDIT MODE --}}
    @if ($batchEditMode)
        <div class="fixed bottom-0 left-0 right-0 z-40 bg-md-primary-container text-md-on-primary-container border-t border-md-outline-variant shadow-lg px-4 sm:px-6 py-3">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-md-primary text-md-on-primary">
                        Mode Edit Plafon
                    </span>
                    <span class="text-xs font-semibold text-md-on-primary-container tabular-nums">
                        {{ count($batchEdits) }} pos anggaran diisi
                    </span>
                </div>

                @php
                    $currentTa = \App\Models\TahunAnggaran::find($tahun_anggaran_id);
                @endphp
                @if ($currentTa?->status === 'aktif')
                    <div class="w-full md:w-96">
                        <input
                            type="text"
                            wire:model="batchRevisionNote"
                            placeholder="Catatan / Alasan Revisi (Wajib untuk Tahun Aktif)..."
                            @error('batchRevisionNote') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] text-xs px-3 py-2 rounded-xl bg-md-surface-container-lowest text-md-on-surface"
                        />
                        @error('batchRevisionNote')
                            <p role="alert" class="text-[11px] text-md-error font-semibold mt-0.5">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        wire:click="toggleBatchEditMode"
                        class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-md-on-surface text-xs font-semibold hover:bg-md-surface-container-low transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="saveBatchEdits"
                        class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                    >
                        Simpan Semua Perubahan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL UPLOAD IMPORT EXCEL --}}
    @if ($showImportModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-import-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-md w-full overflow-hidden"
                @click.outside="$wire.set('showImportModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3">
                    <div>
                        <h2 id="modal-import-title" class="text-base font-bold text-md-primary">
                            Import Alokasi Anggaran (Excel)
                        </h2>
                        <p class="text-xs text-md-on-surface-variant mt-0.5">
                            Unggah template XLSX yang telah diisi untuk pratinjau perubahan.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showImportModal', false)"
                        aria-label="Tutup dialog import"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="uploadImport" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div>
                        <label for="importFile" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Pilih File Excel (.xlsx / .xls) *
                        </label>
                        <input
                            type="file"
                            id="importFile"
                            wire:model="importFile"
                            accept=".xlsx,.xls"
                            @error('importFile') aria-invalid="true" @enderror
                            class="hallmark-field w-full text-xs text-md-on-surface file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-md-primary-container file:text-md-on-primary-container hover:file:bg-md-secondary-container cursor-pointer rounded-xl p-2 bg-md-surface-container-lowest"
                            required
                        />
                        <div wire:loading.block wire:target="importFile" role="status" class="text-xs text-md-primary font-medium mt-1.5">
                            Mengunggah berkas...
                        </div>
                        @error('importFile')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="p-3.5 rounded-xl bg-md-surface-container-low text-xs text-md-on-surface-variant space-y-1">
                        <p class="font-semibold text-md-on-surface">Petunjuk Pengisian:</p>
                        <p>1. Unduh template resmi melalui tombol "Unduh Template".</p>
                        <p>2. Isi nominal baru pada kolom <strong class="text-md-on-surface">PLAFON BARU</strong> hanya pada baris pos leaf.</p>
                        <p>3. Format angka dapat berupa angka murni (cth: 50000000) atau format ribuan.</p>
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/70 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('showImportModal', false)"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <span>Lanjutkan ke Pratinjau Diff</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL PREVIEW DIFF IMPORT --}}
    @if ($showDiffModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-diff-import-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden"
                @click.outside="$wire.set('showDiffModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3 shrink-0">
                    <div>
                        <h2 id="modal-diff-import-title" class="text-base font-bold text-md-primary">
                            Pratinjau Perubahan Alokasi (Diff Preview)
                        </h2>
                        <p class="text-xs text-md-on-surface-variant mt-0.5">
                            Periksa perbedaan nominal sebelum menerapkan ke basis data.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showDiffModal', false)"
                        aria-label="Tutup dialog pratinjau diff"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer shrink-0"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto flex-1 space-y-4">
                    <div class="rounded-xl border border-md-outline-variant overflow-hidden overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="bg-md-surface-container-low border-b border-md-outline-variant text-md-on-surface-variant font-medium">
                                <tr>
                                    <th scope="col" class="py-2.5 px-3">Kode</th>
                                    <th scope="col" class="py-2.5 px-3">Nama Akun</th>
                                    <th scope="col" class="py-2.5 pl-3 pr-5 text-right">Plafon Lama</th>
                                    <th scope="col" class="py-2.5 pl-3 pr-5 text-right">Plafon Baru</th>
                                    <th scope="col" class="py-2.5 px-3 text-center">Perubahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-md-outline-variant/65">
                                @foreach ($importDiff as $item)
                                    <tr class="hover:bg-md-surface-container-low/55">
                                        <td class="py-2.5 px-3 font-mono font-bold text-md-primary whitespace-nowrap">{{ $item['kode'] }}</td>
                                        <td class="py-2.5 px-3 text-md-on-surface">{{ $item['nama'] }}</td>
                                        <td class="py-2.5 pl-3 pr-5 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap">
                                            Rp {{ number_format($item['old_plafon'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 pl-3 pr-5 text-right font-mono tabular-nums font-bold text-md-on-surface whitespace-nowrap">
                                            Rp {{ number_format($item['new_plafon'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            @if ($item['direction'] === 'up')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container tabular-nums">
                                                    &uarr; {{ $item['change_pct'] }}%
                                                </span>
                                            @elseif ($item['direction'] === 'down')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-error-container text-md-on-error-container tabular-nums">
                                                    &darr; {{ $item['change_pct'] }}%
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant">
                                                    = Tetap
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @php
                        $targetYear = \App\Models\TahunAnggaran::find($tahun_anggaran_id);
                    @endphp
                    @if ($targetYear?->status === 'aktif')
                        <div>
                            <label for="importRevisionNote" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Catatan / Keterangan Revisi <span class="text-md-on-warning-container font-normal">(Wajib untuk tahun aktif)</span> *
                            </label>
                            <input
                                type="text"
                                id="importRevisionNote"
                                wire:model="importRevisionNote"
                                placeholder="Alasan perubahan alokasi melalui import Excel..."
                                @error('importRevisionNote') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs px-3 py-2 bg-md-surface-container-lowest text-md-on-surface"
                            />
                            @error('importRevisionNote')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 border-t border-md-outline-variant/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0 bg-md-surface-container-low">
                    <span class="text-xs font-medium text-md-on-surface-variant tabular-nums">
                        Total {{ count($importDiff) }} akun akan diperbarui.
                    </span>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            wire:click="$set('showDiffModal', false)"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="applyImport"
                            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Terapkan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
