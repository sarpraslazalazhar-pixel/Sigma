@php
    $activeYear = $years->firstWhere('status', 'aktif');
    $draftYearCount = $years->where('status', 'draft')->count();
@endphp

<div class="space-y-5">
    {{-- Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-md-outline-variant pb-4">
        <div class="min-w-0 space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-md-primary">
                Kelola Tahun Anggaran
            </h1>
            <dl class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-md-on-surface-variant">
                <div class="flex items-baseline gap-1.5">
                    <dt>Tahun aktif</dt>
                    <dd class="font-mono font-semibold text-md-tertiary tabular-nums">
                        {{ $activeYear ? 'TA ' . $activeYear->tahun : 'Belum ada' }}
                    </dd>
                </div>
                <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                <div class="flex items-baseline gap-1.5">
                    <dt>Total periode</dt>
                    <dd class="font-mono font-semibold text-md-on-surface tabular-nums">{{ $years->count() }}</dd>
                </div>
                @if ($draftYearCount > 0)
                    <span aria-hidden="true" class="hidden sm:inline-block h-3 w-px bg-md-outline-variant"></span>
                    <div class="flex items-baseline gap-1.5">
                        <dt>Draft</dt>
                        <dd class="font-mono font-semibold text-md-on-warning-container tabular-nums">{{ $draftYearCount }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="openRolloverModal"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest hover:bg-md-surface-container-low text-md-on-surface text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 text-md-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
                <span>Rollover Anggaran</span>
            </button>

            <button
                type="button"
                wire:click="openCreateModal"
                class="hallmark-control min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer w-full sm:w-auto whitespace-nowrap"
            >
                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Tahun Baru</span>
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

    {{-- Main Ledger Surface --}}
    <div class="overflow-hidden rounded-2xl border border-md-outline-variant bg-md-surface-container-lowest">
        <div wire:loading.block wire:target="activateYear,closeYear,saveYear,executeRollover" role="status" class="w-full border-b border-md-outline-variant bg-md-surface-container-low px-5 py-2.5 text-xs font-medium text-md-on-surface-variant">
            Memperbarui data tahun anggaran...
        </div>

        {{-- VIEW 1: TAMPILAN MOBILE (< 1024px) --}}
        <ul class="divide-y divide-md-outline-variant/75 lg:hidden">
            @foreach ($years as $y)
                <li wire:key="ta-mobile-{{ $y->id }}" class="p-4 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="font-mono text-base font-bold text-md-primary tabular-nums">
                                TA {{ $y->tahun }}
                            </span>
                            @if ($y->status === 'aktif')
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                    Aktif
                                </span>
                            @elseif ($y->status === 'draft')
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                    Draft
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-surface-variant">
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-outline"></span>
                                    Ditutup
                                </span>
                            @endif
                        </div>

                        <span class="font-mono text-xs text-md-on-surface-variant tabular-nums">
                            {{ $y->kode_anggaran_count }} pos terdaftar
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-2 flex-wrap pt-1 border-t border-md-outline-variant/60">
                        @if ($y->status === 'draft')
                            <button
                                type="button"
                                wire:click="openRolloverModal({{ $y->id }})"
                                class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors cursor-pointer"
                            >
                                Rollover
                            </button>
                        @endif
                        @if ($y->status !== 'aktif')
                            <button
                                type="button"
                                wire:click="activateYear({{ $y->id }})"
                                class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-tertiary-container bg-md-tertiary-container hover:bg-md-tertiary hover:text-md-on-tertiary transition-colors cursor-pointer"
                            >
                                Aktifkan
                            </button>
                        @endif
                        @if ($y->status !== 'ditutup')
                            <button
                                type="button"
                                wire:click="closeYear({{ $y->id }})"
                                class="hallmark-control min-h-[44px] px-3.5 py-2 rounded-xl text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                Tutup
                            </button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- VIEW 2: TAMPILAN DESKTOP (>= 1024px) --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse text-left text-xs">
                <thead class="border-b border-md-outline-variant bg-md-surface-container-low/70 text-xs font-medium text-md-on-surface-variant">
                    <tr>
                        <th scope="col" class="py-3 pl-5 pr-3 w-[22%]">Tahun Anggaran</th>
                        <th scope="col" class="py-3 px-3 w-[28%]">Jumlah Pos Anggaran</th>
                        <th scope="col" class="py-3 px-3 w-[20%]">Status</th>
                        <th scope="col" class="py-3 pl-3 pr-5 text-right w-[30%]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-md-outline-variant/70">
                    @foreach ($years as $y)
                        <tr wire:key="ta-desktop-{{ $y->id }}" class="hover:bg-md-surface-container-low/55 transition-colors">
                            <td class="py-3.5 pl-5 pr-3 font-mono font-bold text-md-primary text-sm tabular-nums">
                                TA {{ $y->tahun }}
                            </td>
                            <td class="py-3.5 px-3 text-md-on-surface-variant font-mono tabular-nums">
                                {{ $y->kode_anggaran_count }} pos terdaftar
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if ($y->status === 'aktif')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-tertiary">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-tertiary"></span>
                                        Aktif
                                    </span>
                                @elseif ($y->status === 'draft')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-warning-container">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-warning"></span>
                                        Draft
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-md-on-surface-variant">
                                        <span aria-hidden="true" class="h-2 w-2 rounded-full bg-md-outline"></span>
                                        Ditutup
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    @if ($y->status === 'draft')
                                        <button
                                            type="button"
                                            wire:click="openRolloverModal({{ $y->id }})"
                                            class="hallmark-control min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold text-md-on-primary-container bg-md-primary-container hover:bg-md-secondary-container transition-colors cursor-pointer"
                                            title="Rollover pos anggaran ke tahun ini"
                                        >
                                            Rollover
                                        </button>
                                    @endif
                                    @if ($y->status !== 'aktif')
                                        <button
                                            type="button"
                                            wire:click="activateYear({{ $y->id }})"
                                            class="hallmark-control min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold text-md-on-tertiary-container bg-md-tertiary-container hover:bg-md-tertiary hover:text-md-on-tertiary transition-colors cursor-pointer"
                                        >
                                            Aktifkan
                                        </button>
                                    @endif
                                    @if ($y->status !== 'ditutup')
                                        <button
                                            type="button"
                                            wire:click="closeYear({{ $y->id }})"
                                            class="hallmark-control min-h-[38px] px-3 py-1.5 rounded-lg text-xs font-semibold text-md-on-surface border border-md-outline-variant bg-md-surface-container-lowest hover:bg-md-surface-container-low transition-colors cursor-pointer"
                                        >
                                            Tutup
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL TAMBAH TAHUN ANGGARAN --}}
    @if ($showModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-ta-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg max-w-sm w-full overflow-hidden"
                @click.outside="$wire.set('showModal', false)"
            >
                <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3">
                    <h2 id="modal-ta-title" class="text-base font-bold text-md-primary">
                        Tambah Tahun Anggaran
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

                <form wire:submit="saveYear" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div>
                        <label for="form_tahun" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Tahun (4 Digit) *
                        </label>
                        <input
                            type="number"
                            id="form_tahun"
                            wire:model="form_tahun"
                            min="2020"
                            max="2100"
                            @error('form_tahun') aria-invalid="true" @enderror
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-sm font-mono font-bold tabular-nums text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                            required
                        />
                        @error('form_tahun')
                            <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="form_status" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                            Status Awal
                        </label>
                        <select
                            id="form_status"
                            wire:model="form_status"
                            class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                        >
                            <option value="draft">Draft (Perencanaan)</option>
                            <option value="aktif">Aktif (Operasional)</option>
                        </select>
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Jika dipilih Aktif, tahun anggaran lain yang sedang aktif akan otomatis beralih ke status draft.
                        </p>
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
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL ROLLOVER ANGGARAN --}}
    @if ($showRolloverModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-rollover-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-md-scrim"
        >
            <div
                class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg {{ $rolloverStep === 2 ? 'max-w-5xl' : 'max-w-lg' }} w-full max-h-[92vh] flex flex-col overflow-hidden transition-all"
                @click.outside="$wire.set('showRolloverModal', false)"
            >
                @if ($rolloverStep === 1)
                    <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3 shrink-0">
                        <div>
                            <h2 id="modal-rollover-title" class="text-base font-bold text-md-primary">
                                Budget Rollover Wizard
                            </h2>
                            <p class="text-xs text-md-on-surface-variant mt-0.5">
                                Langkah 1 dari 2 · Pilih tahun sumber, tahun tujuan, dan skema awal.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeRolloverModal"
                            aria-label="Tutup wizard rollover"
                            class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer shrink-0"
                        >
                            <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit="generateRolloverPreview" action="#" onsubmit="return false;" class="flex flex-col flex-1 overflow-hidden">
                        <div class="p-6 overflow-y-auto space-y-4 flex-1">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="rolloverSourceId" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                        Tahun Sumber *
                                    </label>
                                    <select
                                        id="rolloverSourceId"
                                        wire:model="rolloverSourceId"
                                        @error('rolloverSourceId') aria-invalid="true" @enderror
                                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                    >
                                        <option value="">Pilih Sumber</option>
                                        @foreach ($years as $src)
                                            <option value="{{ $src->id }}">
                                                TA {{ $src->tahun }} ({{ ucfirst($src->status) }} - {{ $src->kode_anggaran_count }} pos)
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('rolloverSourceId')
                                        <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="rolloverTargetId" class="block text-xs font-medium text-md-on-surface-variant mb-1">
                                        Tahun Tujuan (Harus Draft) *
                                    </label>
                                    <select
                                        id="rolloverTargetId"
                                        wire:model="rolloverTargetId"
                                        @error('rolloverTargetId') aria-invalid="true" @enderror
                                        class="hallmark-field w-full min-h-[44px] rounded-xl text-xs text-md-on-surface px-3 py-2 bg-md-surface-container-lowest"
                                    >
                                        <option value="">Pilih Tujuan</option>
                                        @foreach ($years->where('status', 'draft') as $tgt)
                                            <option value="{{ $tgt->id }}">
                                                TA {{ $tgt->tahun }} (Draft)
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('rolloverTargetId')
                                        <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <fieldset>
                                <legend class="block text-xs font-medium text-md-on-surface-variant mb-2">
                                    Skema Salin Alokasi Nominal *
                                </legend>
                                <div class="space-y-2">
                                    <label class="flex items-start gap-3 p-3 rounded-xl border border-md-outline-variant hover:bg-md-surface-container-low cursor-pointer transition-colors {{ $rolloverScheme === 'zero' ? 'bg-md-primary-container/25 border-md-primary' : '' }}">
                                        <input type="radio" wire:model.live="rolloverScheme" value="zero" class="mt-0.5 accent-md-primary">
                                        <div>
                                            <span class="text-xs font-semibold text-md-on-surface block">Salin Struktur Saja (Zero-Based)</span>
                                            <span class="text-[11px] text-md-on-surface-variant">Seluruh pohon kode anggaran disalin, namun plafon awal diatur menjadi Rp 0.</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 rounded-xl border border-md-outline-variant hover:bg-md-surface-container-low cursor-pointer transition-colors {{ $rolloverScheme === 'full' ? 'bg-md-primary-container/25 border-md-primary' : '' }}">
                                        <input type="radio" wire:model.live="rolloverScheme" value="full" class="mt-0.5 accent-md-primary">
                                        <div>
                                            <span class="text-xs font-semibold text-md-on-surface block">Salin Plafon 100% (Identik)</span>
                                            <span class="text-[11px] text-md-on-surface-variant">Plafon awal tahun tujuan disamakan persis dengan plafon efektif tahun sumber.</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 rounded-xl border border-md-outline-variant hover:bg-md-surface-container-low cursor-pointer transition-colors {{ $rolloverScheme === 'percentage' ? 'bg-md-primary-container/25 border-md-primary' : '' }}">
                                        <input type="radio" wire:model.live="rolloverScheme" value="percentage" class="mt-0.5 accent-md-primary">
                                        <div class="flex-1">
                                            <span class="text-xs font-semibold text-md-on-surface block">Salin + Penyesuaian Persentase (%)</span>
                                            <span class="text-[11px] text-md-on-surface-variant">Terapkan penyesuaian untuk seluruh pos leaf (misal: 10 untuk +10%, atau -5 untuk -5%).</span>
                                            @if ($rolloverScheme === 'percentage')
                                                <div class="mt-2 flex items-center gap-2">
                                                    <input
                                                        type="number"
                                                        step="0.1"
                                                        wire:model="rolloverPercentage"
                                                        placeholder="+5 atau -10"
                                                        @error('rolloverPercentage') aria-invalid="true" @enderror
                                                        class="hallmark-field w-32 min-h-[44px] rounded-xl text-xs px-3 py-2 font-mono font-bold tabular-nums bg-md-surface-container-lowest text-md-on-surface"
                                                    />
                                                    <span class="text-xs text-md-on-surface-variant font-semibold">%</span>
                                                </div>
                                                @error('rolloverPercentage')
                                                    <p role="alert" class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                    </label>
                                </div>
                            </fieldset>
                        </div>

                        <div class="px-6 py-4 border-t border-md-outline-variant/80 flex items-center justify-end gap-2.5 bg-md-surface-container-low/70 shrink-0">
                            <button
                                type="button"
                                wire:click="closeRolloverModal"
                                class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                            >
                                <span>Lanjutkan ke Preview</span>
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </div>
                    </form>
                @else
                    {{-- STEP 2: PREVIEW & EDIT PER-ITEM --}}
                    @php
                        $srcYear = $years->firstWhere('id', $rolloverSourceId);
                        $tgtYear = $years->firstWhere('id', $rolloverTargetId);
                        $schemeName = match ($rolloverScheme) {
                            'zero' => 'Zero-Based (Rp 0)',
                            'full' => 'Salin Plafon 100%',
                            'percentage' => 'Penyesuaian (' . ((float) $rolloverPercentage >= 0 ? '+' : '') . $rolloverPercentage . '%)',
                            default => $rolloverScheme,
                        };
                        $metrics = $this->previewMetrics;
                    @endphp
                    <div class="px-6 py-4 border-b border-md-outline-variant/80 flex items-center justify-between gap-3 shrink-0 bg-md-surface-container-lowest">
                        <div class="min-w-0">
                            <h2 id="modal-rollover-title" class="text-base font-bold text-md-primary">
                                Pratinjau & Edit Rollover Anggaran
                            </h2>
                            <p class="text-xs text-md-on-surface-variant mt-0.5">
                                TA {{ $srcYear?->tahun }} &rarr; TA {{ $tgtYear?->tahun }} · Skema: <span class="font-medium text-md-on-surface">{{ $schemeName }}</span> · <span class="font-mono font-semibold text-md-on-surface tabular-nums">{{ $metrics['total'] }}</span> pos leaf
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                wire:click="previousRolloverStep"
                                class="hallmark-control min-h-[44px] lg:min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                </svg>
                                <span class="hidden sm:inline">Kembali ke Pengaturan</span>
                                <span class="sm:hidden">Kembali</span>
                            </button>
                            <button
                                type="button"
                                wire:click="closeRolloverModal"
                                aria-label="Tutup dialog rollover"
                                class="hallmark-control min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- SEARCH & FILTER BAR --}}
                    <div class="px-6 py-3 border-b border-md-outline-variant/80 bg-md-surface-container-low/70 shrink-0 space-y-2.5">
                        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-2.5">
                            {{-- Filter Rail (Semua far-left) --}}
                            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-md-surface-container p-1 shrink-0" role="tablist" aria-label="Filter status rollover">
                                <button
                                    type="button"
                                    wire:click="$set('previewFilter', 'all')"
                                    role="tab"
                                    aria-selected="{{ $previewFilter === 'all' ? 'true' : 'false' }}"
                                    class="hallmark-control min-h-[44px] lg:min-h-[36px] px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $previewFilter === 'all' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                                >
                                    Semua ({{ $metrics['total'] }})
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('previewFilter', 'changed')"
                                    role="tab"
                                    aria-selected="{{ $previewFilter === 'changed' ? 'true' : 'false' }}"
                                    class="hallmark-control min-h-[44px] lg:min-h-[36px] px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $previewFilter === 'changed' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                                >
                                    Diubah ({{ $metrics['changed'] }})
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('previewFilter', 'unchanged')"
                                    role="tab"
                                    aria-selected="{{ $previewFilter === 'unchanged' ? 'true' : 'false' }}"
                                    class="hallmark-control min-h-[44px] lg:min-h-[36px] px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $previewFilter === 'unchanged' ? 'bg-md-surface-container-lowest font-semibold text-md-primary shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                                >
                                    Tetap ({{ $metrics['unchanged'] }})
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('previewFilter', 'zero')"
                                    role="tab"
                                    aria-selected="{{ $previewFilter === 'zero' ? 'true' : 'false' }}"
                                    class="hallmark-control min-h-[44px] lg:min-h-[36px] px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap {{ $previewFilter === 'zero' ? 'bg-md-surface-container-lowest font-semibold text-md-error shadow-2xs' : 'font-medium text-md-on-surface-variant hover:text-md-on-surface' }}"
                                >
                                    Rp 0 ({{ $metrics['zero'] }})
                                </button>
                            </div>

                            {{-- Search Box --}}
                            <div class="relative flex-1 lg:max-w-sm">
                                <label for="rollover-preview-search" class="sr-only">Cari kode pos atau nama akun</label>
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-md-on-surface-variant">
                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </span>
                                <input
                                    id="rollover-preview-search"
                                    type="text"
                                    wire:model.live.debounce.150ms="previewSearch"
                                    placeholder="Cari kode pos atau nama akun (contoh: 2.4.2 atau Listrik)..."
                                    class="hallmark-field w-full min-h-[44px] pl-9 pr-9 py-2 text-xs rounded-xl bg-md-surface-container-lowest text-md-on-surface"
                                />
                                @if ($previewSearch)
                                    <button
                                        type="button"
                                        wire:click="$set('previewSearch', '')"
                                        aria-label="Hapus pencarian"
                                        class="hallmark-control absolute inset-y-0 right-0 pr-3 flex items-center text-md-on-surface-variant hover:text-md-on-surface cursor-pointer"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Quick Bulk Actions Toolbar --}}
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs pt-2 border-t border-md-outline-variant/60">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-md-on-surface-variant font-medium">Ubah massal ({{ $metrics['filtered'] }} pos tampil):</span>
                                <button
                                    type="button"
                                    wire:click="applyBulkPercentage(5)"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface hover:bg-md-primary-container hover:text-md-on-primary-container font-semibold transition-colors cursor-pointer"
                                >
                                    +5%
                                </button>
                                <button
                                    type="button"
                                    wire:click="applyBulkPercentage(10)"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface hover:bg-md-primary-container hover:text-md-on-primary-container font-semibold transition-colors cursor-pointer"
                                >
                                    +10%
                                </button>
                                <button
                                    type="button"
                                    wire:click="applyBulkPercentage(15)"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface hover:bg-md-primary-container hover:text-md-on-primary-container font-semibold transition-colors cursor-pointer"
                                >
                                    +15%
                                </button>
                                <button
                                    type="button"
                                    wire:click="applyBulkPercentage(-5)"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface hover:bg-md-warning-container hover:text-md-on-warning-container font-semibold transition-colors cursor-pointer"
                                >
                                    -5%
                                </button>
                            </div>
                            <div class="flex items-center gap-2 self-end sm:self-auto flex-wrap">
                                <button
                                    type="button"
                                    wire:click="resetAllPreviewToSource"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface-variant hover:bg-md-surface-container font-medium transition-colors cursor-pointer inline-flex items-center gap-1"
                                >
                                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Reset Semua ke Sumber</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="setAllPreviewToZero"
                                    class="hallmark-control px-2.5 py-1 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant text-md-on-surface-variant hover:bg-md-error-container hover:text-md-on-error-container font-medium transition-colors cursor-pointer"
                                >
                                    Set Semua ke Rp 0
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- TABLE CONTAINER --}}
                    <div class="p-4 sm:p-6 overflow-y-auto flex-1">
                        <div class="rounded-xl border border-md-outline-variant overflow-hidden overflow-x-auto">
                            <table class="w-full border-collapse text-left text-xs min-w-[680px]">
                                <thead class="bg-md-surface-container-low border-b border-md-outline-variant text-md-on-surface-variant font-medium sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="py-2.5 px-3 w-28">Kode</th>
                                        <th scope="col" class="py-2.5 px-3">Nama Akun</th>
                                        <th scope="col" class="py-2.5 pl-3 pr-6 text-right w-36">Plafon Sumber</th>
                                        <th scope="col" class="py-2.5 px-3 text-center w-44">Status / Selisih</th>
                                        <th scope="col" class="py-2.5 px-3 text-right w-64">Plafon Target (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-md-outline-variant/65 bg-md-surface-container-lowest">
                                    @forelse ($this->filteredRolloverPreview as $originalIndex => $item)
                                        @php
                                            $sourceVal = (int) ($item['source_plafon'] ?? 0);
                                            $targetVal = \App\Livewire\Master\TahunAnggaranIndex::parseRupiah($item['target_plafon'] ?? 0);
                                            $diffVal = $targetVal - $sourceVal;
                                            $diffPct = $sourceVal > 0 ? round(($diffVal / $sourceVal) * 100, 1) : ($targetVal > 0 ? 100 : 0);
                                        @endphp
                                        <tr wire:key="rollover-preview-{{ $item['node_id'] }}" class="hover:bg-md-surface-container-low/55 transition-colors">
                                            <td class="py-2.5 px-3 font-mono font-bold text-md-primary whitespace-nowrap">
                                                {{ $item['kode'] }}
                                            </td>
                                            <td class="py-2.5 px-3 text-md-on-surface font-medium">
                                                {{ $item['nama'] }}
                                            </td>
                                            <td class="py-2.5 pl-3 pr-6 text-right font-mono tabular-nums text-md-on-surface-variant whitespace-nowrap font-medium">
                                                Rp {{ number_format($sourceVal, 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                                @if ($targetVal === 0 && $sourceVal > 0)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-error-container text-md-on-error-container">
                                                        Rp 0 (Nol)
                                                    </span>
                                                @elseif ($diffVal > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-tertiary-container text-md-on-tertiary-container tabular-nums">
                                                        &uarr; +Rp {{ number_format($diffVal, 0, ',', '.') }} (+{{ $diffPct }}%)
                                                    </span>
                                                @elseif ($diffVal < 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-md-error-container text-md-on-error-container tabular-nums">
                                                        &darr; -Rp {{ number_format(abs($diffVal), 0, ',', '.') }} ({{ $diffPct }}%)
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-medium bg-md-surface-container text-md-on-surface-variant">
                                                        = Tetap
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-right">
                                                <div
                                                    x-data="{
                                                        raw: '{{ number_format($targetVal, 0, ',', '.') }}',
                                                        onInput(e) {
                                                            let digits = e.target.value.replace(/\D/g, '');
                                                            let num = digits ? parseInt(digits, 10) : 0;
                                                            this.raw = num > 0 ? num.toLocaleString('id-ID') : (digits === '' ? '' : '0');
                                                            e.target.value = this.raw;
                                                            $wire.set('rolloverPreview.{{ $originalIndex }}.target_plafon', num);
                                                        }
                                                    }"
                                                    class="space-y-1.5"
                                                >
                                                    <div class="relative">
                                                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-md-on-surface-variant">Rp</span>
                                                        <input
                                                            type="text"
                                                            inputmode="numeric"
                                                            x-model="raw"
                                                            x-on:input="onInput($event)"
                                                            class="hallmark-field w-full min-h-[38px] pl-8 pr-2.5 py-1 text-right text-xs font-mono font-bold rounded-lg bg-md-primary-container/25 focus:bg-md-surface-container-lowest tabular-nums text-md-on-surface"
                                                            placeholder="0"
                                                        />
                                                    </div>
                                                    <div class="flex items-center justify-end gap-1 flex-wrap">
                                                        <button
                                                            type="button"
                                                            wire:click="adjustItemPlafon({{ $originalIndex }}, 100000)"
                                                            title="Tambah Rp 100.000"
                                                            class="hallmark-control px-1.5 py-0.5 rounded-md bg-md-surface-container hover:bg-md-primary-container text-[10px] font-semibold text-md-on-surface hover:text-md-on-primary-container transition-colors cursor-pointer"
                                                        >
                                                            +100rb
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="adjustItemPlafon({{ $originalIndex }}, 1000000)"
                                                            title="Tambah Rp 1.000.000"
                                                            class="hallmark-control px-1.5 py-0.5 rounded-md bg-md-surface-container hover:bg-md-primary-container text-[10px] font-semibold text-md-on-surface hover:text-md-on-primary-container transition-colors cursor-pointer"
                                                        >
                                                            +1jt
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="resetItemToSource({{ $originalIndex }})"
                                                            title="Reset ke Plafon Sumber"
                                                            class="hallmark-control px-1.5 py-0.5 rounded-md bg-md-surface-container hover:bg-md-warning-container text-[10px] font-medium text-md-on-surface-variant hover:text-md-on-warning-container transition-colors cursor-pointer"
                                                        >
                                                            &#8634; Sumber
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="setItemToZero({{ $originalIndex }})"
                                                            title="Set ke Rp 0"
                                                            class="hallmark-control px-1.5 py-0.5 rounded-md bg-md-surface-container hover:bg-md-error-container text-[10px] font-medium text-md-on-surface-variant hover:text-md-on-error-container transition-colors cursor-pointer"
                                                        >
                                                            0
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-md-on-surface-variant">
                                                @if ($previewSearch || $previewFilter !== 'all')
                                                    <p class="font-medium text-md-on-surface">Tidak ada pos anggaran yang cocok dengan filter / pencarian.</p>
                                                    <button
                                                        type="button"
                                                        wire:click="$set('previewSearch', ''); $set('previewFilter', 'all');"
                                                        class="hallmark-control mt-2 text-xs text-md-primary hover:underline font-semibold cursor-pointer"
                                                    >
                                                        Reset Filter & Pencarian
                                                    </button>
                                                @else
                                                    Tidak ada pos anggaran (leaf) pada tahun anggaran sumber.
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- STICKY FOOTER SUMMARY --}}
                    <div class="px-6 py-4 border-t border-md-outline-variant/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0 bg-md-surface-container-low">
                        <dl class="text-xs text-md-on-surface-variant flex items-center gap-4 flex-wrap">
                            <div class="flex items-baseline gap-1.5">
                                <dt>Total Sumber:</dt>
                                <dd class="font-mono font-bold tabular-nums text-md-on-surface">
                                    Rp {{ number_format($this->totalRolloverSourcePlafon, 0, ',', '.') }}
                                </dd>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <dt>Total Target:</dt>
                                <dd class="font-mono font-bold tabular-nums text-md-primary">
                                    Rp {{ number_format($this->totalRolloverTargetPlafon, 0, ',', '.') }}
                                </dd>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <dt>Selisih Total:</dt>
                                @php
                                    $selisih = $this->totalRolloverSelisih;
                                    $selisihPct = $this->totalRolloverSourcePlafon > 0 ? round(($selisih / $this->totalRolloverSourcePlafon) * 100, 1) : 0;
                                @endphp
                                <dd class="font-mono font-bold tabular-nums {{ $selisih > 0 ? 'text-md-tertiary' : ($selisih < 0 ? 'text-md-error' : 'text-md-on-surface') }}">
                                    {{ $selisih > 0 ? '+' : '' }}Rp {{ number_format($selisih, 0, ',', '.') }}
                                    ({{ $selisih > 0 ? '+' : '' }}{{ $selisihPct }}%)
                                </dd>
                            </div>
                        </dl>
                        <div class="flex items-center gap-2 self-end sm:self-auto">
                            <button
                                type="button"
                                wire:click="previousRolloverStep"
                                class="hallmark-control min-h-[44px] px-4 py-2 rounded-xl border border-md-outline bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container-low transition-colors cursor-pointer"
                            >
                                &larr; Kembali
                            </button>
                            <button
                                type="button"
                                wire:click="executeRollover"
                                class="hallmark-control min-h-[44px] px-5 py-2 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap"
                            >
                                <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                </svg>
                                <span>Proses Rollover ({{ $metrics['total'] }} Pos)</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
