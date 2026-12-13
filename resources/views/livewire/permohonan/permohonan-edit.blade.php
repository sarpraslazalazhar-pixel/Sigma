<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-2.5 min-w-0">
            <a
                href="{{ route('permohonan.detail', $permohonanId) }}"
                wire:navigate
                class="min-h-[44px] min-w-[44px] -ml-1 flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors shrink-0"
                title="Kembali ke rincian permohonan"
                aria-label="Kembali ke rincian permohonan"
            >
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-md-on-surface tracking-tight">
                    Edit Permohonan Dana
                </h1>
                <p class="text-xs sm:text-sm text-md-on-surface-variant mt-0.5">
                    Perbarui data kegiatan, pos anggaran, atau rincian item permohonan dana.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5 self-end sm:self-auto shrink-0">
            <button
                type="button"
                wire:click="saveDraft"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
            >
                {{ $isAwaitingBudget ? 'Simpan Perubahan' : 'Simpan Perubahan Draft' }}
            </button>
            @unless ($isAwaitingBudget)
                <button
                    type="button"
                    wire:click="submitNow"
                    class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Simpan &amp; Ajukan Sekarang
                </button>
            @endunless
        </div>
    </div>

    {{-- Form Utama --}}
    <div class="space-y-6">

        {{-- KHUSUS PETUGAS TU / ADMIN / KEUANGAN: Pilih pejabat pemohon --}}
        @if ($canEditRouting)
            <div class="bg-md-primary-container/35 border border-md-primary-container rounded-2xl p-4 sm:p-5 space-y-3.5">
                <div class="flex items-center justify-between flex-wrap gap-2 pb-2.5 border-b border-md-primary-container">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-md-primary text-md-on-primary flex items-center justify-center text-xs font-bold shrink-0">
                            TU
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-md-on-surface">
                                Pengajuan oleh Petugas TU
                            </h2>
                            <p class="text-xs text-md-on-surface-variant">
                                Pilih pejabat yang mengajukan / meminta permohonan dana (Supervisor, Manajer, atau Kepala Divisi).
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="creatorLevel" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Filter Jabatan Pemohon
                        </label>
                        <select
                            id="creatorLevel"
                            wire:model.live="creatorLevel"
                            class="hallmark-field"
                        >
                            <option value="">Semua</option>
                            <option value="1">Supervisor</option>
                            <option value="2">Manajer</option>
                            <option value="3">Kadiv</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="user_id" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pejabat Pemohon (Dibuat Oleh) *
                        </label>
                        <x-searchable-select
                            wire:model.live="user_id"
                            :options="$creatorCandidates"
                            placeholder="Pilih Pejabat Pemohon..."
                            search-placeholder="Cari nama pejabat atau jabatan..."
                            :nullable="false"
                        />
                        @error('user_id')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        @endif

        @if (!$canEditRouting && $this->atasNamaUser && $this->atasNamaUser->id !== auth()->id())
            <div class="bg-md-warning-container/75 border border-md-warning-outline rounded-2xl p-4 flex items-center gap-3 text-xs text-md-on-warning-container">
                <svg class="w-5 h-5 text-md-warning shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    Pemohon: <strong>{{ $this->atasNamaUser->name }}</strong> ({{ $this->atasNamaUser->jabatan ?? $this->atasNamaUser->leveling?->nama ?? 'Supervisor Unit' }}).
                </span>
            </div>
        @endif

        {{-- SECTION 1: HEADER INFORMASI KEGIATAN --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
                Informasi Pengajuan &amp; Kegiatan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Program (Nama Mata Anggaran) --}}
                <div>
                    <label for="program" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Program (Nama Mata Anggaran) {{ $canEditRouting ? '*' : '' }}
                    </label>
                    @if ($canEditRouting)
                        <input
                            type="text"
                            id="program"
                            wire:model="program"
                            readonly
                            placeholder="Otomatis dari nama kode anggaran yang dipilih"
                            class="hallmark-field bg-md-surface-container-low cursor-default @error('program') border-md-error @enderror"
                            required
                        />
                        @error('program')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    @else
                        <div class="w-full min-h-[44px] rounded-xl border border-md-outline-variant/80 text-xs text-md-on-surface-variant px-3.5 py-2.5 bg-md-surface-container-low flex items-center">
                            {{ $kode_anggaran_id ? ($program ?: '-') : 'Mengikuti Pos Anggaran (ditetapkan TU)' }}
                        </div>
                    @endif
                </div>

                {{-- Unit / Divisi --}}
                <div>
                    <label for="unit_id" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Unit / Divisi Pengaju *
                    </label>
                    @if ($isAwaitingBudget)
                        <div class="min-h-[44px] rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low px-3.5 py-2.5 text-xs text-md-on-surface-variant flex items-center">
                            {{ $this->unitDisplayText }}
                        </div>
                    @elseif ($this->hasAutoUnit)
                        <div class="relative">
                            <input
                                type="text"
                                id="unit_id_display"
                                readonly
                                value="{{ $this->unitDisplayText }}"
                                title="{{ $this->unitDisplayText }}"
                                class="hallmark-field pr-24 truncate font-medium bg-md-surface-container-low cursor-default @error('unit_id') border-md-error @enderror"
                            />
                            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 inline-flex items-center gap-1 text-[11px] font-semibold text-md-on-tertiary-container bg-md-tertiary-container border border-md-tertiary/25 px-2 py-0.5 rounded-md">
                                <svg class="w-3 h-3 text-md-tertiary" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Otomatis
                            </span>
                        </div>
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Otomatis dari unit/divisi {{ $this->atasNamaUser->name }} ({{ $this->atasNamaUser->jabatan ?? $this->atasNamaUser->leveling?->nama ?? 'Pemohon' }}).
                        </p>
                    @elseif ($canEditRouting && ! $this->user_id)
                        <div class="relative">
                            <input
                                type="text"
                                id="unit_id_display"
                                readonly
                                disabled
                                placeholder="Otomatis terisi setelah memilih Pejabat Pemohon di atas..."
                                class="hallmark-field bg-md-surface-container text-md-on-surface-variant cursor-not-allowed"
                            />
                        </div>
                        <p class="text-[11px] text-md-on-surface-variant mt-1">
                            Pilih Pejabat Pemohon di atas untuk menentukan unit/divisi secara otomatis.
                        </p>
                    @else
                        <x-searchable-select
                            wire:model.live="unit_id"
                            :options="$units"
                            placeholder="Pilih Unit / Divisi Pengaju..."
                            search-placeholder="Cari nama atau kode unit pengaju..."
                            :nullable="false"
                        />
                        @if ($this->atasNamaUser && ! $this->atasNamaUser->unit_id)
                            <p class="text-[11px] text-md-warning mt-1">
                                Pejabat pemohon belum memiliki unit/divisi di sistem, silakan pilih unit secara manual.
                            </p>
                        @endif
                    @endif
                    @error('unit_id')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Sumber Dana --}}
                <div>
                    <label for="sumber_dana_id" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Sumber Dana *
                    </label>
                    <select
                        id="sumber_dana_id"
                        wire:model.live="sumber_dana_id"
                        class="hallmark-field @error('sumber_dana_id') border-md-error @enderror"
                    >
                        <option value="">Pilih Sumber Dana</option>
                        @foreach ($sumberDanaList as $sd)
                            <option value="{{ $sd->id }}">
                                {{ $sd->nama }} {{ $sd->butuh_asnaf ? '(Wajib Asnaf)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('sumber_dana_id')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nama Kegiatan --}}
                <div class="md:col-span-2 lg:col-span-3">
                    <label for="nama_kegiatan" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Nama Kegiatan / Keperluan *
                    </label>
                    <input
                        type="text"
                        id="nama_kegiatan"
                        wire:model="nama_kegiatan"
                        placeholder="Contoh: Santunan Yatim Ramadhan 1447 H, Operasional IT Bulanan, dll."
                        class="hallmark-field @error('nama_kegiatan') border-md-error @enderror"
                    />
                    @error('nama_kegiatan')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tanggal Mulai --}}
                <div>
                    <label for="tgl_mulai" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Tanggal Mulai Kegiatan *
                    </label>
                    <input
                        type="date"
                        id="tgl_mulai"
                        wire:model="tgl_mulai"
                        class="hallmark-field @error('tgl_mulai') border-md-error @enderror"
                    />
                    @error('tgl_mulai')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tanggal Selesai --}}
                <div>
                    <label for="tgl_selesai" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Tanggal Selesai Kegiatan (Opsional)
                    </label>
                    <input
                        type="date"
                        id="tgl_selesai"
                        wire:model="tgl_selesai"
                        class="hallmark-field @error('tgl_selesai') border-md-error @enderror"
                    />
                    @error('tgl_selesai')
                        <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Mata Anggaran / Pos Anggaran (Khusus TU / Admin) --}}
                <div>
                    @if ($canEditRouting)
                        <label for="kode_anggaran_id" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pos Anggaran (Mata Anggaran) *
                        </label>

                        {{-- Hidden synchronization select for testing & fallback --}}
                        <select
                            id="kode_anggaran_id"
                            wire:model.live="kode_anggaran_id"
                            class="sr-only"
                            tabindex="-1"
                            aria-hidden="true"
                        >
                            <option value="">Pilih Pos Anggaran Aktif</option>
                            @foreach ($kodeAnggaranList as $ka)
                                <option value="{{ $ka->id }}">{{ $ka->kode }} - {{ $ka->nama }}</option>
                            @endforeach
                        </select>

                        <div
                            class="relative"
                            x-data="{
                                open: false,
                                search: '',
                                options: {{ Js::from($kodeAnggaranList->map(fn($k) => ['id' => $k->id, 'kode' => $k->kode, 'nama' => $k->nama])) }},
                                get filteredOptions() {
                                    if (!this.search.trim()) return this.options;
                                    const term = this.search.toLowerCase();
                                    return this.options.filter(o =>
                                        o.kode.toLowerCase().includes(term) ||
                                        o.nama.toLowerCase().includes(term)
                                    );
                                },
                                get selectedLabel() {
                                    const sel = this.options.find(o => o.id == @js($kode_anggaran_id));
                                    return sel ? sel.kode + ' - ' + sel.nama : 'Pilih Pos Anggaran Aktif...';
                                },
                                select(id) {
                                    $wire.set('kode_anggaran_id', id);
                                    this.open = false;
                                    this.search = '';
                                }
                            }"
                            @click.outside="open = false"
                        >
                            <button
                                type="button"
                                @click="open = !open"
                                class="hallmark-field text-left flex items-center justify-between gap-2 font-medium cursor-pointer @error('kode_anggaran_id') border-md-error @enderror"
                                aria-haspopup="listbox"
                                :aria-expanded="open"
                            >
                                <span class="truncate text-md-on-surface" x-text="selectedLabel"></span>
                                <svg class="w-4 h-4 text-md-on-surface-variant shrink-0 transition-transform duration-150" aria-hidden="true" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-transition
                                class="absolute z-50 mt-1.5 w-full bg-md-surface-container-lowest rounded-xl border border-md-outline-variant shadow-lg overflow-hidden"
                                style="display: none;"
                            >
                                <div class="p-2 border-b border-md-outline-variant/60 bg-md-surface-container-low">
                                    <input
                                        type="text"
                                        x-model="search"
                                        placeholder="Ketik kode atau nama anggaran..."
                                        class="w-full text-xs rounded-lg border border-md-outline-variant bg-md-surface-container-lowest px-3 py-1.5 text-md-on-surface focus:border-md-primary focus:outline-hidden"
                                        @keydown.escape="open = false"
                                    />
                                </div>
                                <div class="max-h-56 overflow-y-auto p-1 space-y-0.5">
                                    <template x-for="item in filteredOptions" :key="item.id">
                                        <button
                                            type="button"
                                            @click="select(item.id)"
                                            class="w-full text-left px-3 py-2 text-xs rounded-lg hover:bg-md-surface-container transition-colors flex items-center justify-between gap-2 group cursor-pointer"
                                            :class="item.id == @js($kode_anggaran_id) ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface'"
                                        >
                                            <div class="min-w-0">
                                                <span class="font-mono text-[11px] font-bold text-md-on-surface-variant group-hover:text-md-primary" x-text="item.kode"></span>
                                                <span class="block truncate" x-text="item.nama"></span>
                                            </div>
                                            <svg x-show="item.id == @js($kode_anggaran_id)" class="w-4 h-4 text-md-primary shrink-0" aria-hidden="true" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                        </button>
                                    </template>
                                    <div x-show="filteredOptions.length === 0" class="py-4 text-center text-xs text-md-on-surface-variant">
                                        Tidak ada pos anggaran yang cocok
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('kode_anggaran_id')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    @else
                        @php
                            $assignedKode = $kode_anggaran_id ? \App\Models\KodeAnggaran::find($kode_anggaran_id) : null;
                        @endphp
                        <span class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pos Anggaran (Mata Anggaran)
                        </span>
                        @if ($assignedKode)
                            <div class="min-h-[44px] rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low px-3.5 py-2.5 flex items-center text-xs font-medium text-md-on-surface">
                                {{ $assignedKode->kode }} - {{ $assignedKode->nama }}
                            </div>
                        @else
                            <div class="min-h-[44px] rounded-xl border border-md-primary-container bg-md-primary-container/35 px-3.5 py-2.5 flex items-center text-xs text-md-on-surface">
                                {{ $isAwaitingBudget ? 'Ditetapkan dari halaman detail permohonan.' : 'Akan ditetapkan oleh Petugas TU setelah diajukan.' }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Live Budget Monitor Strip (Khusus TU / Admin) --}}
            @if ($canEditRouting && $budgetInfo)
                <div class="mt-4 pt-4 border-t border-md-outline-variant/60 space-y-3">
                    <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant/70 rounded-xl border overflow-hidden text-xs {{ $isOverBudget ? 'bg-md-error-container/35 border-md-error/30' : 'bg-md-surface-container-low border-md-outline-variant/80' }}">
                        <div class="p-3">
                            <span class="text-[11px] text-md-on-surface-variant block">Plafon Disahkan</span>
                            <span class="font-mono font-bold text-md-on-surface tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['plafon'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-[11px] text-md-on-surface-variant block">Dana Terikat (Disetujui)</span>
                            <span class="font-mono font-bold text-md-primary tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['dana_terikat'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-[11px] text-md-on-surface-variant block">Realisasi (Cair)</span>
                            <span class="font-mono font-bold text-md-tertiary tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['realisasi'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-[11px] text-md-on-surface-variant block">Sisa Plafon Anggaran</span>
                            <span class="font-mono font-bold tabular-nums block mt-0.5 {{ $budgetInfo['sisa_tersedia'] <= 0 ? 'text-md-error' : 'text-md-on-surface' }}">
                                Rp {{ number_format($budgetInfo['sisa_tersedia'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Warning Over Budget --}}
                    @if ($isOverBudget)
                        <div class="p-4 rounded-xl bg-md-error-container/70 border border-md-error/35 text-xs text-md-on-error-container space-y-2.5">
                            <div class="flex items-center gap-2 font-semibold">
                                <svg class="w-4 h-4 text-md-error shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span>Perhatian: Total Pengajuan Melebihi Sisa Plafon Anggaran Tersedia!</span>
                            </div>
                            <p class="text-[11px] leading-relaxed">
                                Sisa anggaran untuk pos ini adalah <strong>Rp {{ number_format($budgetInfo['sisa_tersedia'], 0, ',', '.') }}</strong>, namun total yang Anda minta mencapai <strong>Rp {{ number_format($totalDiminta, 0, ',', '.') }}</strong>. Pengajuan over budget wajib menyertakan justifikasi tertulis dan akan memerlukan persetujuan khusus.
                            </p>
                            <div>
                                <label for="catatan_over" class="block text-[11px] font-semibold text-md-on-error-container mb-1">
                                    Catatan Justifikasi Over Budget * (Minimal 10 karakter)
                                </label>
                                <textarea
                                    id="catatan_over"
                                    wire:model="catatan_over"
                                    rows="2"
                                    placeholder="Jelaskan urgensi atau alasan penambahan anggaran ini..."
                                    class="hallmark-field min-h-[72px] py-2 border-md-error/40"
                                ></textarea>
                                @error('catatan_over')
                                    <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- SECTION 2: MULTI-ROW ITEMS RINCIAN --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-md-outline-variant/60 flex-wrap gap-2">
                <div>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Rincian Item Permohonan Dana
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Daftar rincian kebutuhan dana, uraian pengeluaran, asnaf, dan nominal.
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="addItem"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-md-surface-container-high hover:bg-md-primary-container text-md-on-surface hover:text-md-on-primary-container text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    <span>Tambah Baris</span>
                </button>
            </div>

            @error('items')
                <div class="p-3 rounded-xl bg-md-error-container/70 border border-md-error/30 text-xs text-md-on-error-container">
                    {{ $message }}
                </div>
            @enderror

            {{-- Dynamic Rows --}}
            <div class="space-y-3">
                @foreach ($items as $index => $item)
                    <div
                        wire:key="item-row-{{ $index }}"
                        class="p-4 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low space-y-3 relative transition-colors hover:border-md-outline"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-md-on-surface-variant flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-md bg-md-surface-container-high text-md-on-surface flex items-center justify-center text-[10px] font-bold">
                                    {{ $index + 1 }}
                                </span>
                                Baris Item #{{ $index + 1 }}
                            </span>
                            @if (count($items) > 1)
                                <button
                                    type="button"
                                    wire:click="removeItem({{ $index }})"
                                    class="min-h-[40px] sm:min-h-[34px] text-xs font-semibold text-md-error hover:bg-md-error-container/60 px-2.5 py-1 rounded-lg transition-colors flex items-center gap-1 cursor-pointer"
                                    title="Hapus baris ini"
                                >
                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                            {{-- Uraian --}}
                            <div class="{{ $needsAsnaf ? 'md:col-span-5' : 'md:col-span-8' }}">
                                <label for="items_{{ $index }}_uraian" class="block text-xs font-semibold text-md-on-surface mb-1">
                                    Uraian / Kebutuhan *
                                </label>
                                <textarea
                                    id="items_{{ $index }}_uraian"
                                    wire:model="items.{{ $index }}.uraian"
                                    rows="2"
                                    placeholder="Uraian pengeluaran, spesifikasi barang, atau rincian kegiatan..."
                                    class="hallmark-field min-h-[68px] py-2 @error('items.' . $index . '.uraian') border-md-error @enderror"
                                ></textarea>
                                @error('items.' . $index . '.uraian')
                                    <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Asnaf (Wajib jika Zakat) --}}
                            @if ($needsAsnaf)
                                <div class="md:col-span-3">
                                    <label for="items_{{ $index }}_asnaf" class="block text-xs font-semibold text-md-on-surface mb-1">
                                        Asnaf *
                                    </label>
                                    <select
                                        id="items_{{ $index }}_asnaf"
                                        wire:model="items.{{ $index }}.asnaf_id"
                                        class="hallmark-field @error('items.' . $index . '.asnaf_id') border-md-error @enderror"
                                    >
                                        <option value="">Pilih Asnaf</option>
                                        @foreach ($asnafList as $asnaf)
                                            <option value="{{ $asnaf->id }}">
                                                {{ $asnaf->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('items.' . $index . '.asnaf_id')
                                        <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            {{-- Nominal Jumlah Diminta --}}
                            <div class="md:col-span-4">
                                <label for="items_{{ $index }}_jumlah" class="block text-xs font-semibold text-md-on-surface mb-1">
                                    Jumlah Diminta (Rp) *
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-md-on-surface-variant">Rp</span>
                                    <input
                                        type="text"
                                        id="items_{{ $index }}_jumlah"
                                        x-data
                                        x-on:input="
                                            let val = $el.value.replace(/\D/g, '');
                                            $el.value = val ? parseInt(val).toLocaleString('id-ID') : '';
                                        "
                                        wire:model.live.debounce.400ms="items.{{ $index }}.jumlah_diminta"
                                        placeholder="0"
                                        class="hallmark-field pl-9 font-mono font-bold tabular-nums text-right @error('items.' . $index . '.jumlah_diminta') border-md-error @enderror"
                                    />
                                </div>
                                @error('items.' . $index . '.jumlah_diminta')
                                    <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Summary & Leveling Bar --}}
            <div class="flex flex-col gap-3 bg-md-surface-container-low p-4 rounded-xl border border-md-outline-variant/80">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <span class="text-xs text-md-on-surface-variant block">Tingkat Pengajuan Pemohon:</span>
                        <span class="inline-flex items-center gap-1.5 font-bold text-md-on-surface text-sm mt-0.5">
                            <svg class="w-4 h-4 text-md-primary" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Tingkat {{ $requiredApprover?->nama ?? 'Supervisor' }} (Leveling {{ $requiredApprover?->urutan ?? 1 }})</span>
                        </span>
                        <p class="text-[11px] text-md-on-surface-variant mt-0.5">
                            @if ($approvalChainPreview && $approvalChainPreview['auto_approve'])
                                Diajukan oleh Kepala Divisi Keuangan &rarr; langsung berstatus Disetujui (Mengikat Anggaran).
                            @elseif ($approvalChainPreview)
                                Alur otomatis mengikuti jabatan pemohon:
                                @if (! $canEditRouting && ! $kode_anggaran_id)
                                    Penetapan Pos Anggaran (TU) &rarr;
                                @endif
                                @if ($approvalChainPreview['step1'])
                                    {{ $approvalChainPreview['step1']['label'] }} &rarr;
                                @endif
                                @if ($approvalChainPreview['step2'])
                                    {{ $approvalChainPreview['step2']['label'] }}
                                    @if (! empty($approvalChainPreview['step3']))
                                        &rarr; {{ $approvalChainPreview['step3']['label'] }}
                                    @endif
                                @else
                                    Keuangan
                                @endif.
                            @else
                                Pilih Pejabat Pemohon untuk menentukan jenjang persetujuan.
                            @endif
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-xs text-md-on-surface-variant block">Total Permohonan Dana:</span>
                        <span class="font-mono text-xl sm:text-2xl font-bold text-md-on-surface tabular-nums">
                            Rp {{ number_format($totalDiminta, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if ($this->isOverPemohonLimit)
                    <div class="bg-md-error-container/70 border border-md-error/30 rounded-xl p-3 flex items-start gap-2 text-xs text-md-on-error-container">
                        <svg class="w-4 h-4 text-md-error shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 110 18A9 9 0 0112 3z" />
                        </svg>
                        <span>
                            Total melebihi batas kewenangan <strong>{{ $this->atasNamaUser?->name }}</strong>
                            sebagai {{ $this->atasNamaUser?->jabatan ?? $this->atasNamaUser?->leveling?->nama ?? 'Pemohon' }}
                            (maks. <strong>Rp {{ number_format($this->pemohonLimit, 0, ',', '.') }}</strong>).
                            Minta TU untuk mengubah Pejabat Pemohon ke tingkat yang lebih tinggi, atau minta Manajer/Kadiv membuat pengajuan langsung.
                        </span>
                    </div>
                @endif
                @if ($approvalChainPreview && ! empty($approvalChainPreview['missing_approvers']))
                    <div class="bg-md-error-container/70 border border-md-error/30 rounded-xl p-3 flex items-start gap-2 text-xs text-md-on-error-container">
                        <svg class="w-4 h-4 text-md-error shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 110 18A9 9 0 0112 3z" />
                        </svg>
                        <div class="space-y-0.5">
                            @foreach ($approvalChainPreview['missing_approvers'] as $missingMsg)
                                <p>{{ $missingMsg }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- SECTION 3: LAMPIRAN PERMOHONAN (OPSIONAL) --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <div class="pb-3 border-b border-md-outline-variant/60">
                <h2 class="text-sm font-bold text-md-on-surface">
                    Lampiran Permohonan (Opsional)
                </h2>
                <p class="text-xs text-md-on-surface-variant mt-0.5">
                    Unggah TOR, RAB, atau dokumen pendukung lain (PDF, JPG, PNG, WEBP &bull; maks. {{ $maxLampiranLabel }} per berkas).
                </p>
            </div>

            @if ($existingLampiran->isNotEmpty())
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-md-on-surface">Lampiran Tersimpan</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($existingLampiran as $lamp)
                            <div wire:key="existing-lampiran-{{ $lamp->id }}" class="p-3 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-semibold text-md-on-surface block truncate">{{ $lamp->original_name }}</span>
                                    <span class="text-[11px] text-md-on-surface-variant">
                                        Diunggah {{ $lamp->uploadedBy?->name ?? 'Pengaju' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a
                                        href="{{ route('lampiran.show', $lamp->id) }}"
                                        target="_blank"
                                        class="min-h-[38px] px-3 py-1 rounded-lg bg-md-surface-container-high hover:bg-md-primary-container text-md-on-surface hover:text-md-on-primary-container font-semibold inline-flex items-center transition-colors"
                                    >
                                        Lihat
                                    </a>
                                    <button
                                        type="button"
                                        wire:click="deleteExistingLampiran({{ $lamp->id }})"
                                        wire:confirm="Hapus lampiran {{ $lamp->original_name }}?"
                                        class="min-h-[38px] px-2.5 py-1 rounded-lg text-xs font-semibold text-md-error hover:bg-md-error-container/60 transition-colors cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label for="lampiranFiles" class="block text-xs font-semibold text-md-on-surface mb-1">
                    Tambah Lampiran Baru
                </label>
                <input
                    type="file"
                    id="lampiranFiles"
                    wire:model="lampiranFiles"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                    class="w-full min-h-[44px] rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs text-md-on-surface file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-md-primary-container file:text-md-on-primary-container file:font-semibold hover:file:bg-md-primary-container/80 cursor-pointer @error('lampiranFiles.*') border-md-error @enderror"
                />
                <div wire:loading.flex wire:target="lampiranFiles" class="mt-2 items-center gap-1.5 text-[11px] font-medium text-md-primary">
                    <svg class="animate-spin w-3.5 h-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Mengunggah berkas lampiran...</span>
                </div>
                @error('lampiranFiles')
                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                @enderror
                @error('lampiranFiles.*')
                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                @enderror
            </div>

            @if (! empty($lampiranFiles))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    @foreach ($lampiranFiles as $fileIdx => $file)
                        <div wire:key="edit-lampiran-{{ $fileIdx }}" class="p-3 rounded-xl border border-md-primary-container bg-md-primary-container/25 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <span class="font-semibold text-md-on-surface block truncate">{{ $file->getClientOriginalName() }}</span>
                                <span class="text-[11px] text-md-on-surface-variant tabular-nums">
                                    {{ number_format(($file->getSize() ?? 0) / 1024, 0, ',', '.') }} KB
                                </span>
                            </div>
                            <button
                                type="button"
                                wire:click="removeLampiranFile({{ $fileIdx }})"
                                class="min-h-[38px] px-2.5 py-1 rounded-lg text-xs font-semibold text-md-error hover:bg-md-error-container/60 transition-colors cursor-pointer shrink-0"
                            >
                                Hapus
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Action Buttons Bottom --}}
        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
            <a
                href="{{ route('permohonan.detail', $permohonanId) }}"
                wire:navigate
                class="min-h-[44px] px-5 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors inline-flex items-center justify-center"
            >
                Batal
            </a>
            <button
                type="button"
                wire:click="saveDraft"
                class="min-h-[44px] px-5 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
            >
                {{ $isAwaitingBudget ? 'Simpan Perubahan' : 'Simpan Perubahan Draft' }}
            </button>
            @unless ($isAwaitingBudget)
                <button
                    type="button"
                    wire:click="submitNow"
                    class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
                >
                    Simpan &amp; Ajukan Sekarang
                </button>
            @endunless
        </div>
        @error('pemohon_limit')
            <p class="text-xs text-md-error text-right mt-1">{{ $message }}</p>
        @enderror
        @error('approval_chain')
            <p class="text-xs text-md-error text-right mt-1 font-medium">{{ $message }}</p>
        @enderror
    </div>
</div>
