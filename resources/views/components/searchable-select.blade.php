@props([
    'placeholder' => 'Pilih opsi...',
    'options' => [],
    'nullable' => true,
    'nullLabel' => 'Semua Pilihan',
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'disabled' => false,
])

@php
    $wireModel = $attributes->wire('model');
    $wireProperty = $wireModel->value();

    $normalizedOptions = collect($options)->map(function ($opt) {
        if (is_array($opt)) {
            $val = $opt['value'] ?? $opt['id'] ?? '';
            $sub = $opt['sub'] ?? $opt['kode'] ?? $opt['jabatan'] ?? '';
            $label = $opt['label'] ?? $opt['nama'] ?? $opt['name'] ?? '';
            return [
                'value' => (string) $val,
                'label' => (string) $label,
                'sub' => (string) $sub,
            ];
        } elseif (is_object($opt)) {
            $val = $opt->value ?? $opt->id ?? '';
            $sub = $opt->sub ?? $opt->kode ?? $opt->jabatan ?? '';
            $label = $opt->label ?? $opt->nama ?? $opt->name ?? '';
            return [
                'value' => (string) $val,
                'label' => (string) $label,
                'sub' => (string) $sub,
            ];
        }
        return [
            'value' => (string) $opt,
            'label' => (string) $opt,
            'sub' => '',
        ];
    })->values();
@endphp

<div
    x-data="{
        open: false,
        search: '',
        selected: @if($wireProperty) @entangle($attributes->wire('model')) @else null @endif,
        options: {{ Js::from($normalizedOptions) }},
        nullable: {{ $nullable ? 'true' : 'false' }},
        nullLabel: '{{ $nullLabel }}',
        placeholder: '{{ $placeholder }}',
        dropUp: false,

        get selectedOption() {
            if (this.selected === null || this.selected === '' || this.selected === undefined) {
                return null;
            }
            return this.options.find(o => String(o.value) === String(this.selected)) || null;
        },

        get displayLabel() {
            if (!this.selectedOption) {
                return this.nullable && this.nullLabel ? this.nullLabel : this.placeholder;
            }
            if (this.selectedOption.sub && this.selectedOption.sub !== '') {
                const sub = this.selectedOption.sub;
                if (sub.length <= 15 && !sub.includes(' ')) {
                    return sub + ' - ' + this.selectedOption.label;
                }
                return this.selectedOption.label + ' - ' + sub;
            }
            return this.selectedOption.label;
        },

        get isSelected() {
            return this.selected !== null && this.selected !== '' && this.selected !== undefined;
        },

        get filteredOptions() {
            if (!this.search || this.search.trim() === '') {
                return this.options;
            }
            const s = this.search.toLowerCase().trim();
            return this.options.filter(o => {
                const labelMatch = o.label && o.label.toLowerCase().includes(s);
                const subMatch = o.sub && o.sub.toLowerCase().includes(s);
                return labelMatch || subMatch;
            });
        },

        select(val) {
            this.selected = val;
            this.open = false;
            this.search = '';
        },

        clear() {
            this.selected = null;
            this.open = false;
            this.search = '';
        },

        toggle() {
            if ({{ $disabled ? 'true' : 'false' }}) return;
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => {
                    const rect = this.$el.getBoundingClientRect();
                    const spaceBelow = window.innerHeight - rect.bottom;
                    this.dropUp = spaceBelow < 260 && rect.top > 260;
                    this.$refs.searchInput && this.$refs.searchInput.focus();
                });
            }
        }
    }"
    @click.outside="open = false"
    @keydown.escape="open = false"
    class="relative w-full text-xs"
    {{ $attributes->whereDoesntStartWith('wire:model') }}
