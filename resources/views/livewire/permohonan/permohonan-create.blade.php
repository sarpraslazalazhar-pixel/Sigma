<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-2.5 min-w-0">
            <a
                href="{{ route('permohonan.index') }}"
                wire:navigate
                class="min-h-[44px] min-w-[44px] -ml-1 flex items-center justify-center rounded-xl text-md-on-surface-variant hover:text-md-on-surface hover:bg-md-surface-container transition-colors shrink-0"
                title="Kembali ke daftar permohonan"
                aria-label="Kembali ke daftar permohonan"
            >
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-md-on-surface tracking-tight">
                    Buat Permohonan Dana
                </h1>
                <p class="text-xs sm:text-sm text-md-on-surface-variant mt-0.5">
                    Isi form permohonan dana kegiatan atau operasional sesuai ketentuan anggaran institusi.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2.5 self-end sm:self-auto shrink-0">
            <button
                type="button"
                wire:click="saveDraft"
                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-md-outline-variant bg-md-surface-container-lowest text-xs font-semibold text-md-on-surface hover:bg-md-surface-container transition-colors cursor-pointer"
            >
                Simpan Draft
            </button>
            <button
                type="button"
                wire:click="submitNow"
                class="min-h-[44px] px-5 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
            >
                Ajukan Sekarang
            </button>
        </div>
    </div>

    {{-- Form Utama --}}
    <div class="space-y-6">

        {{-- KHUSUS PETUGAS TU / ADMIN / KEUANGAN: Pilih pejabat pemohon --}}
        @if ($isTu)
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

        @if (!$isTu && $this->atasNamaUser && $this->atasNamaUser->id !== auth()->id())
            <div class="bg-md-warning-container/75 border border-md-warning-outline rounded-2xl p-4 flex items-center gap-3 text-xs text-md-on-warning-container">
                <svg class="w-5 h-5 text-md-warning shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    Pengajuan ini dibuat atas nama atasan: <strong>{{ $this->atasNamaUser->name }}</strong> ({{ $this->atasNamaUser->jabatan ?? $this->atasNamaUser->leveling?->nama ?? 'Supervisor Unit' }}).
                </span>
            </div>
        @endif

        {{-- SECTION 1: HEADER INFORMASI KEGIATAN --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <h2 class="text-sm font-bold text-md-on-surface pb-3 border-b border-md-outline-variant/60">
                Informasi Pengajuan &amp; Kegiatan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Unit / Divisi --}}
                <div>
                    <label for="unit_id" class="block text-xs font-semibold text-md-on-surface mb-1">
                        Unit / Divisi Pengaju *
                    </label>
                    @if ($this->hasAutoUnit)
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
                    @elseif ($isTu && ! $this->user_id)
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

                {{-- Mata Anggaran / Pos Anggaran (Khusus TU / Admin) --}}
                <div class="lg:col-span-2">
                    @if ($isTu)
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
                                    const found = this.options.find(o => o.id == $wire.kode_anggaran_id);
                                    return found ? `${found.kode} - ${found.nama}` : 'Pilih Pos Anggaran Aktif';
                                },
                                select(id) {
                                    $wire.set('kode_anggaran_id', id);
                                    this.open = false;
                                    this.search = '';
                                }
                            }"
                            @click.outside="open = false"
                        >
                            {{-- Trigger Button --}}
                            <button
                                type="button"
                                @click="open = !open; if (open) $nextTick(() => $refs.searchInput.focus())"
                                class="hallmark-field flex items-center justify-between text-left font-medium cursor-pointer @error('kode_anggaran_id') border-md-error @enderror"
                                :class="{ 'border-md-primary ring-2 ring-md-primary/15': open }"
                                aria-haspopup="listbox"
                                :aria-expanded="open"
                            >
                                <span class="truncate" :class="{ 'text-md-on-surface-variant font-normal': !$wire.kode_anggaran_id }" x-text="selectedLabel"></span>
                                <svg class="w-4 h-4 text-md-on-surface-variant shrink-0 ml-2 transition-transform duration-150" aria-hidden="true" :class="{ 'rotate-180 text-md-primary': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            {{-- Dropdown Panel --}}
                            <div
                                x-show="open"
                                x-cloak
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute z-50 mt-1 w-full bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant shadow-lg overflow-hidden text-xs"
                                style="min-width: 280px;"
                            >
                                {{-- Search Input inside Dropdown --}}
                                <div class="p-2 border-b border-md-outline-variant/60 bg-md-surface-container-low">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            x-ref="searchInput"
                                            x-model="search"
                                            placeholder="Ketik kode (misal: 2.4.2) atau nama pos..."
                                            class="w-full min-h-[38px] rounded-xl border border-md-outline-variant text-xs text-md-on-surface pl-8 pr-3 py-1.5 bg-md-surface-container-lowest focus:border-md-primary focus:outline-hidden"
                                            @keydown.escape.prevent="open = false"
                                        />
                                        <svg class="w-4 h-4 text-md-on-surface-variant absolute left-2.5 top-2.5 pointer-events-none" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                </div>

                                {{-- Options List --}}
                                <div class="max-h-60 overflow-y-auto p-1.5 space-y-0.5" role="listbox">
                                    <template x-for="item in filteredOptions" :key="item.id">
                                        <button
                                            type="button"
                                            @click="select(item.id)"
                                            class="w-full text-left px-3 py-2 rounded-xl transition-colors flex items-center justify-between gap-2 cursor-pointer hover:bg-md-surface-container"
                                            :class="item.id == $wire.kode_anggaran_id ? 'bg-md-primary-container text-md-on-primary-container font-semibold' : 'text-md-on-surface'"
                                            role="option"
                                            :aria-selected="item.id == $wire.kode_anggaran_id"
                                        >
                                            <div class="min-w-0 flex items-center gap-2">
                                                <span
                                                    class="font-mono text-[11px] px-2 py-0.5 rounded-md bg-md-surface-container-lowest border shrink-0"
                                                    :class="item.id == $wire.kode_anggaran_id ? 'border-md-primary/30 font-bold text-md-on-primary-container' : 'border-md-outline-variant text-md-on-surface-variant'"
                                                    x-text="item.kode"
                                                ></span>
                                                <span class="truncate text-xs" x-text="item.nama"></span>
                                            </div>
                                            <template x-if="item.id == $wire.kode_anggaran_id">
                                                <svg class="w-4 h-4 text-md-primary shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </template>
                                        </button>
                                    </template>

                                    {{-- Empty Search State --}}
                                    <div x-show="filteredOptions.length === 0" class="py-6 px-4 text-center text-md-on-surface-variant text-xs">
                                        Pos anggaran tidak ditemukan
                                    </div>
                                </div>
                            </div>
                        </div>

                        @error('kode_anggaran_id')
                            <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                        @enderror
                    @else
                        <label for="saran_program" class="block text-xs font-semibold text-md-on-surface mb-1">
                            Pos Anggaran (Mata Anggaran)
                        </label>
                        <div class="rounded-xl border border-md-primary-container bg-md-primary-container/35 p-3 space-y-2 text-xs text-md-on-surface">
                            <div class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-md-primary shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Pos Anggaran akan ditetapkan oleh <strong>Petugas TU</strong> setelah pengajuan ini dikirim.</span>
                            </div>
                            <div>
                                <label for="saran_program" class="block text-[11px] font-semibold text-md-on-surface mb-1">
                                    Saran Pos Anggaran / Keterangan Program untuk TU (Opsional)
                                </label>
                                <input
                                    type="text"
                                    id="saran_program"
                                    wire:model="program"
                                    placeholder="Contoh: Operasional IT / Kegiatan Kelembagaan (opsional)"
                                    class="hallmark-field"
                                />
                                @error('program')
                                    <p class="text-xs text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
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

                {{-- Info Alur Pemeriksaan & Persetujuan Dana --}}
                <div class="md:col-span-2 lg:col-span-3">
                    @if ($approvalChainPreview === null)
                        <div class="p-3.5 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low flex items-start gap-2.5">
                            <div class="p-1.5 rounded-lg bg-md-primary-container text-md-on-primary-container mt-0.5 shrink-0">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-md-on-surface">
                                    Alur Persetujuan Permohonan Dana
                                </p>
                                <p class="text-[11px] text-md-on-surface-variant mt-0.5 leading-relaxed">
                                    Pilih <strong>Pejabat Pemohon</strong> di atas untuk melihat alur pemeriksaan dan persetujuan yang berlaku sesuai jabatan pemohon.
                                </p>
                            </div>
                        </div>
                    @elseif (! empty($approvalChainPreview['missing_approvers']))
                        <div class="p-3.5 rounded-xl border border-md-error/30 bg-md-error-container/70 flex items-start gap-2.5 text-md-on-error-container">
                            <svg class="w-4 h-4 text-md-error shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="space-y-1">
                                <p class="text-xs font-bold">
                                    Alur Persetujuan Belum Lengkap: Pengajuan Diblokir
                                </p>
                                @foreach ($approvalChainPreview['missing_approvers'] as $missingMsg)
                                    <p class="text-[11px]">{{ $missingMsg }}</p>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <div class="p-1.5 rounded-lg bg-md-primary-container text-md-on-primary-container mt-0.5 shrink-0">
                                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-md-on-surface">
                                        Alur Pemeriksaan &amp; Persetujuan Berlaku
                                    </p>
                                    @if ($approvalChainPreview['auto_approve'])
                                        <p class="text-[11px] text-md-tertiary font-medium mt-0.5">
                                            Pemohon (Kepala Divisi Keuangan) &rarr; <span class="font-bold">Disetujui Otomatis</span> (Langsung Mengikat Anggaran)
                                        </p>
                                    @else
                                        <p class="text-[11px] text-md-on-surface-variant mt-0.5 leading-relaxed">
                                            <strong class="text-md-on-surface">Pemohon</strong> ({{ $this->atasNamaUser?->name }})
                                            @if (! $isTu)
                                                &rarr; <span class="text-md-warning font-semibold">Penetapan Pos Anggaran (TU)</span>
                                            @endif
                                            @if ($approvalChainPreview['step1'])
                                                &rarr; <span class="text-md-primary font-semibold">{{ $approvalChainPreview['step1']['label'] }}</span>
                                                ({{ $approvalChainPreview['step1']['approver']?->name }})
                                            @endif
                                            @if ($approvalChainPreview['step2'])
                                                &rarr; <span class="text-md-primary font-semibold">{{ $approvalChainPreview['step2']['label'] }}</span>
                                                @if ($approvalChainPreview['step2']['approver'])
                                                    ({{ $approvalChainPreview['step2']['approver']?->name }})
                                                @endif
                                            @endif
                                            @if (! empty($approvalChainPreview['step3']))
                                                &rarr; <span class="text-md-tertiary font-semibold">{{ $approvalChainPreview['step3']['label'] }}</span>
                                            @endif
                                            &rarr; <span class="font-semibold text-md-on-surface">Disetujui (Penerbitan PPD)</span>
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-md-surface-container-lowest border border-md-outline-variant">
                                <span class="text-[11px] text-md-on-surface-variant">Penyetuju Akhir:</span>
                                <span class="text-xs font-bold text-md-primary">
                                    {{ $approvalChainPreview['auto_approve'] ? 'Otomatis' : ($approvalChainPreview['final_step']['label'] ?? 'Keuangan') }}
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- KARTU INFO BUDGET REAL-TIME (Khusus TU / Admin) --}}
            @if ($isTu && $budgetInfo)
                <div class="mt-4 pt-4 border-t border-md-outline-variant/60 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-md-on-surface">
                            Informasi Anggaran Pos: <span class="font-mono">{{ $budgetInfo['kode'] }}</span> - {{ $budgetInfo['nama'] }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold border {{ $budgetInfo['status'] === 'Aman' ? 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary/25' : 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline' }}">
                            Status: {{ $budgetInfo['status'] }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-md-outline-variant/70 bg-md-surface-container-low rounded-xl border border-md-outline-variant/80 text-xs overflow-hidden">
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Plafon Disahkan</span>
                            <span class="font-mono font-bold text-md-on-surface tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['plafon'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Dana Terikat</span>
                            <span class="font-mono font-bold text-md-warning tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['dana_terikat'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Realisasi</span>
                            <span class="font-mono font-bold text-md-primary tabular-nums block mt-0.5">
                                Rp {{ number_format($budgetInfo['realisasi'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3">
                            <span class="text-md-on-surface-variant block text-[11px]">Sisa Tersedia</span>
                            <span class="font-mono font-bold {{ ($budgetInfo['sisa_tersedia'] ?? 0) <= 0 ? 'text-md-error' : 'text-md-tertiary' }} tabular-nums text-sm block mt-0.5">
                                Rp {{ number_format($budgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- PERINGATAN OVER BUDGET JIKA TOTAL DIMINTA MELEBIHI SISA --}}
                    @if ($isOverBudget)
                        <div class="p-4 rounded-xl bg-md-warning-container/75 border border-md-warning-outline text-md-on-warning-container text-xs space-y-2.5">
                            <div class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-md-warning shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div>
                                    <p class="font-bold">
                                        Perhatian: Total Permohonan (Rp {{ number_format($totalDiminta, 0, ',', '.') }}) melebihi Sisa Anggaran Tersedia (Rp {{ number_format($budgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}).
                                    </p>
                                    <p class="text-[11px] mt-0.5 opacity-90">
                                        Pengajuan ini berstatus Over Budget. Anda wajib memberikan alasan/catatan over budget yang jelas untuk pertimbangan approver dan Keuangan.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label for="catatan_over" class="block font-semibold text-md-on-warning-container mb-1">
                                    Catatan Alasan Over Budget *
                                </label>
                                <textarea
                                    id="catatan_over"
                                    wire:model="catatan_over"
                                    rows="2"
                                    placeholder="Jelaskan justifikasi kebutuhan mendesak dan alasan melampaui sisa plafon anggaran..."
                                    class="hallmark-field min-h-[72px] py-2 border-md-warning-outline @error('catatan_over') border-md-error @enderror"
                                ></textarea>
                                @error('catatan_over')
                                    <p class="text-xs text-md-error mt-1 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- SECTION 2: RINCIAN PENGAJUAN (DYNAMIC MULTI-ROW) --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-md-outline-variant/60">
                <div>
                    <h2 class="text-sm font-bold text-md-on-surface">
                        Rincian Item Pengajuan
                    </h2>
                    <p class="text-xs text-md-on-surface-variant mt-0.5">
                        Tambahkan item pengeluaran dengan perincian uraian, asnaf (khusus Zakat), dan jumlah nominal.
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="addItem"
                    class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-md-surface-container-high hover:bg-md-primary-container text-md-on-surface hover:text-md-on-primary-container text-xs font-semibold transition-colors cursor-pointer self-start sm:self-auto"
                >
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Baris</span>
                </button>
            </div>

            @error('items')
                <p class="text-xs text-md-error font-medium">{{ $message }}</p>
            @enderror

            {{-- Dynamic Rows --}}
            <div class="space-y-3">
                @foreach ($items as $index => $row)
                    <div wire:key="create-item-{{ $index }}" class="bg-md-surface-container-low rounded-xl p-4 border border-md-outline-variant/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-md-on-surface-variant">
                                Baris #{{ $index + 1 }}
                            </span>
                            @if (count($items) > 1)
                                <button
                                    type="button"
                                    wire:click="removeItem({{ $index }})"
                                    class="min-h-[40px] sm:min-h-[34px] px-2.5 py-1 text-xs font-semibold text-md-error hover:bg-md-error-container/60 rounded-lg transition-colors cursor-pointer"
                                    title="Hapus baris ini"
                                >
                                    Hapus
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            {{-- Uraian --}}
                            <div class="{{ $needsAsnaf ? 'sm:col-span-6' : 'sm:col-span-8' }}">
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">
                                    Uraian / Keterangan Kebutuhan *
                                </label>
                                <input
                                    type="text"
                                    wire:model="items.{{ $index }}.uraian"
                                    placeholder="Contoh: Bantuan Biaya Hidup 10 KK, Honor Konsumsi Panitia, dll."
                                    class="hallmark-field @error('items.' . $index . '.uraian') border-md-error @enderror"
                                />
                                @error('items.' . $index . '.uraian')
                                    <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Asnaf (Jika Sumber Dana Zakat) --}}
                            @if ($needsAsnaf)
                                <div class="sm:col-span-3">
                                    <label for="items_{{ $index }}_asnaf" class="block text-xs font-semibold text-md-on-surface mb-1">
                                        Asnaf Zakat *
                                    </label>
                                    <select
                                        id="items_{{ $index }}_asnaf"
                                        wire:model="items.{{ $index }}.asnaf_id"
                                        class="hallmark-field @error('items.' . $index . '.asnaf_id') border-md-error @enderror"
                                    >
                                        <option value="">Pilih Asnaf</option>
                                        @foreach ($asnafList as $asnaf)
                                            <option value="{{ $asnaf->id }}">{{ $asnaf->nama }}</option>
                                        @endforeach
                                    </select>
                                    @error('items.' . $index . '.asnaf_id')
                                        <p class="text-[11px] text-md-error mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            {{-- Jumlah Diminta --}}
                            <div class="{{ $needsAsnaf ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                                <label class="block text-xs font-semibold text-md-on-surface mb-1">
                                    Jumlah Permohonan (Rp) *
                                </label>
                                <div
                                    x-data="{
                                        display: '',
                                        init() {
                                            let val = $wire.get('items.{{ $index }}.jumlah_diminta');
                                            if (val || val === 0) this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                            $watch('$wire.items[{{ $index }}]?.jumlah_diminta', (v) => {
                                                if (!v && v !== 0) { this.display = ''; return; }
                                                this.display = new Intl.NumberFormat('id-ID').format(v.toString().replace(/\D/g, ''));
                                            });
                                        },
                                        onInput(e) {
                                            let clean = e.target.value.replace(/\D/g, '');
                                            this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                            e.target.value = this.display;
                                            $wire.set('items.{{ $index }}.jumlah_diminta', clean ? parseInt(clean, 10) : null, false);
                                        }
                                    }"
                                >
                                    <input
                                        type="text"
                                        x-model="display"
                                        @input="onInput($event)"
                                        @blur="$wire.$commit()"
                                        inputmode="numeric"
                                        placeholder="0"
                                        class="hallmark-field font-mono font-bold tabular-nums text-right @error('items.' . $index . '.jumlah_diminta') border-md-error @enderror"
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
            <div class="pt-4 border-t border-md-outline-variant/60 flex flex-col gap-3 bg-md-surface-container-low p-4 rounded-xl border border-md-outline-variant/80">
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
                                @if (! $isTu)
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
            </div>
        </div>

        {{-- SECTION 3: LAMPIRAN PERMOHONAN (OPSIONAL) --}}
        <div class="bg-md-surface-container-lowest rounded-2xl border border-md-outline-variant p-5 space-y-3">
            <div class="pb-3 border-b border-md-outline-variant/60">
                <h2 class="text-sm font-bold text-md-on-surface">
                    Lampiran Permohonan (Opsional)
                </h2>
                <p class="text-xs text-md-on-surface-variant mt-0.5">
                    Unggah TOR, RAB, surat undangan, atau dokumen pendukung lain (PDF, JPG, PNG, WEBP &bull; maks. {{ $maxLampiranLabel }} per berkas).
                </p>
            </div>

            <div>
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
                        <div wire:key="create-lampiran-{{ $fileIdx }}" class="p-3 rounded-xl border border-md-outline-variant/80 bg-md-surface-container-low flex items-center justify-between gap-2 text-xs">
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
                href="{{ route('permohonan.index') }}"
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
                Simpan Draft
            </button>
            <button
                type="button"
                wire:click="submitNow"
                class="min-h-[44px] px-6 py-2.5 rounded-full bg-md-primary hover:bg-md-primary-hover text-md-on-primary text-xs font-semibold transition-colors cursor-pointer"
            >
                Ajukan Sekarang
            </button>
        </div>
        @error('pemohon_limit')
            <p class="text-xs text-md-error text-right mt-1">{{ $message }}</p>
        @enderror
        @error('approval_chain')
            <p class="text-xs text-md-error text-right mt-1 font-medium">{{ $message }}</p>
        @enderror
    </div>
</div>
