@php
    $divisiCount = $units->count();
    $unitCount = $allUnits->where('tipe', 'unit')->count();
    $activeCount = $allUnits->where('is_active', true)->count();
@endphp

<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Master Divisi & Unit
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Divisi</dt>
                    <dd class="font-mono font-semibold text-md-primary tabular-nums">{{ $divisiCount }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Unit kerja</dt>
                    <dd class="font-mono font-semibold text-md-on-surface tabular-nums">{{ $unitCount }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Aktif</dt>
                    <dd class="font-mono font-semibold text-md-tertiary tabular-nums">{{ $activeCount }}</dd>
                </div>
            </dl>
        </div>

        <div class="shrink-0">
            <button
                type="button"
                wire:click="openCreateModal()"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Divisi Induk</span>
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

    {{-- Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="moveUp,moveDown,toggleActive,save" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui struktur divisi dan unit...
        </div>

        {{-- VIEW 1: TAMPILAN MOBILE (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @foreach ($allUnits as $u)
                @php
                    $activeUsers = $u->users->where('is_active', true);
                    $leader = $u->tipe === 'divisi'
                        ? $activeUsers->first(fn ($usr) => ($usr->leveling?->urutan ?? 0) >= 3)
                        : $activeUsers->first(fn ($usr) => ($usr->leveling?->urutan ?? 0) === 2);
                    $supervisorCount = $activeUsers->filter(fn ($usr) => ($usr->leveling?->urutan ?? 0) === 1 && ! $usr->isAdmin())->count();
                @endphp
                <li
                    wire:key="unit-mobile-{{ $u->id }}"
                    class="p-4 space-y-3 {{ $u->tipe === 'divisi' ? 'bg-md-primary-container/20' : 'pl-6 bg-md-surface-container-lowest' }} {{ ! $u->is_active ? 'opacity-60' : '' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-semibold text-md-on-surface-variant tabular-nums">
                                    #{{ $u->urutan > 0 ? $u->urutan : '-' }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-xs font-bold {{ $u->tipe === 'divisi' ? 'bg-md-primary text-md-on-primary' : 'bg-md-secondary-container text-md-on-secondary-container' }}">
                                    {{ $u->kode }}
                                </span>
                                <span class="text-[11px] font-medium text-md-on-surface-variant">
                                    {{ $u->tipe === 'divisi' ? 'Divisi (Induk)' : 'Unit (Anak)' }}
                                </span>
                                <span class="inline-flex items-center gap-1 text-[11px] font-medium {{ $u->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $u->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <h2 class="text-sm font-bold text-md-on-surface leading-snug break-words">
                                {{ $u->nama }}
                            </h2>

                            @if ($u->parent)
                                <p class="text-xs text-md-on-surface-variant">
                                    Divisi Induk: {{ $u->parent->nama }} ({{ $u->parent->kode }})
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                wire:click="moveUp({{ $u->id }})"
                                class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg border border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-primary transition-colors cursor-pointer"
                                title="Naikkan urutan"
                                aria-label="Naikkan urutan {{ $u->nama }}"
                            >
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                wire:click="moveDown({{ $u->id }})"
                                class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg border border-md-outline-variant bg-md-surface-container-lowest text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-primary transition-colors cursor-pointer"
                                title="Turunkan urutan"
                                aria-label="Turunkan urutan {{ $u->nama }}"
                            >
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-md-outline-variant/60 pt-2.5 text-xs">
                        <div class="min-w-0">
                            <dt class="text-[11px] text-md-on-surface-variant">
                                {{ $u->tipe === 'divisi' ? 'Kepala Divisi' : 'Manajer Unit' }}
                            </dt>
                            <dd class="font-semibold text-md-on-surface mt-0.5 truncate">
                                {{ $leader?->name ?? 'Belum ditetapkan' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] text-md-on-surface-variant">Personel</dt>
                            <dd class="font-semibold text-md-on-surface mt-0.5 tabular-nums">
                                {{ $u->users->count() }} User
                                @if ($supervisorCount > 0)
                                    <span class="text-[11px] font-normal text-md-on-surface-variant">({{ $supervisorCount }} Spv)</span>
                                @endif
                            </dd>
                        </div>
                        <div class="col-span-2 min-w-0">
                            <dt class="text-[11px] text-md-on-surface-variant">Sumber Dana Default</dt>
                            <dd class="font-medium text-md-on-surface mt-0.5">
                                {{ $u->sumberDanaDefault?->nama ?? 'Fleksibel (Sesuai Pengajuan)' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex items-center justify-between gap-2 flex-wrap border-t border-md-outline-variant/60 pt-2.5">
                        @if (auth()->user()?->role === 'admin')
                            <a
                                href="{{ route('master.users', ['unitFilter' => $u->id]) }}"
                                wire:navigate
                                class="hallmark-control min-h-[44px] inline-flex items-center px-3 py-2 rounded-lg text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors whitespace-nowrap"
                            >
                                Lihat Tim &rarr;
                            </a>
                        @else
                            <span></span>
                        @endif

                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if ($u->tipe === 'divisi')
                                <button
                                    type="button"
                                    wire:click="openCreateModal({{ $u->id }})"
                                    class="hallmark-control min-h-[44px] px-3 py-2 rounded-lg text-xs font-semibold text-md-primary bg-md-primary-container/70 hover:bg-md-primary-container transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    + Unit
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="openEditModal({{ $u->id }})"
                                class="hallmark-control min-h-[44px] px-3 py-2 rounded-lg text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                Edit
                            </button>

                            <button
                                type="button"
                                wire:click="toggleActive({{ $u->id }})"
                                class="hallmark-control min-h-[44px] px-3 py-2 rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $u->is_active ? 'text-md-on-warning-container hover:bg-md-warning-container' : 'text-md-on-tertiary-container hover:bg-md-tertiary-container' }}"
                            >
                                {{ $u->is_active ? 'Nonaktif' : 'Aktif' }}
                            </button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- VIEW 2: TAMPILAN DESKTOP (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-4 pr-2 text-center w-[9%]">Urutan</th>
                        <th scope="col" class="py-3 px-3 w-[15%]">Kode</th>
                        <th scope="col" class="py-3 px-3 w-[21%]">Nama Divisi / Unit</th>
                        <th scope="col" class="py-3 px-3 w-[24%]">Pimpinan & Struktur Tim</th>
                        <th scope="col" class="py-3 px-3 w-[12%]">Sumber Dana Default</th>
                        <th scope="col" class="py-3 px-3 w-[8%]">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-4 text-right w-[11%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @foreach ($units as $divIndex => $divisi)
                        @php
                            $divKadiv = $divisi->users->where('is_active', true)->first(fn ($usr) => ($usr->leveling?->urutan ?? 0) >= 3);
                            $divTotalUsers = $divisi->users->count() + $divisi->children->sum(fn ($c) => $c->users->count());
                        @endphp
                        {{-- Row Induk (Divisi) --}}
                        <tr wire:key="divisi-desktop-{{ $divisi->id }}" class="bg-md-primary-container/25 hover:bg-md-primary-container/40 transition-colors {{ ! $divisi->is_active ? 'opacity-55' : '' }}">
                            <td class="py-3 pl-4 pr-2 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-0.5">
                                    <span class="font-mono font-bold text-md-primary tabular-nums w-5 text-center">
                                        {{ $divisi->urutan > 0 ? $divisi->urutan : '-' }}
                                    </span>
                                    <button
                                        type="button"
                                        wire:click="moveUp({{ $divisi->id }})"
                                        @disabled($loop->first)
                                        class="hallmark-control p-1 rounded-md text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container-lowest transition-colors cursor-pointer"
                                        title="Naikkan urutan divisi"
                                        aria-label="Naikkan urutan {{ $divisi->nama }}"
                                    >
                                        <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="moveDown({{ $divisi->id }})"
                                        @disabled($loop->last)
                                        class="hallmark-control p-1 rounded-md text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container-lowest transition-colors cursor-pointer"
                                        title="Turunkan urutan divisi"
                                        aria-label="Turunkan urutan {{ $divisi->nama }}"
                                    >
                                        <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3 px-3 font-mono font-bold whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-md-primary text-md-on-primary text-[11px]">
                                    {{ $divisi->kode }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-bold text-md-primary truncate">{{ $divisi->nama }}</span>
                                    <span class="shrink-0 rounded-sm bg-md-primary-container px-1.5 py-0.5 text-[10px] font-semibold text-md-on-primary-container">
                                        Divisi
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-md-on-surface truncate">
                                            {{ $divKadiv?->name ?? 'Kepala Divisi belum diatur' }}
                                        </p>
                                        <p class="text-[11px] text-md-on-surface-variant tabular-nums">
                                            {{ $divisi->children->count() }} Unit · {{ $divTotalUsers }} Personel total
                                        </p>
                                    </div>
                                    @if (auth()->user()?->role === 'admin')
                                        <a
                                            href="{{ route('master.users', ['unitFilter' => $divisi->id]) }}"
                                            wire:navigate
                                            class="hallmark-control px-2.5 py-1 rounded-lg text-[11px] font-semibold text-md-primary bg-md-surface-container-lowest hover:bg-md-primary-container border border-md-outline-variant transition-colors shrink-0 whitespace-nowrap"
                                        >
                                            Lihat Tim &rarr;
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-3 text-md-on-surface-variant">
                                {{ $divisi->sumberDanaDefault?->nama ?? 'Sesuai Pengajuan' }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $divisi->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $divisi->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                    {{ $divisi->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1 justify-end">
                                    <button
                                        type="button"
                                        wire:click="openCreateModal({{ $divisi->id }})"
                                        class="hallmark-control p-1.5 rounded-lg text-md-primary hover:bg-md-surface-container-lowest transition-colors cursor-pointer"
                                        title="Tambah Unit Anak"
                                        aria-label="Tambah Unit Anak di {{ $divisi->nama }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $divisi->id }})"
                                        class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container-lowest transition-colors cursor-pointer"
                                        title="Edit Divisi"
                                        aria-label="Edit {{ $divisi->nama }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $divisi->id }})"
                                        class="hallmark-control p-1.5 rounded-lg transition-colors cursor-pointer {{ $divisi->is_active ? 'text-md-warning hover:bg-md-warning-container' : 'text-md-tertiary hover:bg-md-tertiary-container' }}"
                                        title="{{ $divisi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                        aria-label="{{ $divisi->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $divisi->nama }}"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Rows Anak (Unit) --}}
                        @foreach ($divisi->children as $unit)
                            @php
                                $activeUnitUsers = $unit->users->where('is_active', true);
                                $unitManager = $activeUnitUsers->first(fn ($usr) => ($usr->leveling?->urutan ?? 0) === 2);
                                $unitSpvCount = $activeUnitUsers->filter(fn ($usr) => ($usr->leveling?->urutan ?? 0) === 1 && ! $usr->isAdmin())->count();
                                $unitStaffCount = $activeUnitUsers->filter(fn ($usr) => ($usr->leveling?->urutan ?? 0) === 0)->count();
                            @endphp
                            <tr wire:key="unit-desktop-{{ $unit->id }}" class="hover:bg-md-surface-container-low/55 transition-colors {{ ! $unit->is_active ? 'opacity-55' : '' }}">
                                <td class="py-3 pl-4 pr-2 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-0.5">
                                        <span class="font-mono text-md-on-surface-variant tabular-nums w-5 text-center">
                                            {{ $unit->urutan > 0 ? $unit->urutan : '-' }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="moveUp({{ $unit->id }})"
                                            @disabled($loop->first)
                                            class="hallmark-control p-1 rounded-md text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                            title="Naikkan urutan unit"
                                            aria-label="Naikkan urutan {{ $unit->nama }}"
                                        >
                                            <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="moveDown({{ $unit->id }})"
                                            @disabled($loop->last)
                                            class="hallmark-control p-1 rounded-md text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                            title="Turunkan urutan unit"
                                            aria-label="Turunkan urutan {{ $unit->nama }}"
                                        >
                                            <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3 pl-6 pr-3 font-mono whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span aria-hidden="true" class="text-md-outline-variant">└</span>
                                        <span class="px-2 py-0.5 rounded-md bg-md-secondary-container text-md-on-secondary-container text-[11px] font-semibold">
                                            {{ $unit->kode }}
                                        </span>
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-medium text-md-on-surface truncate">{{ $unit->nama }}</span>
                                        <span class="shrink-0 rounded-sm bg-md-surface-container px-1.5 py-0.5 text-[10px] font-medium text-md-on-surface-variant">
                                            Unit
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-medium text-md-on-surface truncate">
                                                {{ $unitManager?->name ?? 'Manajer belum diatur' }}
                                            </p>
                                            <p class="text-[11px] text-md-on-surface-variant tabular-nums">
                                                {{ $unit->users->count() }} User
                                                @if ($unitSpvCount > 0)
                                                    · {{ $unitSpvCount }} Supervisor
                                                @endif
                                                @if ($unitStaffCount > 0)
                                                    · {{ $unitStaffCount }} Staf
                                                @endif
                                            </p>
                                        </div>
                                        @if (auth()->user()?->role === 'admin')
                                            <a
                                                href="{{ route('master.users', ['unitFilter' => $unit->id]) }}"
                                                wire:navigate
                                                class="hallmark-control px-2.5 py-1 rounded-lg text-[11px] font-semibold text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors shrink-0 whitespace-nowrap"
                                            >
                                                Lihat Tim &rarr;
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-md-on-surface-variant">
                                    {{ $unit->sumberDanaDefault?->nama ?? 'Sesuai Pengajuan' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $unit->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $unit->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                        {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1 justify-end">
                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $unit->id }})"
                                            class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                            title="Edit Unit"
                                            aria-label="Edit {{ $unit->nama }}"
                                        >
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $unit->id }})"
                                            class="hallmark-control p-1.5 rounded-lg transition-colors cursor-pointer {{ $unit->is_active ? 'text-md-warning hover:bg-md-warning-container' : 'text-md-tertiary hover:bg-md-tertiary-container' }}"
                                            title="{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                            aria-label="{{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $unit->nama }}"
                                        >
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT DIVISI & UNIT --}}
    @if ($showModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-unit-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-md w-full overflow-hidden"
                @click.outside="$wire.set('showModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3">
                    <h2 id="modal-unit-title" class="text-base font-bold text-md-primary">
                        {{ $editingId ? 'Edit Divisi / Unit' : ($form_parent_id ? 'Tambah Unit Anak' : 'Tambah Divisi Induk') }}
                    </h2>
                    <button
                        type="button"
                        wire:click="$set('showModal', false)"
                        aria-label="Tutup dialog"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="save" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    {{-- Tipe & Urutan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="form_tipe" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Tipe Organisasi *
                            </label>
                            <select
                                id="form_tipe"
                                wire:model.live="form_tipe"
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            >
                                <option value="divisi">Divisi (Tingkat Induk)</option>
                                <option value="unit">Unit (Tingkat Anak di bawah Divisi)</option>
                            </select>
                        </div>

                        <div class="sm:col-span-1">
                            <label for="form_urutan" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Urutan *
                            </label>
                            <input
                                type="number"
                                id="form_urutan"
                                wire:model="form_urutan"
                                min="0"
                                max="9999"
                                @error('form_urutan') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs font-mono tabular-nums text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_urutan')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Parent Divisi (jika unit anak) --}}
                    @if ($form_tipe === 'unit')
                        <div>
                            <label for="form_parent_id" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Divisi Induk *
                            </label>
                            <select
                                id="form_parent_id"
                                wire:model.live="form_parent_id"
                                @error('form_parent_id') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            >
                                <option value="">Pilih Divisi Induk...</option>
                                @foreach ($parentChoices as $p)
                                    <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                                @endforeach
                            </select>
                            @error('form_parent_id')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Kode & Nama --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label for="form_kode" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Kode *
                            </label>
                            <input
                                type="text"
                                id="form_kode"
                                wire:model="form_kode"
                                placeholder="DIV-SEK / UNT-SEK-HUM"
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
                                Nama Divisi/Unit *
                            </label>
                            <input
                                type="text"
                                id="form_nama"
                                wire:model="form_nama"
                                placeholder="Contoh: Unit Humas, GA, dan IT"
                                @error('form_nama') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_nama')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Sumber Dana Default --}}
                    <div>
                        <label for="form_sumber_dana_default_id" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Sumber Dana Default
                        </label>
                        <select
                            id="form_sumber_dana_default_id"
                            wire:model="form_sumber_dana_default_id"
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                        >
                            <option value="">Fleksibel (Sesuai Pengajuan)</option>
                            @foreach ($sumberDanaList as $sd)
                                <option value="{{ $sd->id }}">{{ $sd->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Modal Footer --}}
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
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