>
    {{-- Trigger Button --}}
    <button
        type="button"
        @click="toggle()"
        :disabled="{{ $disabled ? 'true' : 'false' }}"
        class="hallmark-field w-full text-left rounded-xl bg-md-surface-container-lowest min-h-[44px] py-2.5 px-3 text-md-on-surface flex items-center justify-between gap-2 {{ $disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer hover:bg-md-surface-container-low/50' }}"
        aria-haspopup="listbox"
        :aria-expanded="open"
    >
        <span
            class="truncate"
            :class="!isSelected ? 'text-md-on-surface-variant' : 'text-md-on-surface font-medium'"
            x-text="displayLabel"
        ></span>

        <div class="flex items-center gap-1 shrink-0 text-md-on-surface-variant">
            <template x-if="nullable && isSelected">
                <span
                    @click.stop="clear()"
                    class="p-1 hover:text-md-on-surface rounded-md hover:bg-md-surface-container transition-colors cursor-pointer"
                    title="Hapus pilihan"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </span>
            </template>
            <svg
                aria-hidden="true"
                class="w-4 h-4 transition-transform duration-150"
                :class="open ? 'rotate-180' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </button>

    {{-- Dropdown Menu Popover --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute left-0 right-0 bg-md-surface-container-lowest rounded-xl shadow-lg border border-md-outline-variant z-50 overflow-hidden"
        :class="dropUp ? 'bottom-full mb-1.5' : 'top-full mt-1.5'"
        style="display: none;"
    >
        {{-- Search Input inside Dropdown --}}
        <div class="p-2 border-b border-md-outline-variant/70 bg-md-surface-container-low">
            <div class="relative flex items-center">
                <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-on-surface-variant absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    x-ref="searchInput"
                    x-model="search"
                    type="text"
                    placeholder="{{ $searchPlaceholder }}"
                    class="hallmark-field w-full text-xs rounded-lg bg-md-surface-container-lowest pl-8 pr-7 py-1.5 text-md-on-surface"
                    @keydown.enter.prevent="if (filteredOptions.length > 0) { select(filteredOptions[0].value); }"
                />
                <button
                    type="button"
                    x-show="search.length > 0"
                    @click="search = ''; $refs.searchInput.focus();"
                    aria-label="Hapus pencarian"
                    class="absolute right-2 text-md-on-surface-variant hover:text-md-on-surface cursor-pointer"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Options Scrollable List --}}
        <div class="max-h-56 overflow-y-auto divide-y divide-md-outline-variant/40 p-1">
            {{-- Nullable Default Option --}}
            @if ($nullable)
                <div
                    @click="clear()"
                    class="px-2.5 py-2 rounded-lg cursor-pointer transition-colors flex items-center justify-between text-md-on-surface-variant hover:bg-md-surface-container-low"
                    :class="!isSelected ? 'bg-md-primary-container/60 font-semibold text-md-on-primary-container' : ''"
                >
                    <span>{{ $nullLabel }}</span>
                    <template x-if="!isSelected">
                        <svg aria-hidden="true" class="w-3.5 h-3.5 text-md-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </template>
                </div>
            @endif

            {{-- Filtered Options --}}
            <template x-for="opt in filteredOptions" :key="opt.value">
                <div
                    @click="select(opt.value)"
                    class="px-2.5 py-2 rounded-lg cursor-pointer transition-colors hover:bg-md-surface-container-low"
                    :class="String(selected) === String(opt.value) ? 'bg-md-primary-container/60' : ''"
                >
                    <div class="flex items-center justify-between w-full min-w-0 gap-2 py-0.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span
                                    class="text-xs truncate font-medium"
                                    :class="String(selected) === String(opt.value) ? 'text-md-on-primary-container font-semibold' : 'text-md-on-surface'"
                                    x-text="opt.label"
                                ></span>
                                <template x-if="opt.sub && opt.sub.length <= 15 && !opt.sub.includes(' ')">
                                    <span
                                        class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded-sm bg-md-surface-container text-md-primary shrink-0"
                                        x-text="opt.sub"
                                    ></span>
                                </template>
                            </div>
                            <template x-if="opt.sub && (opt.sub.length > 15 || opt.sub.includes(' '))">
                                <span class="text-[11px] text-md-on-surface-variant block truncate mt-0.5" x-text="opt.sub"></span>
                            </template>
                        </div>

                        <template x-if="String(selected) === String(opt.value)">
                            <svg aria-hidden="true" class="w-4 h-4 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Empty State --}}
            <div
                x-show="filteredOptions.length === 0"
                class="py-6 px-3 text-center text-md-on-surface-variant text-xs"
            >
                Tidak ada pilihan yang cocok dengan pencarian
            </div>
        </div>
    </div>
</div>
