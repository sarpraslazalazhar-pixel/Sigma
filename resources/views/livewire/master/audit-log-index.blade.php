@php
    $resolveActionTone = static function (string $action): array {
        $act = strtolower($action);
        if (str_contains($act, 'create') || str_contains($act, 'sahkan') || str_contains($act, 'tambah') || str_contains($act, 'aktif')) {
            return [
                'dot' => 'bg-md-tertiary',
                'text' => 'text-md-on-tertiary-container',
                'bg' => 'bg-md-tertiary-container',
            ];
        }
        if (str_contains($act, 'update') || str_contains($act, 'ubah') || str_contains($act, 'edit')) {
            return [
                'dot' => 'bg-md-primary',
                'text' => 'text-md-on-primary-container',
                'bg' => 'bg-md-primary-container',
            ];
        }
        if (str_contains($act, 'hapus') || str_contains($act, 'delete') || str_contains($act, 'nonaktif') || str_contains($act, 'batal') || str_contains($act, 'tutup')) {
            return [
                'dot' => 'bg-md-warning',
                'text' => 'text-md-on-warning-container',
                'bg' => 'bg-md-warning-container',
            ];
        }

        return [
            'dot' => 'bg-md-outline',
            'text' => 'text-md-on-surface-variant',
            'bg' => 'bg-md-surface-container',
        ];
    };
    $hasActiveFilters = $search !== '' || $actionFilter !== '' || $userFilter !== '' || $dateFrom !== '' || $dateTo !== '';
@endphp

