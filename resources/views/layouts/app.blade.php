<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-md-surface">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0F2F57">

        <title>{{ $title ?? 'SIGMA: LAZ Al-Azhar' }}</title>
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    @php
        $pendingActions = Auth::check()
            ? app(\App\Services\PendingActionCounter::class)->forUser(Auth::user())
            : ['permohonan' => 0, 'verifikasi_keuangan' => 0, 'ump' => 0, 'pending_signatures' => 0, 'total' => 0];
        $initialBadgeCount = Auth::check()
            ? max($pendingActions['total'], Auth::user()->unreadNotifications()->count())
            : 0;
        $pendingActionRoute = match (true) {
            $pendingActions['verifikasi_keuangan'] > 0 && \Illuminate\Support\Facades\Gate::allows('verifikasi-keuangan') => route('keuangan.verifikasi'),
            $pendingActions['permohonan'] > 0 => route('permohonan.index'),
            $pendingActions['ump'] > 0 => route('ump.index'),
            default => route('profile'),
        };
    @endphp
    <body
        data-sigma-auth="{{ Auth::check() ? '1' : '0' }}"
        data-sigma-badge="{{ $initialBadgeCount }}"
        class="min-h-full font-sans antialiased text-md-on-surface bg-md-surface"
        x-data="{
            sidebarOpen: false,
            sidebarCompact: false,
            init() {
                try { this.sidebarCompact = localStorage.getItem('sigma.sidebar.compact') === '1' } catch {}
            },
            setSidebarCompact(compact) {
                this.sidebarCompact = compact;
                try { localStorage.setItem('sigma.sidebar.compact', compact ? '1' : '0') } catch {}
            },
            closeSidebar() {
                this.sidebarOpen = false;
                this.$nextTick(() => this.$refs.sidebarOpenButton?.focus());
            }
        }"
        @resize.window="if (sidebarOpen && matchMedia('(min-width: 64rem)').matches) sidebarOpen = false"
    >
        {{-- Material Design 3 Top Linear Progress Bar saat aksi Livewire --}}
        <div
            x-data="{
                loading: false,
                activeCount: 0,
                timer: null,
                init() {
                    const setup = () => {
                        if (!window.Livewire) return;
                        Livewire.hook('commit', ({ succeed, fail }) => {
                            this.activeCount++;
                            if (!this.timer) {
                                this.timer = setTimeout(() => {
                                    if (this.activeCount > 0) this.loading = true;
                                }, 150);
                            }
                            const done = () => {
                                this.activeCount = Math.max(0, this.activeCount - 1);
                                if (this.activeCount === 0) {
                                    clearTimeout(this.timer);
                                    this.timer = null;
                                    this.loading = false;
                                }
                            };
                            succeed(done);
                            fail(done);
                        });
                    };
                    if (window.Livewire) {
                        setup();
                    } else {
                        document.addEventListener('livewire:init', setup, { once: true });
                    }
                    document.addEventListener('livewire:navigating', () => { this.loading = true; });
                    document.addEventListener('livewire:navigated', () => {
                        this.loading = false;
                        this.activeCount = 0;
                        if (this.timer) {
                            clearTimeout(this.timer);
                            this.timer = null;
                        }
                    });
                }
            }"
            x-show="loading"
            x-cloak
            style="display: none;"
            class="fixed top-0 inset-x-0 z-[100] m3-progress-bar pointer-events-none"
            role="progressbar"
            aria-label="Memproses..."
        ></div>

        <div class="h-screen flex overflow-hidden bg-md-surface">
            {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition:enter="transition-opacity ease-linear duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-linear duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeSidebar()"
                class="fixed inset-0 bg-md-scrim z-40 lg:hidden"
                aria-hidden="true"
                x-cloak
            ></div>

            {{-- Left Sidebar --}}
            <aside
                id="app-sidebar"
                :data-compact="sidebarCompact"
                :class="{ 'visible translate-x-0': sidebarOpen, 'invisible -translate-x-full': !sidebarOpen }"
                @keydown.escape.stop="if (sidebarOpen) closeSidebar()"
                class="app-sidebar invisible -translate-x-full lg:visible lg:translate-x-0 w-64 xl:w-72 h-screen bg-md-surface-container-lowest border-r border-md-outline-variant flex flex-col justify-between shrink-0 fixed inset-y-0 left-0 z-50 lg:static transition-[width,translate,visibility] duration-200 ease-in-out motion-reduce:transition-none"
            >
                    {{-- Header Brand --}}
                    <div class="sidebar-brand h-16 px-5 flex items-center justify-between border-b border-md-outline-variant/70 shrink-0">
                        <a href="{{ route('dashboard') }}" wire:navigate @click="sidebarOpen = false" class="flex items-center" aria-label="SIGMA LAZ Al-Azhar, Dashboard">
                            <img
                                src="{{ asset('images/logo-sigma.svg') }}"
                                alt=""
                                class="sidebar-wordmark h-14 w-auto max-w-[200px] xl:max-w-[220px] object-contain"
                            >
                            <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="sidebar-mark hidden h-8 w-auto">
                        </a>
                        {{-- Close button for mobile drawer --}}
                        <button
                            type="button"
                            x-ref="sidebarCloseButton"
                            @click="closeSidebar()"
                            class="hallmark-control lg:hidden shrink-0 size-11 inline-flex items-center justify-center rounded-lg text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
                            aria-label="Tutup menu navigasi"
                        >
                            <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Nav Menus --}}
                <nav class="sidebar-menu flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Navigasi utama">
                        {{-- Utama --}}
                        <div>
                            <p class="sidebar-meta px-3 text-xs font-semibold text-md-on-surface-variant mb-1.5">
                                Utama
                            </p>
                            <div class="space-y-1">
                                {{-- Active Dashboard Link --}}
                                <a
                                    href="{{ route('dashboard') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Dashboard"
                                    class="{{ request()->routeIs('dashboard') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center gap-3 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span class="sidebar-label flex-1 truncate">Dashboard</span>
                                </a>
                            </div>
                        </div>

                        {{-- Transaksi & Pertanggungjawaban --}}
                        <div>
                            <p class="sidebar-meta px-3 text-xs font-semibold text-md-on-surface-variant mb-1.5">
                                Transaksi &amp; UMP
                            </p>
                            <div class="space-y-1">
                                {{-- Permohonan Dana --}}
                                <a
                                    href="{{ route('permohonan.index') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Permohonan Dana"
                                    class="{{ request()->routeIs('permohonan.*') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between gap-2 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <span class="flex items-center gap-3 truncate">
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="sidebar-label truncate">Permohonan Dana</span>
                                    </span>
                                    @if ($pendingActions['permohonan'] > 0)
                                        <span class="sidebar-count bg-md-error text-md-on-error text-[10px] font-bold rounded-full min-w-5 h-5 px-1.5 inline-flex items-center justify-center shrink-0 tabular-nums">
                                            {{ $pendingActions['permohonan'] > 99 ? '99+' : $pendingActions['permohonan'] }}
                                        </span>
                                    @endif
                                </a>

                                {{-- Verifikasi Keuangan --}}
                                @can('verifikasi-keuangan')
                                    <a
                                        href="{{ route('keuangan.verifikasi') }}"
                                        wire:navigate
                                        @click="sidebarOpen = false"
                                        title="Verifikasi Keuangan"
                                        class="{{ request()->routeIs('keuangan.verifikasi') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between gap-2 px-3.5 py-2.5 text-sm transition-colors"
                                    >
                                        <span class="flex items-center gap-3 truncate">
                                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                            </svg>
                                            <span class="sidebar-label truncate">Verifikasi Keuangan</span>
                                        </span>
                                        @if ($pendingActions['verifikasi_keuangan'] > 0)
                                            <span class="sidebar-count bg-md-error text-md-on-error text-[10px] font-bold rounded-full min-w-5 h-5 px-1.5 inline-flex items-center justify-center shrink-0 tabular-nums">
                                                {{ $pendingActions['verifikasi_keuangan'] > 99 ? '99+' : $pendingActions['verifikasi_keuangan'] }}
                                            </span>
                                        @endif
                                    </a>
                                @endcan

                                {{-- Pencairan PPD --}}
                                <a
                                    href="{{ route('pencairan.index') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Pencairan PPD"
                                    class="{{ request()->routeIs('pencairan.*') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center gap-3 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Pencairan PPD</span>
                                </a>

                                {{-- Laporan (UMP) --}}
                                <a
                                    href="{{ route('ump.index') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Laporan (Pertanggungjawaban UMP)"
                                    class="{{ request()->routeIs('ump.*') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between gap-2 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <span class="flex items-center gap-3 truncate">
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                        </svg>
                                        <span class="sidebar-label truncate">Laporan (UMP)</span>
                                    </span>
                                    @if ($pendingActions['ump'] > 0)
                                        <span class="sidebar-count bg-md-error text-md-on-error text-[10px] font-bold rounded-full min-w-5 h-5 px-1.5 inline-flex items-center justify-center shrink-0 tabular-nums">
                                            {{ $pendingActions['ump'] > 99 ? '99+' : $pendingActions['ump'] }}
                                        </span>
                                    @endif
                                </a>

                                {{-- Monitoring & Laporan Submenu --}}
                                <div x-data="{ open: {{ request()->routeIs('laporan.*') ? 'true' : 'false' }} }" class="space-y-1">
                                    <button
                                        type="button"
                                        @click="if (sidebarCompact && !sidebarOpen) { setSidebarCompact(false); open = true } else { open = !open }"
                                        :aria-expanded="open && (!sidebarCompact || sidebarOpen)"
                                        aria-controls="sidebar-reports"
                                        title="Monitoring &amp; Laporan"
                                        class="{{ request()->routeIs('laporan.*') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} w-full rounded-xl flex items-center justify-between px-3.5 py-2.5 text-sm transition-colors cursor-pointer"
                                    >
                                        <span class="flex items-center gap-3 truncate">
                                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                            </svg>
                                            <span class="sidebar-label truncate">Monitoring &amp; Laporan</span>
                                        </span>
                                        <svg aria-hidden="true" class="sidebar-meta w-4 h-4 transition-transform duration-200 motion-reduce:transition-none" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div id="sidebar-reports" x-show="open" class="sidebar-meta ml-6 pl-3 border-l border-md-outline-variant/80 pr-2 py-1 space-y-0.5" x-cloak>
                                        <a
                                            href="{{ route('laporan.pengeluaran-bulanan') }}"
                                            wire:navigate
                                            @click="sidebarOpen = false"
                                            class="{{ request()->routeIs('laporan.pengeluaran-bulanan') ? 'text-md-primary font-semibold' : 'text-md-on-surface-variant hover:text-md-on-surface' }} block py-1.5 text-xs transition-colors"
                                        >
                                            Pengeluaran Bulanan
                                        </a>
                                        <a
                                            href="{{ route('laporan.monitoring') }}"
                                            wire:navigate
                                            @click="sidebarOpen = false"
                                            class="{{ request()->routeIs('laporan.monitoring') ? 'text-md-primary font-semibold' : 'text-md-on-surface-variant hover:text-md-on-surface' }} block py-1.5 text-xs transition-colors"
                                        >
                                            Monitoring &amp; Rekap Excel
                                        </a>
                                        <a
                                            href="{{ route('laporan.ppd-per-orang') }}"
                                            wire:navigate
                                            @click="sidebarOpen = false"
                                            class="{{ request()->routeIs('laporan.ppd-per-orang') ? 'text-md-primary font-semibold' : 'text-md-on-surface-variant hover:text-md-on-surface' }} block py-1.5 text-xs transition-colors"
                                        >
                                            Rekap PPD per Orang
                                        </a>
                                        <a
                                            href="{{ route('laporan.laporan-per-orang') }}"
                                            wire:navigate
                                            @click="sidebarOpen = false"
                                            class="{{ request()->routeIs('laporan.laporan-per-orang') ? 'text-md-primary font-semibold' : 'text-md-on-surface-variant hover:text-md-on-surface' }} block py-1.5 text-xs transition-colors"
                                        >
                                            Rekap Laporan per Orang
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Master Data & Pengaturan --}}
                        <div>
                            <p class="sidebar-meta px-3 text-xs font-semibold text-md-on-surface-variant mb-1.5">
                                Master &amp; Pengaturan
                            </p>
                            <div class="space-y-1">
                                {{-- Master Anggaran --}}
                                <a
                                    href="{{ route('master.kode-anggaran') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Master Anggaran"
                                    class="{{ request()->routeIs('master.kode-anggaran') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center gap-3 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Master Anggaran</span>
                                </a>

                                {{-- Unit & Divisi --}}
                                <a
                                    href="{{ route('master.unit-divisi') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Unit &amp; Divisi"
                                    class="{{ request()->routeIs('master.unit-divisi') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center gap-3 px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                    <span class="sidebar-label truncate">Unit &amp; Divisi</span>
                                </a>
                                <a
                                    href="{{ route('master.tahun-anggaran') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Tahun Anggaran"
                                    class="{{ request()->routeIs('master.tahun-anggaran') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <span class="flex items-center gap-3 truncate">
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span class="sidebar-label truncate">Tahun Anggaran</span>
                                    </span>
                                    @php
                                        $sidebarTaAktif = \App\Models\TahunAnggaran::where('status', 'aktif')->first();
                                    @endphp
                                    <span class="sidebar-meta text-[10px] px-1.5 py-0.5 rounded-sm bg-md-tertiary-container text-md-on-tertiary-container font-semibold tabular-nums">TA {{ $sidebarTaAktif?->tahun ?? '-' }}</span>
                                </a>

                                @can('manage-users')
                                    <a
                                        href="{{ route('master.users') }}"
                                        wire:navigate
                                        @click="sidebarOpen = false"
                                        title="Pengguna &amp; Leveling"
                                        class="{{ request()->routeIs('master.users') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between px-3.5 py-2.5 text-sm transition-colors"
                                    >
                                        <span class="flex items-center gap-3 truncate">
                                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                            <span class="sidebar-label truncate">Pengguna &amp; Leveling</span>
                                        </span>
                                        <span class="sidebar-meta text-[10px] px-1.5 py-0.5 rounded-sm bg-md-surface-container text-md-on-surface-variant font-medium">Admin</span>
                                    </a>
                                @endcan
                                @can('view-audit-logs')
                                    <a
                                        href="{{ route('master.audit-logs') }}"
                                        wire:navigate
                                        @click="sidebarOpen = false"
                                        title="Audit Trail"
                                        class="{{ request()->routeIs('master.audit-logs') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center gap-3 px-3.5 py-2.5 text-sm transition-colors"
                                    >
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="sidebar-label truncate">Audit Trail</span>
                                    </a>
                                @endcan
                                @can('manage-master-data')
                                    <a
                                        href="{{ route('master.pengaturan') }}"
                                        wire:navigate
                                        @click="sidebarOpen = false"
                                        title="Pengaturan Sistem"
                                        class="{{ request()->routeIs('master.pengaturan') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between px-3.5 py-2.5 text-sm transition-colors"
                                    >
                                        <span class="flex items-center gap-3 truncate">
                                            <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span class="sidebar-label truncate">Pengaturan Sistem</span>
                                        </span>
                                        <span class="sidebar-meta text-[10px] px-1.5 py-0.5 rounded-sm bg-md-surface-container text-md-on-surface-variant font-medium">Admin</span>
                                    </a>
                                @endcan
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="Profil &amp; Tanda Tangan"
                                    class="{{ request()->routeIs('profile') ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface-variant hover:bg-md-surface-container-low hover:text-md-on-surface' }} rounded-xl flex items-center justify-between px-3.5 py-2.5 text-sm transition-colors"
                                >
                                    <span class="flex items-center gap-3 truncate">
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span class="sidebar-label truncate">Profil &amp; Tanda Tangan</span>
                                    </span>
                                    @if ($pendingActions['pending_signatures'] > 0)
                                        <span class="sidebar-count sidebar-signature-count text-[10px] px-1.5 py-0.5 rounded-sm bg-md-warning-container text-md-on-warning-container font-semibold shrink-0 tabular-nums">{{ $pendingActions['pending_signatures'] }} TTD</span>
                                    @elseif (Auth::check() && ! Auth::user()->hasDigitalSignature())
                                        <span class="sidebar-count sidebar-signature-count text-[10px] px-1.5 py-0.5 rounded-sm bg-md-warning-container text-md-on-warning-container font-semibold">Belum TTD</span>
                                    @endif
                                </a>
                            </div>
                        </div>
                    </nav>

                    {{-- Bottom Section: User Card M3 --}}
                    @auth
                        <div class="sidebar-user p-3 border-t border-md-outline-variant bg-md-surface-container-low/60 shrink-0">
                            <div class="sidebar-user-card p-2.5 rounded-xl bg-md-surface-container-lowest border border-md-outline-variant/80 flex items-center justify-between gap-2.5">
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    @click="sidebarOpen = false"
                                    title="{{ Auth::user()->name }} ({{ Auth::user()->jabatan ?? ucfirst(Auth::user()->role) }})"
                                    class="flex items-center gap-2.5 min-w-0 flex-1 group"
                                >
                                    <div class="w-9 h-9 rounded-full bg-md-primary text-md-on-primary flex items-center justify-center text-xs font-bold shrink-0 overflow-hidden">
                                        @if (Auth::user()->avatarUrl())
                                            <img src="{{ Auth::user()->avatarUrl() }}" alt="{{ Auth::user()->name }}" class="w-full h-full object-cover">
                                        @else
                                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="sidebar-label min-w-0">
                                        <p class="text-xs font-semibold text-md-on-surface group-hover:text-md-primary truncate leading-tight transition-colors">
                                            {{ Auth::user()->name }}
                                        </p>
                                        <p class="text-[11px] text-md-on-surface-variant truncate leading-tight mt-0.5" title="{{ Auth::user()->jabatan ?? ucfirst(Auth::user()->role) }}">
                                            {{ Auth::user()->jabatan ?? ucfirst(Auth::user()->role) }}
                                        </p>
                                        @if (Auth::user()->is_petugas_input)
                                            <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container rounded-sm mt-1">
                                                Petugas Keuangan
                                            </span>
                                        @endif
                                    </div>
                                </a>

                                {{-- Logout Button --}}
                                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="hallmark-control inline-flex items-center justify-center w-9 h-9 rounded-lg text-md-on-surface-variant hover:text-md-error hover:bg-md-error-container/50 transition-colors cursor-pointer"
                                        title="Keluar dari sistem"
                                        aria-label="Keluar dari sistem"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
            @endauth
            </aside>

            {{-- Main Content Area --}}
            <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden" :inert="sidebarOpen">
                {{-- Top Bar tetap di atas (pinned) --}}
                <header class="h-16 shrink-0 bg-md-surface-container-lowest border-b border-md-outline-variant z-20 flex items-center justify-between px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        {{-- Hamburger Button --}}
                        <button
                            type="button"
                            x-ref="sidebarOpenButton"
                            @click="sidebarOpen = true; $nextTick(() => $refs.sidebarCloseButton?.focus())"
                            class="hallmark-control lg:hidden size-11 inline-flex items-center justify-center rounded-lg text-md-on-surface-variant hover:bg-md-surface-container transition-colors cursor-pointer"
                            aria-label="Buka menu navigasi"
                            aria-controls="app-sidebar"
                            :aria-expanded="sidebarOpen"
                        >
                            <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        {{-- Logo mobile (hanya tampil saat sidebar tersembunyi) --}}
                        <a href="{{ route('dashboard') }}" wire:navigate class="lg:hidden flex items-center mr-1">
                            <img src="{{ asset('images/logo-sigma.svg') }}" alt="SIGMA" class="h-7 w-auto object-contain">
                        </a>

                        <button
                            type="button"
                            @click="setSidebarCompact(!sidebarCompact)"
                            class="hallmark-control hidden lg:inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-md-primary hover:bg-md-primary-container transition-colors cursor-pointer"
                            :aria-label="sidebarCompact ? 'Lebarkan sidebar' : 'Kecilkan sidebar'"
                            :title="sidebarCompact ? 'Lebarkan sidebar' : 'Kecilkan sidebar'"
                            aria-controls="app-sidebar"
                            :aria-expanded="!sidebarCompact"
                        >
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                <path d="M9 4v16" />
                                <path :d="sidebarCompact ? 'm13 9 3 3-3 3' : 'm16 9-3 3 3 3'" />
                            </svg>
                        </button>

                        {{-- Breadcrumb --}}
                        <nav class="hidden md:flex items-center text-xs font-medium text-md-on-surface-variant" aria-label="Breadcrumb">
                            <span class="text-md-on-surface font-semibold">
                                @if (request()->routeIs('dashboard'))
                                    Dashboard
                                @elseif (request()->routeIs('master.kode-anggaran'))
                                    Master Anggaran
                                @elseif (request()->routeIs('master.tahun-anggaran'))
                                    Tahun Anggaran
                                @elseif (request()->routeIs('master.unit-divisi'))
                                    Unit & Divisi
                                @elseif (request()->routeIs('permohonan.*'))
                                    Permohonan Dana
                                @elseif (request()->routeIs('pencairan.*'))
                                    Pencairan PPD
                                @elseif (request()->routeIs('ump.*'))
                                    Laporan
                                @elseif (request()->routeIs('keuangan.verifikasi'))
                                    Verifikasi Keuangan
                                @elseif (request()->routeIs('laporan.*'))
                                    Laporan & Monitoring
                                @elseif (request()->routeIs('master.pengaturan'))
                                    Pengaturan
                                @elseif (request()->routeIs('master.users'))
                                    Pengaturan
                                @elseif (request()->routeIs('profile'))
                                    Akun
                                @else
                                    SIGMA
                                @endif
                            </span>
                            <span class="mx-2 text-md-outline-variant">/</span>
                            <span class="text-md-on-surface-variant">
                                @if (request()->routeIs('dashboard'))
                                    Ringkasan Anggaran
                                @elseif (request()->routeIs('master.kode-anggaran'))
                                    Pohon Kode & Plafon RAB
                                @elseif (request()->routeIs('master.tahun-anggaran'))
                                    Daftar Tahun Buku
                                @elseif (request()->routeIs('master.unit-divisi'))
                                    Struktur Organisasi
                                @elseif (request()->routeIs('permohonan.*'))
                                    Alur Pengajuan Dana
                                @elseif (request()->routeIs('pencairan.*'))
                                    Pencairan Kas & Bank
                                @elseif (request()->routeIs('ump.*'))
                                    Laporan Penggunaan Dana
                                @elseif (request()->routeIs('keuangan.verifikasi'))
                                    Persetujuan Permohonan &amp; Verifikasi Laporan
                                @elseif (request()->routeIs('laporan.pengeluaran-bulanan'))
                                    Pengeluaran Bulanan
                                @elseif (request()->routeIs('laporan.monitoring'))
                                    Monitoring Anggaran & Export
                                @elseif (request()->routeIs('laporan.ppd-per-orang'))
                                    Rekap PPD per Orang
                                @elseif (request()->routeIs('laporan.laporan-per-orang'))
                                    Rekap Laporan per Orang
                                @elseif (request()->routeIs('master.pengaturan'))
                                    Konfigurasi Sistem
                                @elseif (request()->routeIs('master.users'))
                                    Pengguna & Leveling
                                @elseif (request()->routeIs('profile'))
                                    Profil &amp; Tanda Tangan Digital
                                @else
                                    Al-Azhar
                                @endif
                            </span>
                        </nav>
                    </div>

                    {{-- Status Chips & Notifications --}}
                    <div class="flex items-center gap-2 sm:gap-2.5">
                        @if ($pendingActions['total'] > 0)
                            <a
                                href="{{ $pendingActionRoute }}"
                                wire:navigate
                                class="hallmark-control inline-flex min-h-[44px] items-center gap-1.5 px-3 py-1.5 rounded-xl bg-md-error-container/75 hover:bg-md-error-container text-md-on-error-container border border-md-error/30 text-xs font-semibold transition-colors shrink-0 whitespace-nowrap"
                                title="Lihat pengajuan yang perlu ditindaklanjuti"
                            >
                                <span aria-hidden="true" class="w-2 h-2 rounded-full bg-md-error shrink-0"></span>
                                <span class="tabular-nums">{{ $pendingActions['total'] }} <span class="hidden sm:inline">Perlu Tindak Lanjut</span></span>
                            </a>
                        @endif
                        <livewire:components.year-switcher />
                        <livewire:components.notification-bell />
                    </div>
                </header>

                {{-- Scroll Container Mandiri untuk Halaman Konten --}}
                <div class="flex-1 overflow-y-auto flex flex-col">
                    @auth
                        <div
                            x-data="{
                                push: window.SigmaPush ? window.SigmaPush.getState() : {
                                    initialized: false,
                                    supported: false,
                                    secureContext: false,
                                    serverEnabled: false,
                                    permission: 'default',
                                    subscribed: false,
                                    bannerDismissed: true,
                                    busy: false,
                                },
                                shouldShow() {
                                    return this.push.initialized
                                        && this.push.supported
                                        && this.push.secureContext
                                        && this.push.serverEnabled
                                        && this.push.permission === 'default'
                                        && !this.push.subscribed
                                        && !this.push.bannerDismissed;
                                }
                            }"
                            x-init="if (window.SigmaPush) { push = window.SigmaPush.getState(); }"
                            @sigma-push-state.window="push = $event.detail"
                            x-show="shouldShow()"
                            x-cloak
                            class="px-6 sm:px-8 pt-5 max-w-7xl w-full mx-auto"
                        >
                            <div class="rounded-2xl bg-md-primary-container/35 border border-md-primary-container px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <span class="w-9 h-9 rounded-xl bg-md-primary text-md-on-primary flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-md-primary">
                                            Aktifkan Notifikasi Pengingat Pengajuan
                                        </p>
                                        <p class="text-xs text-md-on-surface-variant mt-0.5">
                                            Dapatkan pemberitahuan instan saat ada pengajuan dana, verifikasi keuangan, laporan, atau tanda tangan digital yang menunggu tindakan Anda, meski tab SIGMA sedang ditutup.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                    <button
                                        type="button"
                                        @click="window.SigmaPush?.dismissBanner()"
                                        :disabled="push.busy"
                                        class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        Nanti Saja
                                    </button>
                                    <button
                                        type="button"
                                        @click="window.SigmaPush?.enable()"
                                        :disabled="push.busy"
                                        class="hallmark-control min-h-[44px] px-4 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        Aktifkan Notifikasi
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endauth

                    <main class="p-5 sm:p-8 flex-1 max-w-7xl w-full mx-auto">
                        {{ $slot }}
                    </main>

                    <footer class="bg-md-surface-container-lowest border-t border-md-outline-variant py-3.5 px-6 shrink-0">
                        <div class="max-w-7xl w-full mx-auto flex flex-col sm:flex-row justify-between items-center text-xs text-md-on-surface-variant gap-2">
                            <div class="flex items-center gap-2">
                                <img src="{{ asset('images/logo-mark.svg') }}" alt="SIGMA" class="h-4 w-auto">
                                <p>&copy; {{ date('Y') }} Al Azhar Peduli. Sistem Informasi &amp; Monitoring Anggaran.</p>
                            </div>
                            <div class="flex items-center gap-3 text-md-on-surface-variant text-[11px]">
                                <span>Versi 0.1</span>
                                <span>Unit Sekretariat</span>
                            </div>
                        </div>
                    </footer>
                </div>
            </div>
        </div>

        {{-- Material Design 3 Floating Snackbar (Toast Notification) --}}
        <div
            x-data="{
                notifications: [],
                add(raw) {
                    const data = Array.isArray(raw) ? (raw[0] ?? {}) : (raw ?? {});
                    const id = Date.now() + Math.random();
                    const notification = {
                        id: id,
                        type: data.type || 'success',
                        message: typeof data === 'string' ? data : (data.message || 'Operasi berhasil.'),
                        duration: data.duration || 4000
                    };
                    this.notifications.push(notification);
                    setTimeout(() => {
                        this.remove(id);
                    }, notification.duration);
                },
                remove(id) {
                    this.notifications = this.notifications.filter(n => n.id !== id);
                }
            }"
            x-init="
                window.addEventListener('notify', event => {
                    add(event.detail);
                });
                @if (session()->has('success'))
                    add({ type: 'success', message: '{{ addslashes(session('success')) }}' });
                @endif
                @if (session()->has('error'))
                    add({ type: 'error', message: '{{ addslashes(session('error')) }}' });
                @endif
                @if (session()->has('warning'))
                    add({ type: 'warning', message: '{{ addslashes(session('warning')) }}' });
                @endif
            "
            class="fixed bottom-5 right-5 z-[100] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0"
            aria-live="polite"
        >
            <template x-for="item in notifications" :key="item.id">
                <div
                    x-transition:enter="transition-all duration-300 ease-m3-emphasized-decel"
                    x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition-all duration-200 ease-m3-emphasized-accel"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                    class="pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-2xl shadow-lg border text-xs font-medium"
                    :class="{
                        'bg-md-primary text-md-on-primary border-md-primary': item.type === 'success' || item.type === 'info',
                        'bg-md-error text-md-on-error border-md-error': item.type === 'error',
                        'bg-md-warning-container text-md-on-warning-container border-md-warning-outline': item.type === 'warning'
                    }"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <template x-if="item.type === 'success' || item.type === 'info'">
                            <span class="w-6 h-6 rounded-full bg-md-on-primary/15 text-md-on-primary flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </span>
                        </template>
                        <template x-if="item.type === 'error'">
                            <span class="w-6 h-6 rounded-full bg-md-on-error/15 text-md-on-error flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <template x-if="item.type === 'warning'">
                            <span class="w-6 h-6 rounded-full bg-md-warning/15 text-md-warning flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </span>
                        </template>
                        <p x-text="item.message" class="truncate font-medium"></p>
                    </div>
                    <button
                        type="button"
                        @click="remove(item.id)"
                        class="shrink-0 p-1 rounded-lg opacity-75 hover:opacity-100 transition-opacity cursor-pointer"
                        aria-label="Tutup notifikasi"
                    >
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

        @livewireScripts
        @auth
            <script>
                (function () {
                    const syncInitialBadge = () => {
                        const raw = document.body?.dataset?.sigmaBadge ?? '{{ $initialBadgeCount }}';
                        const count = Number.parseInt(raw, 10) || 0;
                        window.SigmaPush?.updateBadges(count);
                    };

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', syncInitialBadge, { once: true });
                    } else {
                        syncInitialBadge();
                    }

                    if (!window.__sigmaBadgeNavListenerBound) {
                        window.__sigmaBadgeNavListenerBound = true;
                        document.addEventListener('livewire:navigated', syncInitialBadge);
                    }
                })();
            </script>
        @endauth
    </body>
</html>
