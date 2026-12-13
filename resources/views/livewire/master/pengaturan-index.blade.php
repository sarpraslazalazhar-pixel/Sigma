<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Pengaturan Sistem
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Kelompok parameter</dt>
                    <dd class="font-mono font-semibold text-md-on-surface tabular-nums">{{ count($groups) }}</dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Total pengaturan</dt>
                    <dd class="font-mono font-semibold text-md-on-surface tabular-nums">{{ collect($groups)->flatten(1)->count() }}</dd>
                </div>
            </dl>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="resetToDefaults"
                wire:confirm="Yakin ingin mengembalikan semua pengaturan ke nilai default awal sistem?"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Reset ke Default</span>
            </button>

            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Simpan Pengaturan</span>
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

    {{-- Setting Groups --}}
    <div class="space-y-5">
        @foreach ($groups as $groupName => $entries)
            <section class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
                <div class="flex items-center justify-between gap-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/70 px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-md-primary">
                        {{ $groupName }}
                    </h2>
                    <span class="font-mono text-[11px] font-medium text-md-on-surface-variant tabular-nums">
                        {{ count($entries) }} parameter
                    </span>
                </div>

                <div class="divide-y divide-md-outline-variant/65">
                    @foreach ($entries as $entry)
                        @php $fieldId = 'setting-' . str_replace('.', '-', $entry['key']); @endphp
                        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="max-w-xl min-w-0">
                                <label for="{{ $fieldId }}" class="block text-xs sm:text-sm font-semibold text-md-on-surface">
                                    {{ $entry['label'] }}
                                </label>
                                @if (isset($entry['hint']))
                                    <p class="text-xs text-md-on-surface-variant mt-0.5 leading-relaxed">
                                        {{ $entry['hint'] }}
                                    </p>
                                @endif
                                @error('values.' . $entry['key'])
                                    <p role="alert" class="text-xs text-md-error mt-1 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="w-full sm:w-64 shrink-0">
                                @if ($entry['type'] === 'select')
                                    <select
                                        id="{{ $fieldId }}"
                                        wire:model="values.{{ $entry['key'] }}"
                                        @error('values.' . $entry['key']) aria-invalid="true" @enderror
                                        class="hallmark-field w-full min-h-[44px] px-3.5 rounded-xl bg-md-surface-container-lowest text-xs sm:text-sm text-md-on-surface"
                                    >
                                        @foreach ($entry['options'] as $option)
                                            <option value="{{ $option }}">
                                                {{ ucfirst(str_replace('_', ' ', $option)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input
                                        id="{{ $fieldId }}"
                                        type="number"
                                        wire:model="values.{{ $entry['key'] }}"
                                        placeholder="{{ $entry['default'] }}"
                                        @error('values.' . $entry['key']) aria-invalid="true" @enderror
                                        class="hallmark-field block w-full min-h-[44px] px-3.5 py-2 rounded-xl bg-md-surface-container-lowest text-xs sm:text-sm font-mono tabular-nums text-md-on-surface"
                                    />
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Bottom Action Bar --}}
    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1">
        <button
            type="button"
            wire:click="resetToDefaults"
            wire:confirm="Yakin ingin mengembalikan semua pengaturan ke nilai default awal sistem?"
            class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer"
        >
            <svg aria-hidden="true" class="w-4 h-4 text-md-on-surface-variant shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span>Reset ke Default</span>
        </button>

        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
        >
            <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>Simpan Pengaturan</span>
        </button>
    </div>
</div>