<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Jejak Audit (Audit Trail)
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Total catatan</dt>
                    <dd class="font-mono font-semibold text-md-primary tabular-nums">{{ number_format($logs->total(), 0, ',', '.') }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="inline-flex items-center gap-1.5">
                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                    <dt>Append-Only Immutable Log</dt>
                </div>
            </dl>
        </div>

        @if ($hasActiveFilters)
            <button
                type="button"
                wire:click="resetFilters"
                class="hallmark-control min-h-[44px] self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-primary hover:bg-md-surface-container-low transition-colors cursor-pointer whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Reset Semua Filter</span>
            </button>
        @endif
    </header>

    {{-- Filter Strip --}}
    <section aria-label="Filter Jejak Audit" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            {{-- Search Box --}}
            <div class="lg:col-span-4">
                <label for="filter-search" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Pencarian
                </label>
                <div class="relative">
                    <input
                        type="search"
                        id="filter-search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari aksi atau jenis entitas..."
                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface pl-9 pr-3 py-2 bg-md-surface-container-lowest"
                    />
                    <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            {{-- Action Type Filter --}}
            <div class="lg:col-span-2">
                <label for="filter-action" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Tipe Aksi
                </label>
                <select
                    id="filter-action"
                    wire:model.live="actionFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Aksi</option>
                    <option value="create">Create (Tambah)</option>
                    <option value="update">Update (Ubah)</option>
                    <option value="sahkan">Sahkan</option>
                    <option value="toggle">Toggle / Status</option>
                    <option value="activated">Aktivasi</option>
                    <option value="closed">Tutup</option>
                    <option value="delete">Hapus</option>
                </select>
            </div>

            {{-- Actor / User Filter --}}
            <div class="lg:col-span-2">
                <label for="filter-user" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Pengguna / Aktor
                </label>
                <select
                    id="filter-user"
                    wire:model.live="userFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->username }})</option>
                    @endforeach
                </select>
            </div>

            {{-- Date From --}}
            <div class="lg:col-span-2">
                <label for="filter-date-from" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Dari Tanggal
                </label>
                <input
                    type="date"
                    id="filter-date-from"
                    wire:model.live="dateFrom"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                />
            </div>

            {{-- Date To --}}
            <div class="lg:col-span-2">
                <label for="filter-date-to" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                    Sampai Tanggal
                </label>
                <input
                    type="date"
                    id="filter-date-to"
                    wire:model.live="dateTo"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                />
            </div>
        </div>
    </section>

    {{-- Main Audit Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="search,actionFilter,userFilter,dateFrom,dateTo,resetFilters" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui catatan jejak audit...
        </div>

        {{-- VIEW 1: TAMPILAN MOBILE (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @forelse ($logs as $log)
                @php $tone = $resolveActionTone($log->action); @endphp
                <li wire:key="audit-mobile-{{ $log->id }}" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-md-primary text-md-on-primary flex items-center justify-center text-xs font-bold shrink-0">
                                {{ strtoupper(substr($log->user?->name ?? ($log->on_behalf_of ?? 'S'), 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-md-on-surface truncate">
                                    {{ $log->user?->name ?? 'Sistem' }}
                                </p>
                                @if ($log->on_behalf_of)
                                    <p class="text-[11px] text-md-on-surface-variant truncate">
                                        a.n. {{ $log->on_behalf_of }}
                                    </p>
                                @else
                                    <p class="text-[11px] text-md-on-surface-variant font-mono truncate">
                                        {{ $log->user?->username ?? 'system' }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 font-mono text-[10px] font-semibold {{ $tone['bg'] }} {{ $tone['text'] }} shrink-0">
                            <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $tone['dot'] }}"></span>
                            {{ $log->action }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1.5 border-t border-md-outline-variant/60 pt-2.5 text-xs">
                        <div class="min-w-0">
                            <dt class="text-[11px] text-md-on-surface-variant">Entitas</dt>
                            <dd class="font-medium text-md-on-surface truncate" title="{{ $log->entity_type }}">
                                {{ class_basename($log->entity_type) }}{{ $log->entity_id ? ' #' . $log->entity_id : '' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] text-md-on-surface-variant">Waktu</dt>
                            <dd class="tabular-nums font-medium text-md-on-surface">
                                {{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '-' }}
                            </dd>
                        </div>
                        @if ($log->ip)
                            <div class="col-span-2 min-w-0">
                                <dt class="text-[11px] text-md-on-surface-variant">IP Address</dt>
                                <dd class="font-mono text-[11px] text-md-on-surface-variant">{{ $log->ip }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="pt-1">
                        <button
                            type="button"
                            wire:click="openDiff({{ $log->id }})"
                            class="hallmark-control min-h-[44px] w-full px-4 py-2 rounded-xl border border-md-outline-variant bg-md-surface-container-low hover:bg-md-primary-container text-md-primary text-xs font-semibold transition-colors flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Lihat Detail</span>
                        </button>
                    </div>
                </li>
            @empty
                <li class="px-6 py-10 text-center text-md-on-surface-variant text-xs">
                    Tidak ada catatan audit yang cocok dengan filter.
                </li>
            @endforelse
        </ul>

        {{-- VIEW 2: TAMPILAN DESKTOP (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[15%]">Waktu & Tanggal</th>
                        <th scope="col" class="py-3 px-3 w-[20%]">Aktor / Pengguna</th>
                        <th scope="col" class="py-3 px-3 w-[21%]">Aksi</th>
                        <th scope="col" class="py-3 px-3 w-[17%]">Entitas & ID</th>
                        <th scope="col" class="py-3 px-3 w-[14%]">IP / User Agent</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[13%]">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @forelse ($logs as $log)
                        @php $tone = $resolveActionTone($log->action); @endphp
                        <tr wire:key="audit-desktop-{{ $log->id }}" class="hover:bg-md-surface-container-low/55 transition-colors">
                            <td class="py-3 pl-5 pr-3 whitespace-nowrap">
                                <span class="font-medium text-md-on-surface block tabular-nums">
                                    {{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('d M Y') : '-' }}
                                </span>
                                <span class="text-[11px] text-md-on-surface-variant block tabular-nums">
                                    {{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB' : '' }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-md-primary text-md-on-primary flex items-center justify-center text-[11px] font-bold shrink-0">
                                        {{ strtoupper(substr($log->user?->name ?? ($log->on_behalf_of ?? 'S'), 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-md-on-surface truncate">
                                            {{ $log->user?->name ?? 'Sistem' }}
                                        </p>
                                        @if ($log->on_behalf_of)
                                            <p class="text-[11px] text-md-on-surface-variant truncate">
                                                a.n. {{ $log->on_behalf_of }}
                                            </p>
                                        @else
                                            <p class="text-[11px] text-md-on-surface-variant font-mono truncate">
                                                {{ $log->user?->username ?? '-' }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 font-mono text-[11px] font-semibold {{ $tone['bg'] }} {{ $tone['text'] }} max-w-full truncate">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 shrink-0 rounded-full {{ $tone['dot'] }}"></span>
                                    <span class="truncate">{{ $log->action }}</span>
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="text-md-on-surface font-medium truncate" title="{{ $log->entity_type }}">
                                    {{ class_basename($log->entity_type) }}
                                </div>
                                <div class="text-[11px] text-md-on-surface-variant font-mono tabular-nums">
                                    {{ $log->entity_id ? 'ID: ' . $log->entity_id : 'ID: -' }}
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-mono text-md-on-surface text-[11px] block truncate">
                                    {{ $log->ip ?? '-' }}
                                </span>
                                <span class="text-[10px] text-md-on-surface-variant truncate block" title="{{ $log->user_agent }}">
                                    {{ Str::limit($log->user_agent ?? '-', 28) }}
                                </span>
                            </td>
                            <td class="py-3 pl-3 pr-5 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="openDiff({{ $log->id }})"
                                    class="hallmark-control min-h-[38px] px-3 py-1.5 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-primary-container text-md-primary text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Lihat Rincian</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-md-on-surface-variant text-xs">
                                Tidak ada catatan audit yang cocok dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($logs->hasPages())
        <div class="pt-1">
            {{ $logs->links() }}
        </div>
    @endif

    {{-- MODAL RINCIAN PERUBAHAN (DIFF MODAL) --}}
    @if ($showDiffModal && $selectedLog)
        @php $selectedTone = $resolveActionTone($selectedLog->action); @endphp
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-audit-diff-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden"
                @click.outside="$wire.closeDiffModal()"
            >
                {{-- Modal Header --}}
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3 shrink-0 bg-md-surface-container-low/70">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="modal-audit-diff-title" class="text-base font-bold text-md-primary">
                                Rincian Jejak Audit #{{ $selectedLog->id }}
                            </h2>
                            <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 font-mono text-[11px] font-semibold {{ $selectedTone['bg'] }} {{ $selectedTone['text'] }}">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $selectedTone['dot'] }}"></span>
                                {{ $selectedLog->action }}
                            </span>
                        </div>
                        <p class="text-xs text-md-on-surface-variant mt-0.5 tabular-nums">
                            {{ $selectedLog->created_at ? $selectedLog->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-' }}
                            · Aktor: {{ $selectedLog->user?->name ?? 'Sistem' }}
                            {{ $selectedLog->on_behalf_of ? '(a.n. ' . $selectedLog->on_behalf_of . ')' : '' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeDiffModal"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer shrink-0"
                        aria-label="Tutup modal"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body (Scrollable) --}}
                <div class="p-6 overflow-y-auto space-y-5 flex-1">
                    {{-- Metadata Strip --}}
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-xl bg-md-surface-container-low p-3.5 text-xs">
                        <div>
                            <dt class="text-md-on-surface-variant text-[11px]">Entitas</dt>
                            <dd class="font-semibold text-md-on-surface break-words mt-0.5">
                                {{ class_basename($selectedLog->entity_type) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-md-on-surface-variant text-[11px]">ID Entitas</dt>
                            <dd class="font-mono font-semibold text-md-on-surface tabular-nums mt-0.5">
                                {{ $selectedLog->entity_id ?? '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-md-on-surface-variant text-[11px]">IP Address</dt>
                            <dd class="font-mono text-md-on-surface mt-0.5">
                                {{ $selectedLog->ip ?? '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-md-on-surface-variant text-[11px]">User Agent</dt>
                            <dd class="text-md-on-surface-variant truncate text-[11px] mt-0.5" title="{{ $selectedLog->user_agent }}">
                                {{ Str::limit($selectedLog->user_agent ?? '-', 24) }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Perbandingan Nilai (Key-Value Diff) --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-xs font-semibold text-md-primary">
                                Perbandingan Data Sebelum vs Sesudah
                            </h3>
                            <span class="text-[11px] text-md-on-surface-variant tabular-nums">
                                {{ count($diffRows) }} atribut terdeteksi
                            </span>
                        </div>

                        @if (count($diffRows) > 0)
                            <div class="border border-md-outline-variant rounded-xl overflow-hidden overflow-x-auto">
                                <table class="w-full border-collapse text-left text-xs">
                                    <thead class="bg-md-surface-container-low/70 border-b border-md-outline-variant text-md-on-surface-variant font-medium">
                                        <tr>
                                            <th scope="col" class="py-2.5 px-3 w-1/4">Atribut / Kolom</th>
                                            <th scope="col" class="py-2.5 px-3 w-1/3">Sebelum (Before)</th>
                                            <th scope="col" class="py-2.5 px-3 w-1/3">Sesudah (After)</th>
                                            <th scope="col" class="py-2.5 px-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-md-outline-variant/65 font-mono text-[11px]">
                                        @foreach ($diffRows as $row)
                                            <tr class="{{ $row['status'] === 'modified' ? 'bg-md-warning-container/40' : ($row['status'] === 'added' ? 'bg-md-tertiary-container/40' : ($row['status'] === 'removed' ? 'bg-md-error-container/40' : '')) }}">
                                                <td class="py-2.5 px-3 font-sans font-semibold text-md-on-surface">
                                                    {{ $row['key'] }}
                                                </td>
                                                <td class="py-2.5 px-3 text-md-on-surface-variant break-all">
                                                    @if ($row['old'] === null)
                                                        <span class="italic text-md-on-surface-variant font-sans">null</span>
                                                    @elseif (is_bool($row['old']))
                                                        <span class="font-bold">{{ $row['old'] ? 'true' : 'false' }}</span>
                                                    @elseif (is_array($row['old']))
                                                        <span class="text-md-on-surface">{{ json_encode($row['old'], JSON_UNESCAPED_SLASHES) }}</span>
                                                    @else
                                                        <span>{{ (string) $row['old'] }}</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-3 text-md-on-surface font-medium break-all">
                                                    @if ($row['new'] === null)
                                                        <span class="italic text-md-on-surface-variant font-sans">null</span>
                                                    @elseif (is_bool($row['new']))
                                                        <span class="font-bold">{{ $row['new'] ? 'true' : 'false' }}</span>
                                                    @elseif (is_array($row['new']))
                                                        <span class="text-md-on-surface">{{ json_encode($row['new'], JSON_UNESCAPED_SLASHES) }}</span>
                                                    @else
                                                        <span>{{ (string) $row['new'] }}</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-3 text-center font-sans whitespace-nowrap">
                                                    @if ($row['status'] === 'modified')
                                                        <span class="inline-flex px-1.5 py-0.5 rounded-sm text-[10px] font-semibold bg-md-warning-container text-md-on-warning-container">
                                                            Berubah
                                                        </span>
                                                    @elseif ($row['status'] === 'added')
                                                        <span class="inline-flex px-1.5 py-0.5 rounded-sm text-[10px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container">
                                                            Baru
                                                        </span>
                                                    @elseif ($row['status'] === 'removed')
                                                        <span class="inline-flex px-1.5 py-0.5 rounded-sm text-[10px] font-semibold bg-md-error-container text-md-on-error-container">
                                                            Dihapus
                                                        </span>
                                                    @else
                                                        <span class="inline-flex px-1.5 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant">
                                                            Sama
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="p-4 rounded-xl bg-md-surface-container-low text-center text-md-on-surface-variant text-xs">
                                Tidak ada data atribut before atau after yang tercatat pada log ini.
                            </div>
                        @endif
                    </div>

                    {{-- Formatted JSON Detail --}}
                    <div class="space-y-3 pt-1">
                        <h3 class="text-xs font-semibold text-md-primary">
                            Payload JSON Terformat (Raw)
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <p class="text-[11px] font-medium text-md-on-surface-variant mb-1">
                                    Sebelum (Before)
                                </p>
                                <pre class="bg-md-surface-container-low text-md-on-surface rounded-xl p-3 text-[11px] font-mono overflow-x-auto max-h-48 border border-md-outline-variant leading-relaxed">{{ json_encode($selectedLog->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' }}</pre>
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-md-on-surface-variant mb-1">
                                    Sesudah (After)
                                </p>
                                <pre class="bg-md-surface-container-low text-md-on-surface rounded-xl p-3 text-[11px] font-mono overflow-x-auto max-h-48 border border-md-outline-variant leading-relaxed">{{ json_encode($selectedLog->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' }}</pre>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-3.5 border-t border-md-outline-variant/80 bg-md-surface-container-low/70 flex items-center justify-end shrink-0">
                    <button
                        type="button"
                        wire:click="closeDiffModal"
                        class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
