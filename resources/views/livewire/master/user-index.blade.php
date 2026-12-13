@php
    $activeUsersCount = $users->where('is_active', true)->count();
    $inactiveUsersCount = $users->where('is_active', false)->count();
@endphp

<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Manajemen Pengguna & Leveling
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Ditampilkan</dt>
                    <dd class="font-mono font-semibold text-md-primary tabular-nums">{{ $users->count() }} personel</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Aktif</dt>
                    <dd class="font-mono font-semibold text-md-tertiary tabular-nums">{{ $activeUsersCount }}</dd>
                </div>
                @if ($inactiveUsersCount > 0)
                    <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                    <div class="flex items-baseline gap-1.5">
                        <dt>Nonaktif</dt>
                        <dd class="font-mono font-semibold text-md-error tabular-nums">{{ $inactiveUsersCount }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="shrink-0">
            <button
                type="button"
                wire:click="openCreateModal"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Tambah Pengguna</span>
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

    {{-- Filter & View Mode Toolbar --}}
    <section aria-label="Filter Pengguna" class="rounded-2xl bg-md-surface-container-low p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            {{-- Search Input --}}
            <div class="sm:col-span-2 relative">
                <label for="user-search" class="sr-only">Cari nama, username, email, atau jabatan</label>
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-md-on-surface-variant">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    id="user-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, username, email, jabatan..."
                    class="hallmark-field block w-full min-h-[44px] pl-9 pr-3 py-2 rounded-xl text-xs text-md-on-surface bg-md-surface-container-lowest"
                />
            </div>

            {{-- Divisi / Unit Filter --}}
            <div>
                <x-searchable-select
                    wire:model.live="unitFilter"
                    :options="$units"
                    placeholder="Semua Divisi / Unit"
                    null-label="Semua Divisi / Unit"
                    search-placeholder="Cari divisi atau unit..."
                />
            </div>

            {{-- Leveling Filter --}}
            <div>
                <label for="user-leveling-filter" class="sr-only">Filter Leveling</label>
                <select
                    id="user-leveling-filter"
                    wire:model.live="levelingFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Leveling</option>
                    @foreach ($levelings as $lvl)
                        <option value="{{ $lvl->id }}">L{{ $lvl->urutan }} : {{ $lvl->nama }}</option>
                    @endforeach
                    <option value="none">Staf (Tanpa Leveling)</option>
                </select>
            </div>

            {{-- Role Filter --}}
            <div>
                <label for="user-role-filter" class="sr-only">Filter Role</label>
                <select
                    id="user-role-filter"
                    wire:model.live="roleFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Role</option>
                    <option value="admin">Admin IT</option>
                    <option value="unit">Pengguna Unit</option>
                    <option value="keuangan">Keuangan</option>
                    <option value="viewer">Viewer</option>
                </select>
            </div>

            {{-- Status Filter --}}
            <div>
                <label for="user-status-filter" class="sr-only">Filter Status</label>
                <select
                    id="user-status-filter"
                    wire:model.live="statusFilter"
                    class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                >
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>

        {{-- View Mode Switcher & Ordering Info --}}
        <div class="pt-3 border-t border-md-outline-variant/65 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 text-xs">
            <p class="text-md-on-surface-variant tabular-nums">
                Menampilkan <strong class="text-md-on-surface">{{ $users->count() }}</strong> personel
                @if ($viewMode === 'hierarchy')
                    · diurutkan berdasarkan struktur Divisi &rarr; Unit &rarr; Atasan & Tim
                @else
                    · diurutkan alfabetis A-Z
                @endif
            </p>

            <div class="inline-flex items-center p-1 rounded-xl bg-md-surface-container self-start sm:self-auto" role="tablist" aria-label="Urutan tampilan pengguna">
                <button
                    type="button"
                    wire:click="setViewMode('hierarchy')"
                    role="tab"
                    aria-selected="{{ $viewMode === 'hierarchy' ? 'true' : 'false' }}"
                    class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3 py-1 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $viewMode === 'hierarchy' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                >
                    Urut Struktur
                </button>
                <button
                    type="button"
                    wire:click="setViewMode('alphabetical')"
                    role="tab"
                    aria-selected="{{ $viewMode === 'alphabetical' ? 'true' : 'false' }}"
                    class="hallmark-control min-h-[44px] sm:min-h-[36px] px-3 py-1 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $viewMode === 'alphabetical' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                >
                    Alfabetis A-Z
                </button>
            </div>
        </div>
    </section>

    {{-- Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="search,unitFilter,levelingFilter,roleFilter,statusFilter,setViewMode,toggleActive" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui daftar pengguna...
        </div>

        {{-- VIEW 1: TAMPILAN MOBILE (< 1024px) --}}
        <div class="lg:hidden divide-y divide-md-outline-variant/75">
            @if ($viewMode === 'hierarchy' && $userGroups->isNotEmpty())
                @foreach ($userGroups as $group)
                    @if ($group['show_divisi_banner'])
                        <div class="px-4 py-2.5 bg-md-primary-container/55 text-md-on-primary-container flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if ($group['divisi'])
                                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded-sm bg-md-primary text-md-on-primary shrink-0">
                                        {{ $group['divisi']->kode }}
                                    </span>
                                    <span class="text-xs font-bold truncate">{{ $group['divisi']->nama }}</span>
                                @else
                                    <span class="text-xs font-bold truncate">Umum / Belum Ditugaskan</span>
                                @endif
                            </div>
                            <span class="text-[11px] font-semibold text-md-primary shrink-0 tabular-nums">
                                {{ $group['divisi_total'] }} orang
                            </span>
                        </div>
                    @endif

                    @if ($group['unit'] && $group['unit']->tipe === 'unit')
                        <div class="px-4 py-2 bg-md-surface-container-low flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span aria-hidden="true" class="text-md-outline text-xs">└</span>
                                <span class="font-mono text-[10px] font-semibold text-md-primary">{{ $group['unit']->kode }}</span>
                                <span class="text-xs font-semibold text-md-on-surface truncate">{{ $group['unit']->nama }}</span>
                            </div>
                            <span class="text-[11px] font-medium text-md-on-surface-variant shrink-0 tabular-nums">
                                {{ $group['users']->count() }}
                            </span>
                        </div>
                    @endif

                    @foreach ($group['users'] as $user)
                        @php
                            $lvlOrder = (int) ($user->leveling?->urutan ?? 0);
                            $avatarClasses = match (true) {
                                $lvlOrder >= 3 => 'bg-md-primary text-md-on-primary',
                                $lvlOrder === 2 => 'bg-md-secondary text-md-on-secondary',
                                $lvlOrder === 1 && ! $user->isAdmin() => 'bg-md-tertiary text-md-on-tertiary',
                                default => 'bg-md-surface-container-highest text-md-on-surface',
                            };
                            $mobileIndent = match (true) {
                                $user->hierarchyDepth >= 2 => 'pl-8',
                                $user->hierarchyDepth === 1 => 'pl-6',
                                default => 'pl-4',
                            };
                        @endphp
                        <div wire:key="user-mobile-h-{{ $user->id }}" class="py-4 pr-4 {{ $mobileIndent }} space-y-3 {{ ! $user->is_active ? 'opacity-60' : '' }}">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-lg {{ $avatarClasses }} flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="text-sm font-bold text-md-on-surface truncate">
                                            {{ $user->name }}
                                        </h2>
                                        <p class="text-xs text-md-on-surface-variant truncate font-mono">
                                            {{ $user->username }}
                                        </p>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium shrink-0 {{ $user->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $user->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap text-xs">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-sm font-semibold text-[10px] bg-md-primary-container text-md-on-primary-container">
                                    {{ strtoupper($user->role) }}
                                </span>
                                @if ($user->leveling)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm font-medium text-[10px] bg-md-surface-container text-md-on-surface-variant">
                                        L{{ $user->leveling->urutan }} : {{ $user->leveling->nama }}
                                    </span>
                                @endif
                                @if ($user->is_petugas_input)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm font-semibold text-[10px] bg-md-warning-container text-md-on-warning-container">
                                        Petugas Keuangan
                                    </span>
                                @endif
                            </div>

                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-md-outline-variant/60 pt-2.5 text-xs">
                                <div class="min-w-0">
                                    <dt class="text-[11px] text-md-on-surface-variant">Jabatan</dt>
                                    <dd class="font-medium text-md-on-surface truncate mt-0.5">{{ $user->jabatan ?? 'Staf' }}</dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-[11px] text-md-on-surface-variant">Atasan Langsung</dt>
                                    <dd class="font-medium text-md-on-surface truncate mt-0.5">{{ $user->atasan?->name ?? '-' }}</dd>
                                </div>
                                <div class="col-span-2 min-w-0">
                                    <dt class="text-[11px] text-md-on-surface-variant">Email Kedinasan</dt>
                                    <dd class="text-md-on-surface-variant truncate mt-0.5">{{ $user->email }}</dd>
                                </div>
                            </dl>

                            <div class="flex items-center justify-end gap-2 flex-wrap border-t border-md-outline-variant/60 pt-2.5">
                                <button
                                    type="button"
                                    wire:click="openResetPasswordModal({{ $user->id }})"
                                    class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer"
                                >
                                    Reset Password
                                </button>

                                <button
                                    type="button"
                                    wire:click="openEditModal({{ $user->id }})"
                                    class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors cursor-pointer"
                                >
                                    Edit
                                </button>

                                @if ($user->id !== auth()->id())
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $user->id }})"
                                        class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $user->is_active ? 'text-md-on-warning-container hover:bg-md-warning-container' : 'text-md-on-tertiary-container hover:bg-md-tertiary-container' }}"
                                    >
                                        {{ $user->is_active ? 'Nonaktif' : 'Aktifkan' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endforeach
            @else
                @forelse ($users as $user)
                    <div wire:key="user-mobile-a-{{ $user->id }}" class="p-4 space-y-3 {{ ! $user->is_active ? 'opacity-60' : '' }}">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-md-primary text-md-on-primary flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-md-on-surface truncate">{{ $user->name }}</h2>
                                    <p class="text-xs text-md-on-surface-variant truncate font-mono">{{ $user->username }}</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium shrink-0 {{ $user->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $user->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-md-outline-variant/60 pt-2.5 text-xs">
                            <div class="min-w-0">
                                <dt class="text-[11px] text-md-on-surface-variant">Divisi / Unit</dt>
                                <dd class="font-medium text-md-on-surface truncate mt-0.5">
                                    {{ $user->unit ? $user->unit->kode . ' - ' . $user->unit->nama : 'Belum Ditugaskan' }}
                                </dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-[11px] text-md-on-surface-variant">Atasan Langsung</dt>
                                <dd class="font-medium text-md-on-surface truncate mt-0.5">
                                    {{ $user->atasan?->name ?? '-' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="flex items-center justify-end gap-2 flex-wrap border-t border-md-outline-variant/60 pt-2.5">
                            <button type="button" wire:click="openResetPasswordModal({{ $user->id }})" class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer">Reset Password</button>
                            <button type="button" wire:click="openEditModal({{ $user->id }})" class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors cursor-pointer">Edit</button>
                            @if ($user->id !== auth()->id())
                                <button type="button" wire:click="toggleActive({{ $user->id }})" class="hallmark-control min-h-[44px] px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $user->is_active ? 'text-md-on-warning-container hover:bg-md-warning-container' : 'text-md-on-tertiary-container hover:bg-md-tertiary-container' }}">{{ $user->is_active ? 'Nonaktif' : 'Aktifkan' }}</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-md-on-surface-variant text-xs">
                        Tidak ada pengguna yang sesuai dengan kriteria filter.
                    </div>
                @endforelse
            @endif
        </div>

        {{-- VIEW 2: TAMPILAN DESKTOP (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[25%]">Nama & Struktur Tim</th>
                        <th scope="col" class="py-3 px-3 w-[21%]">Jabatan & Atasan</th>
                        <th scope="col" class="py-3 px-3 w-[13%]">Leveling</th>
                        <th scope="col" class="py-3 px-3 w-[8%]">Role</th>
                        <th scope="col" class="py-3 px-3 w-[15%]">Email</th>
                        <th scope="col" class="py-3 px-3 w-[8%]">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[10%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @if ($viewMode === 'hierarchy' && $userGroups->isNotEmpty())
                        @foreach ($userGroups as $group)
                            @if ($group['show_divisi_banner'])
                                <tr class="bg-md-primary-container/35 border-t border-md-outline-variant">
                                    <td colspan="7" class="py-2.5 px-5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                @if ($group['divisi'])
                                                    <span class="px-2 py-0.5 rounded-sm font-mono text-[10px] font-bold bg-md-primary text-md-on-primary shrink-0">
                                                        {{ $group['divisi']->kode }}
                                                    </span>
                                                    <span class="font-bold text-md-primary text-xs truncate">
                                                        {{ $group['divisi']->nama }}
                                                    </span>
                                                @else
                                                    <span class="font-bold text-md-on-surface text-xs">
                                                        Umum / Belum Ditugaskan ke Unit
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] font-semibold text-md-primary tabular-nums shrink-0">
                                                {{ $group['divisi_total'] }} Personel
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @endif

                            @if ($group['unit'] && $group['unit']->tipe === 'unit')
                                <tr class="bg-md-surface-container-low/80">
                                    <td colspan="7" class="py-2 pl-7 pr-5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span aria-hidden="true" class="text-md-outline font-mono">└</span>
                                                <span class="px-1.5 py-0.5 rounded-sm font-mono text-[10px] font-semibold bg-md-surface-container-lowest border border-md-outline-variant text-md-primary shrink-0">
                                                    {{ $group['unit']->kode }}
                                                </span>
                                                <span class="font-semibold text-md-on-surface truncate">
                                                    {{ $group['unit']->nama }}
                                                </span>
                                            </div>
                                            <span class="text-[11px] text-md-on-surface-variant tabular-nums shrink-0">
                                                {{ $group['users']->count() }} orang
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @endif

                            @foreach ($group['users'] as $user)
                                @php
                                    $lvlOrder = (int) ($user->leveling?->urutan ?? 0);
                                    $avatarClasses = match (true) {
                                        $lvlOrder >= 3 => 'bg-md-primary text-md-on-primary',
                                        $lvlOrder === 2 => 'bg-md-secondary text-md-on-secondary',
                                        $lvlOrder === 1 && ! $user->isAdmin() => 'bg-md-tertiary text-md-on-tertiary',
                                        default => 'bg-md-surface-container-highest text-md-on-surface',
                                    };
                                    $indentClass = match (true) {
                                        $user->hierarchyDepth >= 3 => 'pl-14',
                                        $user->hierarchyDepth === 2 => 'pl-9',
                                        $user->hierarchyDepth === 1 => 'pl-5',
                                        default => '',
                                    };
                                @endphp
                                <tr wire:key="user-desktop-h-{{ $user->id }}" class="hover:bg-md-surface-container-low/55 transition-colors {{ ! $user->is_active ? 'opacity-55' : '' }}">
                                    <td class="py-3 pl-5 pr-3">
                                        <div class="flex items-center gap-2 {{ $indentClass }} min-w-0">
                                            @if ($user->hierarchyDepth > 0)
                                                <span aria-hidden="true" class="text-md-outline-variant font-mono select-none shrink-0">└</span>
                                            @endif
                                            <div class="w-7 h-7 rounded-lg {{ $avatarClasses }} flex items-center justify-center font-bold text-[11px] shrink-0">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-md-on-surface truncate">{{ $user->name }}</p>
                                                <p class="text-[11px] text-md-on-surface-variant font-mono truncate">{{ $user->username }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3 px-3">
                                        <p class="font-medium text-md-on-surface truncate" title="{{ $user->jabatan }}">{{ $user->jabatan ?? '-' }}</p>
                                        <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                            @if ($user->atasan)
                                                <span class="text-[11px] text-md-on-surface-variant truncate">
                                                    Atasan: <span class="text-md-on-surface font-medium">{{ $user->atasan->name }}</span>
                                                </span>
                                            @endif
                                            @if ($user->is_petugas_input)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm text-[10px] font-semibold bg-md-warning-container text-md-on-warning-container">
                                                    Petugas Keuangan
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        @if ($user->leveling)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant truncate max-w-full">
                                                L{{ $user->leveling->urutan }} : {{ $user->leveling->nama }}
                                            </span>
                                        @else
                                            <span class="text-md-on-surface-variant text-[11px]">Staf</span>
                                        @endif
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm font-semibold text-[10px] bg-md-primary-container text-md-on-primary-container">
                                            {{ strtoupper($user->role) }}
                                        </span>
                                    </td>

                                    <td class="py-3 px-3 text-md-on-surface-variant truncate" title="{{ $user->email }}">
                                        {{ $user->email }}
                                    </td>

                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $user->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                            <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $user->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>

                                    <td class="py-3 pl-3 pr-5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1 justify-end">
                                            <button
                                                type="button"
                                                wire:click="openResetPasswordModal({{ $user->id }})"
                                                class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer"
                                                title="Reset Password"
                                                aria-label="Reset password {{ $user->name }}"
                                            >
                                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="openEditModal({{ $user->id }})"
                                                class="hallmark-control p-1.5 rounded-lg text-md-primary hover:bg-md-primary-container transition-colors cursor-pointer"
                                                title="Edit Pengguna"
                                                aria-label="Edit {{ $user->name }}"
                                            >
                                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>

                                            @if ($user->id !== auth()->id())
                                                <button
                                                    type="button"
                                                    wire:click="toggleActive({{ $user->id }})"
                                                    class="hallmark-control p-1.5 rounded-lg transition-colors cursor-pointer {{ $user->is_active ? 'text-md-warning hover:bg-md-warning-container' : 'text-md-tertiary hover:bg-md-tertiary-container' }}"
                                                    title="{{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                    aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $user->name }}"
                                                >
                                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @else
                        @forelse ($users as $user)
                            <tr wire:key="user-desktop-a-{{ $user->id }}" class="hover:bg-md-surface-container-low/55 transition-colors {{ ! $user->is_active ? 'opacity-55' : '' }}">
                                <td class="py-3 pl-5 pr-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg bg-md-primary text-md-on-primary flex items-center justify-center font-bold text-[11px] shrink-0">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-md-on-surface truncate">{{ $user->name }}</p>
                                            <p class="text-[11px] text-md-on-surface-variant font-mono truncate">
                                                {{ $user->username }}
                                                @if ($user->unit)
                                                    · {{ $user->unit->kode }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <p class="font-medium text-md-on-surface truncate" title="{{ $user->jabatan }}">{{ $user->jabatan ?? '-' }}</p>
                                    @if ($user->atasan)
                                        <p class="text-[11px] text-md-on-surface-variant truncate">Atasan: {{ $user->atasan->name }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if ($user->leveling)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant truncate max-w-full">
                                            L{{ $user->leveling->urutan }} : {{ $user->leveling->nama }}
                                        </span>
                                    @else
                                        <span class="text-md-on-surface-variant text-[11px]">Staf</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm font-semibold text-[10px] bg-md-primary-container text-md-on-primary-container">
                                        {{ strtoupper($user->role) }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-md-on-surface-variant truncate" title="{{ $user->email }}">{{ $user->email }}</td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $user->is_active ? 'text-md-tertiary' : 'text-md-error' }}">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $user->is_active ? 'bg-md-tertiary' : 'bg-md-error' }}"></span>
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 pl-3 pr-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1 justify-end">
                                        <button type="button" wire:click="openResetPasswordModal({{ $user->id }})" class="hallmark-control p-1.5 rounded-lg text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container transition-colors cursor-pointer" title="Reset Password" aria-label="Reset password {{ $user->name }}">
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                                        </button>
                                        <button type="button" wire:click="openEditModal({{ $user->id }})" class="hallmark-control p-1.5 rounded-lg text-md-primary hover:bg-md-primary-container transition-colors cursor-pointer" title="Edit Pengguna" aria-label="Edit {{ $user->name }}">
                                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                        </button>
                                        @if ($user->id !== auth()->id())
                                            <button type="button" wire:click="toggleActive({{ $user->id }})" class="hallmark-control p-1.5 rounded-lg transition-colors cursor-pointer {{ $user->is_active ? 'text-md-warning hover:bg-md-warning-container' : 'text-md-tertiary hover:bg-md-tertiary-container' }}" title="{{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}" aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $user->name }}">
                                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-md-on-surface-variant">
                                    Tidak ada data pengguna yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT PENGGUNA --}}
    @if ($showModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-user-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-lg w-full max-h-[90vh] overflow-y-auto"
                @click.outside="$wire.set('showModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3 sticky top-0 bg-md-surface-container-lowest z-10">
                    <h2 id="modal-user-title" class="text-base font-bold text-md-primary">
                        {{ $editingId ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' }}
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
                    {{-- Nama Lengkap --}}
                    <div>
                        <label for="form_name" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Nama Lengkap *
                        </label>
                        <input
                            type="text"
                            id="form_name"
                            wire:model="form_name"
                            placeholder="Contoh: Deden Nurdin Salim"
                            @error('form_name') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            required
                        />
                        @error('form_name')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Username & Email --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="form_username" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Username (Unik) *
                            </label>
                            <input
                                type="text"
                                id="form_username"
                                wire:model="form_username"
                                placeholder="Contoh: deden.salim"
                                @error('form_username') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs font-mono text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_username')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="form_email" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Email Kedinasan *
                            </label>
                            <input
                                type="email"
                                id="form_email"
                                wire:model="form_email"
                                placeholder="nama@alazharpeduli.or.id"
                                @error('form_email') aria-invalid="true" @enderror
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            />
                            @error('form_email')
                                <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Password (Wajib jika create) --}}
                    <div>
                        <label for="form_password" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            {{ $editingId ? 'Password Baru (Kosongkan bila tidak diubah)' : 'Kata Sandi *' }}
                        </label>
                        <input
                            type="password"
                            id="form_password"
                            wire:model="form_password"
                            placeholder="Minimal 6 karakter"
                            @error('form_password') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            {{ $editingId ? '' : 'required' }}
                        />
                        @error('form_password')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Role & Status Kepegawaian --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="form_role" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Peran Akun (Role) *
                            </label>
                            <select
                                id="form_role"
                                wire:model="form_role"
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                required
                            >
                                <option value="unit">Pengguna Unit (Pengaju & Approver)</option>
                                <option value="keuangan">Keuangan (Verifikator & Kasir)</option>
                                <option value="admin">Administrator IT</option>
                                <option value="viewer">Viewer (Pemantau Eksekutif)</option>
                            </select>
                        </div>

                        <div>
                            <label for="form_status_kepegawaian" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Status Kepegawaian
                            </label>
                            <select
                                id="form_status_kepegawaian"
                                wire:model="form_status_kepegawaian"
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            >
                                <option value="Tetap">Karyawan Tetap</option>
                                <option value="Kontrak">Kontrak</option>
                                <option value="Relawan">Relawan</option>
                            </select>
                        </div>
                    </div>

                    {{-- Divisi Unit & Leveling --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Unit / Divisi Kerja
                            </label>
                            <x-searchable-select
                                wire:model.live="form_unit_id"
                                :options="$units"
                                placeholder="Pilih Unit / Divisi Kerja..."
                                null-label="Tanpa Divisi (Umum / Global)"
                                search-placeholder="Cari divisi atau unit..."
                                :nullable="true"
                            />
                        </div>

                        <div>
                            <label for="form_leveling_id" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                Tingkat Approval (Leveling)
                            </label>
                            <select
                                id="form_leveling_id"
                                wire:model="form_leveling_id"
                                class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            >
                                <option value="">Tanpa Leveling (Staf Pelaksana)</option>
                                @foreach ($levelings as $lvl)
                                    <option value="{{ $lvl->id }}">L{{ $lvl->urutan }} : {{ $lvl->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Atasan Langsung --}}
                    <div wire:key="atasan-select-{{ $editingId ?? 'new' }}-{{ $form_unit_id ?? 'none' }}">
                        <label class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Atasan Langsung (Struktur Tim)
                        </label>
                        <x-searchable-select
                            wire:model="form_atasan_id"
                            :options="$atasanOptions"
                            placeholder="Pilih Atasan Langsung (Koordinator / Manajer / Kadiv)..."
                            null-label="Tanpa Atasan Langsung (Pimpinan Puncak)"
                            search-placeholder="Cari nama atau jabatan atasan..."
                            :nullable="true"
                        />
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Menentukan pengelompokan tim dan urutan hierarki (contoh: Staf IT &rarr; Koordinator IT &rarr; Manajer Unit).
                        </p>
                        @error('form_atasan_id')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jabatan --}}
                    <div>
                        <label for="form_jabatan" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Nama Jabatan Kedinasan
                        </label>
                        <input
                            type="text"
                            id="form_jabatan"
                            wire:model="form_jabatan"
                            placeholder="Contoh: Manager Kelembagaan / Staf TU Sekretariat"
                            @error('form_jabatan') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                        />
                        @error('form_jabatan')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Checkboxes --}}
                    <div class="space-y-2.5 pt-2 border-t border-md-outline-variant/65">
                        <label class="flex items-start gap-2.5 cursor-pointer select-none text-xs text-md-on-surface">
                            <input
                                type="checkbox"
                                wire:model="form_is_petugas_input"
                                class="mt-0.5 w-4 h-4 rounded accent-md-primary"
                            />
                            <span><strong>Petugas Input Keuangan:</strong> Berwenang mengajukan dan memproses atas nama divisi</span>
                        </label>

                        <label class="flex items-center gap-2.5 cursor-pointer select-none text-xs text-md-on-surface">
                            <input
                                type="checkbox"
                                wire:model="form_is_active"
                                class="w-4 h-4 rounded accent-md-primary"
                            />
                            <span>Akun Aktif (Dapat masuk ke sistem)</span>
                        </label>
                    </div>

                    {{-- Modal Actions --}}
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
                            Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL RESET PASSWORD CEPAT --}}
    @if ($showResetPasswordModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-reset-password-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-sm w-full overflow-hidden"
                @click.outside="$wire.set('showResetPasswordModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3">
                    <h2 id="modal-reset-password-title" class="text-base font-bold text-md-primary">
                        Reset Kata Sandi
                    </h2>
                    <button
                        type="button"
                        wire:click="$set('showResetPasswordModal', false)"
                        aria-label="Tutup dialog"
                        class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                    >
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveResetPassword" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <p class="text-xs text-md-on-surface-variant">
                        Atur kata sandi baru untuk <strong class="text-md-on-surface">{{ $resetUserName }}</strong>:
                    </p>

                    <div>
                        <label for="resetNewPassword" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Kata Sandi Baru *
                        </label>
                        <input
                            type="password"
                            id="resetNewPassword"
                            wire:model="resetNewPassword"
                            placeholder="Minimal 6 karakter"
                            @error('resetNewPassword') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            required
                            autofocus
                        />
                        @error('resetNewPassword')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-md-outline-variant/70 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('showResetPasswordModal', false)"
                            class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Perbarui Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
