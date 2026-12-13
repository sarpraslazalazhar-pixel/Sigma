<div
    class="relative"
    wire:poll.45s="refreshCount"
    x-data="{
        push: window.SigmaPush ? window.SigmaPush.getState() : {
            initialized: false,
            supported: false,
            secureContext: false,
            serverEnabled: true,
            permission: 'default',
            subscribed: false,
            busy: false,
        }
    }"
    x-init="if (window.SigmaPush) { push = window.SigmaPush.getState(); }"
    @sigma-push-state.window="push = $event.detail"
    @click.outside="if ($wire.showDropdown) $wire.closeDropdown()"
    @keydown.escape.window="if ($wire.showDropdown) $wire.closeDropdown()"
>
    {{-- Trigger Bell Button --}}
    <button
        type="button"
        wire:click="toggleDropdown"
        class="hallmark-control relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-primary hover:bg-md-surface-container-low transition-colors cursor-pointer"
        title="Notifikasi"
        aria-label="Lihat notifikasi"
        aria-expanded="{{ $showDropdown ? 'true' : 'false' }}"
    >
        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute top-1.5 right-1.5 flex items-center justify-center min-w-4 h-4 px-1 text-[10px] font-bold text-md-on-error bg-md-error rounded-full tabular-nums">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    {{-- Dropdown Panel --}}
    @if ($showDropdown)
        <div
            class="absolute right-0 mt-2 w-80 sm:w-96 bg-md-surface-container-lowest rounded-2xl shadow-lg border border-md-outline-variant z-50 overflow-hidden"
            role="dialog"
            aria-label="Daftar Notifikasi"
        >
            {{-- Header --}}
            <div class="px-4 py-3 bg-md-surface-container-low/80 border-b border-md-outline-variant/80 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-md-primary">Notifikasi</span>
                        @if ($unreadCount > 0)
                            <span class="rounded-sm px-1.5 py-0.5 text-[11px] font-semibold bg-md-error-container text-md-on-error-container tabular-nums">
                                {{ $unreadCount }} baru
                            </span>
                        @endif
                    </div>

                    @if ($unreadCount > 0)
                        <button
                            type="button"
                            wire:click="markAllAsRead"
                            class="hallmark-control text-xs font-medium text-md-primary hover:text-md-primary-hover hover:underline underline-offset-4 transition-colors cursor-pointer"
                        >
                            Tandai semua dibaca
                        </button>
                    @endif
                </div>

                <div class="inline-flex items-center gap-1 rounded-lg bg-md-surface-container p-0.5 text-xs">
                    <button
                        type="button"
                        wire:click="setOnlyUnread(false)"
                        class="hallmark-control px-2.5 py-1 rounded-md font-semibold transition-colors cursor-pointer {{ ! $onlyUnread ? 'bg-md-surface-container-lowest text-md-primary shadow-2xs' : 'text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        wire:click="setOnlyUnread(true)"
                        class="hallmark-control px-2.5 py-1 rounded-md font-semibold transition-colors cursor-pointer tabular-nums {{ $onlyUnread ? 'bg-md-surface-container-lowest text-md-primary shadow-2xs' : 'text-md-on-surface-variant hover:text-md-on-surface' }}"
                    >
                        Belum Dibaca ({{ $unreadCount }})
                    </button>
                </div>
            </div>

            {{-- Body List --}}
            <div class="max-h-96 overflow-y-auto divide-y divide-md-outline-variant/60">
                @forelse ($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : json_decode($notification->data, true);
                        $isUnread = is_null($notification->read_at);
                    @endphp
                    <button
                        type="button"
                        wire:key="notif-{{ $notification->id }}"
                        wire:click="markAsRead('{{ $notification->id }}')"
                        class="hallmark-control p-3.5 flex items-start gap-3 cursor-pointer transition-colors text-left w-full {{ $isUnread ? 'bg-md-primary-container/30 hover:bg-md-primary-container/50' : 'bg-md-surface-container-lowest hover:bg-md-surface-container-low' }}"
                    >
                        {{-- Icon Type --}}
                        <div class="shrink-0 mt-0.5">
                            @if ($notification->type === 'dokumen_menunggu_tindakan')
                                <div class="w-8 h-8 rounded-lg bg-md-warning-container text-md-on-warning-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @elseif ($notification->type === 'anggaran_berubah_status')
                                <div class="w-8 h-8 rounded-lg bg-md-error-container text-md-on-error-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                            @elseif ($notification->type === 'ump_tenggat')
                                <div class="w-8 h-8 rounded-lg bg-md-warning-container text-md-on-warning-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            @elseif ($notification->type === 'permohonan_tertunda')
                                <div class="w-8 h-8 rounded-lg bg-md-secondary-container text-md-on-secondary-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @elseif (in_array($notification->type, ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'], true))
                                <div class="w-8 h-8 rounded-lg bg-md-primary-container text-md-on-primary-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </div>
                            @else
                                <div class="w-8 h-8 rounded-lg bg-md-tertiary-container text-md-on-tertiary-container flex items-center justify-center">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            @endif
                        </div>

                        {{-- Text Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                <p class="text-xs font-semibold text-md-on-surface truncate">
                                    {{ $data['judul'] ?? 'Pemberitahuan' }}
                                </p>
                                @if ($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-md-primary shrink-0" aria-label="Belum dibaca"></span>
                                @endif
                            </div>
                            <p class="text-xs text-md-on-surface-variant leading-snug line-clamp-2">
                                {{ $data['pesan'] ?? '' }}
                            </p>
                            <span class="text-[11px] text-md-on-surface-variant mt-1 block">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </button>
                @empty
                    <div class="py-10 px-4 text-center">
                        <p class="text-xs text-md-on-surface-variant font-medium">Belum ada notifikasi</p>
                    </div>
                @endforelse
            </div>

            {{-- Footer Panel Ringkas: Notifikasi Browser --}}
            <div class="px-4 py-3 bg-md-surface-container-low border-t border-md-outline-variant/80 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-md-on-surface">Notifikasi Browser</p>
                    <p class="text-[11px] text-md-on-surface-variant truncate">
                        <template x-if="!push.supported">
                            <span>Tidak didukung browser ini</span>
                        </template>
                        <template x-if="push.supported && !push.secureContext">
                            <span class="text-md-on-warning-container font-semibold">Butuh HTTPS / localhost</span>
                        </template>
                        <template x-if="push.supported && push.secureContext && !push.serverEnabled">
                            <span class="text-md-on-surface-variant">Dinonaktifkan sistem</span>
                        </template>
                        <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission === 'denied'">
                            <span class="text-md-error font-semibold">Diblokir browser</span>
                        </template>
                        <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && push.subscribed">
                            <span class="text-md-tertiary font-semibold">Aktif (Background Push)</span>
                        </template>
                        <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && !push.subscribed">
                            <span class="text-md-on-warning-container font-semibold">Belum Aktif</span>
                        </template>
                    </p>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <template x-if="push.supported && push.secureContext && push.serverEnabled && push.permission !== 'denied' && !push.subscribed">
                        <button
                            type="button"
                            @click="window.SigmaPush?.enable()"
                            :disabled="push.busy"
                            class="hallmark-control px-3 py-1.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-[11px] font-semibold transition-colors cursor-pointer"
                        >
                            Aktifkan
                        </button>
                    </template>
                    <template x-if="push.supported && push.secureContext && push.serverEnabled && push.subscribed">
                        <button
                            type="button"
                            @click="window.SigmaPush?.sendTest()"
                            :disabled="push.busy"
                            class="hallmark-control px-3 py-1.5 rounded-full bg-md-tertiary hover:bg-md-tertiary-hover text-md-on-tertiary text-[11px] font-semibold transition-colors cursor-pointer"
                        >
                            Tes Notif
                        </button>
                    </template>
                    <a
                        href="{{ route('profile') }}"
                        wire:navigate
                        @click="$wire.closeDropdown()"
                        class="hallmark-control px-3 py-1.5 rounded-lg border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container text-md-on-surface text-[11px] font-semibold transition-colors"
                    >
                        Kelola
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
