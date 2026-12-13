@php
    $events = $history['events'] ?? [];
    $revisionCount = (int) ($history['revision_count'] ?? 0);
    $editCount = (int) ($history['edit_count'] ?? 0);
    $compact = $compact ?? false;
    $headingTag = $headingTag ?? 'h3';
    $headingId = $headingId ?? null;
@endphp

<div class="{{ $compact ? 'space-y-3' : 'space-y-4' }}">
    <div class="flex flex-wrap items-baseline justify-between gap-2 pb-2.5 border-b border-md-outline-variant/80">
        <div class="min-w-0">
            <{{ $headingTag }} @if ($headingId) id="{{ $headingId }}" @endif class="{{ $compact ? 'text-xs' : 'text-sm' }} font-semibold text-md-primary">
                Riwayat Permohonan &amp; Jejak Revisi
            </{{ $headingTag }}>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs shrink-0 tabular-nums">
            <span class="text-md-on-surface-variant">
                {{ count($events) }} catatan
            </span>
            @if ($revisionCount > 0)
                <span class="inline-flex items-center rounded-sm bg-md-warning-container px-2 py-0.5 font-semibold text-md-on-warning-container">
                    {{ $revisionCount }} kali revisi
                </span>
            @endif
            @if ($editCount > 0)
                <span class="inline-flex items-center rounded-sm bg-md-primary-container px-2 py-0.5 font-medium text-md-on-primary-container">
                    {{ $editCount }} kali ubah data
                </span>
            @endif
        </div>
    </div>

    @if (empty($events))
        <p class="py-4 text-xs text-md-on-surface-variant">
            Belum ada catatan riwayat pada permohonan ini.
        </p>
    @else
        <ol class="relative border-l border-md-outline-variant/90 ml-2.5 space-y-5">
            @foreach ($events as $index => $event)
                @php
                    $dotBg = match ($event['tone'] ?? 'neutral') {
                        'success' => 'bg-md-tertiary',
                        'warning' => 'bg-md-warning',
                        'error' => 'bg-md-error',
                        'info' => 'bg-md-primary',
                        default => 'bg-md-secondary',
                    };
                    $cycleClass = match ($event['tone'] ?? 'neutral') {
                        'success' => 'text-md-tertiary bg-md-tertiary-container/70',
                        'warning' => 'text-md-on-warning-container bg-md-warning-container',
                        'error' => 'text-md-on-error-container bg-md-error-container',
                        'info' => 'text-md-on-primary-container bg-md-primary-container/80',
                        default => 'text-md-on-surface-variant bg-md-surface-container',
                    };
                @endphp
                <li class="relative pl-5">
                    <span
                        aria-hidden="true"
                        class="absolute -left-[5px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-md-surface-container-lowest {{ $dotBg }}"
                    ></span>

                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="text-xs sm:text-sm font-semibold text-md-on-surface">
                                    {{ $event['title'] }}
                                </span>
                                @if (! empty($event['cycle']))
                                    <span class="inline-flex items-center rounded-sm px-1.5 py-0.5 text-[11px] font-medium tabular-nums {{ $cycleClass }}">
                                        Siklus {{ $event['cycle'] }}
                                    </span>
                                @endif
                                @if (! empty($event['signature_pending']))
                                    <span class="inline-flex items-center rounded-sm bg-md-warning-container px-1.5 py-0.5 text-[11px] font-semibold text-md-on-warning-container">
                                        Menunggu TTD {{ $event['expected_signer'] }}
                                    </span>
                                @endif
                            </div>

                            @if (! empty($event['timestamp']))
                                <time
                                    datetime="{{ $event['timestamp']->toIso8601String() }}"
                                    class="text-[11px] text-md-on-surface-variant tabular-nums shrink-0"
                                >
                                    {{ $event['timestamp']->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </time>
                            @endif
                        </div>

                        <p class="text-xs text-md-on-surface-variant">
                            <span class="font-medium text-md-on-surface">{{ $event['actor_name'] }}</span>
                            @if (! empty($event['actor_role']))
                                <span class="ml-1">({{ $event['actor_role'] }})</span>
                            @endif
                        </p>

                        @if (! empty($event['note']))
                            <blockquote class="rounded-lg bg-md-surface-container-low px-3 py-2 text-xs text-md-on-surface whitespace-pre-wrap break-words">
                                {{ $event['note'] }}
                            </blockquote>
                        @endif

                        @if (! empty($event['changes']))
                            <dl class="divide-y divide-md-outline-variant/50 rounded-lg border border-md-outline-variant/70 bg-md-surface-container-low/50 px-3 text-xs">
                                @foreach ($event['changes'] as $change)
                                    <div class="flex flex-col gap-0.5 py-2 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
                                        <dt class="text-[11px] font-medium text-md-on-surface-variant shrink-0">
                                            {{ $change['label'] }}
                                        </dt>
                                        <dd class="text-xs text-md-on-surface break-words tabular-nums sm:text-right">
                                            @if ($change['from'] !== null && $change['to'] !== null)
                                                <del class="text-md-on-surface-variant mr-1.5"><span class="sr-only">Sebelumnya </span>{{ $change['from'] }}</del>
                                                <ins class="no-underline font-semibold text-md-primary"><span class="sr-only">Menjadi </span>{{ $change['to'] }}</ins>
                                            @elseif ($change['to'] !== null)
                                                <ins class="no-underline font-semibold text-md-primary">{{ $change['to'] }}</ins>
                                            @else
                                                <del class="text-md-on-surface-variant">{{ $change['from'] }}</del>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
