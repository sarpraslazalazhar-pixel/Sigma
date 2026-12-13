<div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = !open"
        class="hallmark-control inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest px-3 py-1.5 text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer whitespace-nowrap"
        aria-haspopup="true"
        aria-label="Tahun Anggaran {{ $selectedYear?->tahun ?? 'belum dipilih' }}{{ $selectedYear ? ', '.ucfirst($selectedYear->status) : '' }}"
        :aria-expanded="open"
    >
        <span class="inline-flex items-center gap-1.5">
            <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="tabular-nums">TA {{ $selectedYear?->tahun ?? '-' }}</span>
        </span>

        @if ($selectedYear)
            @if ($selectedYear->status === 'aktif')
                <span class="hidden sm:inline-flex rounded-sm bg-md-tertiary-container px-2 py-0.5 text-[11px] font-semibold text-md-on-tertiary-container">
                    Aktif
                </span>
            @elseif ($selectedYear->status === 'draft')
                <span class="hidden sm:inline-flex rounded-sm bg-md-warning-container px-2 py-0.5 text-[11px] font-semibold text-md-on-warning-container">
                    Draft
                </span>
            @else
                <span class="hidden sm:inline-flex rounded-sm bg-md-surface-container px-2 py-0.5 text-[11px] font-semibold text-md-on-surface-variant">
                    Ditutup
                </span>
            @endif
        @endif

        <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-on-surface-variant transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 mt-2 w-56 rounded-2xl bg-md-surface-container-lowest border border-md-outline-variant shadow-lg py-1.5 z-50"
        style="display: none;"
    >
        <div class="px-3.5 py-2 text-xs font-semibold text-md-on-surface-variant border-b border-md-outline-variant/70">
            Pilih Tahun Anggaran
        </div>

        <div class="max-h-60 overflow-y-auto py-1">
            @foreach ($years as $year)
                <button
                    type="button"
                    wire:click="switchYear({{ $year->id }})"
                    @click="open = false"
                    class="hallmark-control w-full min-h-[44px] sm:min-h-[38px] text-left px-3.5 py-2 text-xs flex items-center justify-between transition-colors cursor-pointer {{ $year->id === $selectedYearId ? 'bg-md-primary-container/70 text-md-on-primary-container font-semibold' : 'text-md-on-surface hover:bg-md-surface-container-low' }}"
                >
                    <span class="inline-flex items-center gap-2">
                        @if ($year->id === $selectedYearId)
                            <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            <span class="w-3.5 h-3.5 shrink-0"></span>
                        @endif
                        <span class="tabular-nums">TA {{ $year->tahun }}</span>
                    </span>

                    @if ($year->status === 'aktif')
                        <span class="rounded-sm bg-md-tertiary-container px-2 py-0.5 text-[11px] font-medium text-md-on-tertiary-container">
                            Aktif
                        </span>
                    @elseif ($year->status === 'draft')
                        <span class="rounded-sm bg-md-warning-container px-2 py-0.5 text-[11px] font-medium text-md-on-warning-container">
                            Draft
                        </span>
                    @else
                        <span class="rounded-sm bg-md-surface-container px-2 py-0.5 text-[11px] font-medium text-md-on-surface-variant">
                            Ditutup
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>
</div>
