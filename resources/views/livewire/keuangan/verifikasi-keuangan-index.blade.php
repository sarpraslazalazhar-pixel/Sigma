<div class="space-y-5">
    <header class="space-y-1">
        <h1 class="text-xl font-bold tracking-tight text-[#0F2F57] sm:text-2xl">Verifikasi Keuangan</h1>
        <p class="max-w-prose text-sm text-[#424750]">
            Persetujuan nominal Permohonan Dana sebelum penerbitan Pencairan PPD serta pemeriksaan kelengkapan rincian dan bukti transaksi Laporan (UMP).
        </p>
    </header>

    @if (session()->has('success'))
        <p role="status" class="rounded-2xl border border-emerald-200 bg-[#D0F7E3]/60 px-4 py-3 text-sm font-medium text-[#002114]">
            {{ session('success') }}
        </p>
    @endif

    {{-- TAB UTAMA: VERIFIKASI PERMOHONAN DANA vs VERIFIKASI LAPORAN (UMP) --}}
    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis antrean Verifikasi Keuangan">
        <button
            type="button"
            wire:click="setActiveTab('permohonan')"
            role="tab"
            aria-selected="{{ $activeTab === 'permohonan' ? 'true' : 'false' }}"
            class="inline-flex min-h-[44px] items-center gap-2 rounded-full border px-5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $activeTab === 'permohonan' ? 'border-[#0F2F57] bg-[#0F2F57] text-white' : 'border-[#CBD5E1] bg-white text-[#424750] hover:bg-[#E9EFF6]' }}"
        >
            <span>Verifikasi Permohonan Dana</span>
            <span class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $activeTab === 'permohonan' ? 'bg-white text-[#0F2F57]' : 'bg-[#E9EFF6] text-[#0F2F57]' }}">
                {{ $permohonanCounts['menunggu_keuangan'] ?? 0 }}
            </span>
        </button>

        <button
            type="button"
            wire:click="setActiveTab('laporan')"
            role="tab"
            aria-selected="{{ $activeTab === 'laporan' ? 'true' : 'false' }}"
            class="inline-flex min-h-[44px] items-center gap-2 rounded-full border px-5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $activeTab === 'laporan' ? 'border-[#0F2F57] bg-[#0F2F57] text-white' : 'border-[#CBD5E1] bg-white text-[#424750] hover:bg-[#E9EFF6]' }}"
        >
            <span>Verifikasi Laporan (UMP)</span>
            <span class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $activeTab === 'laporan' ? 'bg-white text-[#0F2F57]' : 'bg-[#E9EFF6] text-[#0F2F57]' }}">
                {{ $counts['belum'] ?? 0 }}
            </span>
        </button>
    </div>

    @if ($activeTab === 'permohonan')
        {{-- TAB 1: ANTREAN VERIFIKASI & PERSETUJUAN PERMOHONAN DANA --}}
        <section aria-label="Antrean verifikasi Permohonan Dana" class="overflow-hidden rounded-2xl border border-[#CBD5E1] bg-white">
            @php
                $pmhTabs = [
                    'menunggu_keuangan' => 'Menunggu Keuangan',
                    'menunggu_tu' => 'Menunggu Pos Anggaran TU',
                    'siap_cair' => 'Disetujui (Siap PPD)',
                    'semua' => 'Semua',
                ];
            @endphp

            <div class="space-y-4 border-b border-[#CBD5E1] bg-[#F1F5F9] p-4 sm:p-5">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter status Permohonan Dana">
                    @foreach ($pmhTabs as $tabKey => $tabLabel)
                        @php
                            $isSelected = $permohonanFilter === $tabKey;
                        @endphp
                        <button
                            type="button"
                            wire:click="setPermohonanFilter('{{ $tabKey }}')"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $isSelected ? 'border-[#0F2F57] bg-[#DCE5F6] text-[#001B3E]' : 'border-[#CBD5E1] bg-white text-[#424750] hover:bg-[#E9EFF6]' }}"
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $isSelected ? 'bg-[#0F2F57] text-white' : 'bg-[#E9EFF6] text-[#0F2F57]' }}">
                                {{ $permohonanCounts[$tabKey] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <label class="grid gap-1 text-xs font-medium text-[#424750]">
                        Cari Permohonan Dana
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="No. Pengajuan, kegiatan, unit, pos anggaran, atau pemohon..."
                            class="min-h-[48px] min-w-0 rounded-xl border border-[#727782] bg-white px-3.5 text-sm font-normal text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                        >
                    </label>
                    <label class="grid gap-1 text-xs font-medium text-[#424750]">
                        Status antrean
                        <select
                            wire:key="permohonan-status-filter"
                            wire:model.live="permohonanFilter"
                            class="min-h-[48px] rounded-xl border border-[#727782] bg-white px-3.5 text-sm font-normal text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                        >
                            @foreach ($pmhTabs as $tabKey => $tabLabel)
                                <option value="{{ $tabKey }}" @selected($permohonanFilter === $tabKey)>{{ $tabLabel }} ({{ $permohonanCounts[$tabKey] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            <p wire:loading role="status" class="border-b border-slate-200 px-4 py-2 text-sm text-[#424750]">Memperbarui antrean…</p>
            @error('permohonanApprovedAmounts')
                <p role="alert" class="border-b border-red-200 bg-[#FFDAD6] px-4 py-3 text-sm font-medium text-[#410002]">{{ $message }}</p>
            @enderror
            @error('permohonanCancelNotes')
                <p role="alert" class="border-b border-red-200 bg-[#FFDAD6] px-4 py-3 text-sm font-medium text-[#410002]">{{ $message }}</p>
            @enderror

            <ul class="divide-y divide-slate-200">
                @forelse ($permohonanItems as $pmhItem)
                    <li wire:key="verifikasi-pmh-{{ $pmhItem['id'] }}" class="space-y-3.5 p-4 sm:p-5">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ $pmhItem['url'] }}" wire:navigate
                                        class="inline-flex min-h-[44px] items-center break-all font-mono text-sm font-bold text-[#0F2F57] underline underline-offset-4">
                                        {{ $pmhItem['number'] }}
                                    </a>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $pmhItem['statusBadge']['class'] }}">
                                        {{ $pmhItem['statusBadge']['label'] }}
                                    </span>
                                    @if ($pmhItem['catatanOver'])
                                        <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                            Over Budget
                                        </span>
                                    @endif
                                </div>

                                <p class="break-words text-sm font-semibold text-[#171C22]">{{ $pmhItem['activity'] }}</p>
                                <p class="break-words text-xs text-[#424750]">
                                    {{ implode(' · ', array_filter([
                                        $pmhItem['unit'],
                                        $pmhItem['budget'],
                                        $pmhItem['pemohonName'] . ' (' . $pmhItem['pemohonRole'] . ')',
                                        $pmhItem['date']?->format('d/m/Y'),
                                    ])) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ $pmhItem['url'] }}" wire:navigate
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#727782] bg-white px-4 text-xs font-semibold text-[#0F2F57] hover:bg-[#F1F5F9] transition-colors">
                                    Lihat Rincian
                                </a>

                                @if ($pmhItem['canApproveFinance'])
                                    <button
                                        type="button"
                                        wire:click="pilihPermohonan({{ $pmhItem['id'] }})"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#0F2F57] px-5 text-xs font-semibold text-white hover:bg-[#1E60D5] transition-colors cursor-pointer"
                                    >
                                        Proses Keuangan
                                    </button>
                                @elseif ($pmhItem['status'] === 'diketahui_kadiv' && $pmhItem['isSelfOrPengusul'])
                                    <span class="text-xs text-[#424750]">Pengajuan Anda sendiri (diproses akun Keuangan lain).</span>
                                @elseif ($pmhItem['canAssignBudget'])
                                    <a href="{{ $pmhItem['url'] }}" wire:navigate
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-amber-600 px-5 text-xs font-semibold text-white hover:bg-amber-700 transition-colors">
                                        Tetapkan Pos Anggaran TU
                                    </a>
                                @elseif ($pmhItem['canCairkan'])
                                    <a href="{{ $pmhItem['cairkanUrl'] }}" wire:navigate
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#006C4C] px-5 text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                                        Terbitkan PPD
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 rounded-xl bg-[#F1F5F9] p-3 sm:grid-cols-3 text-xs">
                            <div>
                                <span class="block text-[11px] text-[#424750]">Nominal Diajukan</span>
                                <span class="font-bold tabular-nums text-[#0F2F57]">
                                    Rp {{ number_format($pmhItem['totalDiminta'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                @php
                                    $nominal = $pmhItem['totalDisetujui'] ?? $pmhItem['totalSementara'];
                                @endphp
                                <span class="block text-[11px] text-[#424750]">
                                    {{ $pmhItem['totalSementara'] !== null ? 'Nominal Sementara' : 'Nominal Disetujui' }}
                                </span>
                                <span class="font-bold tabular-nums {{ $pmhItem['totalDisetujui'] !== null ? 'text-[#006C4C]' : 'text-slate-600' }}">
                                    {{ $nominal !== null ? 'Rp '.number_format($nominal, 0, ',', '.') : 'Belum ditentukan' }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-[#424750]">Jumlah Item Rincian</span>
                                <span class="font-semibold tabular-nums text-[#171C22]">
                                    {{ $pmhItem['items']->count() }} baris
                                </span>
                            </div>
                        </div>

                        {{-- INLINE PANEL PROSES KEUANGAN --}}
                        @if ($selectedPermohonanId === $pmhItem['id'] && $pmhItem['canApproveFinance'])
                            <div class="space-y-4 rounded-2xl border-2 border-[#DCE5F6] bg-white p-4 sm:p-5">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                    <div>
                                        <h3 class="text-sm font-bold text-[#0F2F57]">
                                            Persetujuan Keuangan: {{ $pmhItem['number'] }}
                                        </h3>
                                        <p class="text-xs text-[#424750]">
                                            Setujui menyimpan nominal sementara. Setujui &amp; Proses memberi persetujuan final dan membuka penerbitan PPD.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="tutupPermohonan"
                                        class="min-h-[36px] px-3 py-1 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
                                    >
                                        Tutup
                                    </button>
                                </div>

                                @if ($confirmingCancelPermohonan)
                                    <div class="space-y-3 rounded-xl border border-red-200 bg-red-50/70 p-4">
                                        <h4 class="text-xs font-bold text-red-900">Konfirmasi Pembatalan (Void) Permohonan</h4>
                                        <textarea
                                            wire:model="permohonanCancelNotes"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Tuliskan alasan pembatalan (minimal 5 karakter)..."
                                            class="w-full rounded-xl border border-red-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-red-600 focus:outline-hidden"
                                        ></textarea>
                                        @error('permohonanCancelNotes')
                                            <p class="text-xs text-red-700 font-medium">{{ $message }}</p>
                                        @enderror
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                wire:click="$set('confirmingCancelPermohonan', false)"
                                                class="min-h-[40px] px-4 rounded-full border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                            >
                                                Kembali
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="batalkanPermohonan({{ $pmhItem['id'] }})"
                                                class="min-h-[40px] px-5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold cursor-pointer"
                                            >
                                                Konfirmasi Batalkan (Void)
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                                        <table class="w-full text-left text-xs">
                                            <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                                                <tr>
                                                    <th class="py-2.5 px-3">Uraian</th>
                                                    <th class="py-2.5 px-3 text-right">Diminta</th>
                                                    <th class="py-2.5 px-3 w-44 text-right">Disetujui (Rp)</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($pmhItem['items'] as $pmhRow)
                                                    <tr wire:key="vk-pmh-row-{{ $pmhItem['id'] }}-{{ $pmhRow->id }}">
                                                        <td class="py-2 px-3 font-medium text-slate-800">{{ $pmhRow->uraian }}</td>
                                                        <td class="py-2 px-3 text-right font-mono tabular-nums text-slate-600">
                                                            Rp {{ number_format($pmhRow->jumlah_diminta, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-2 px-3 text-right">
                                                            <div
                                                                x-data="{
                                                                    display: '',
                                                                    init() {
                                                                        let val = $wire.get('permohonanApprovedAmounts.{{ $pmhRow->id }}');
                                                                        if (val || val === 0) {
                                                                            this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                                                        }
                                                                        $watch('$wire.permohonanApprovedAmounts.{{ $pmhRow->id }}', (v) => {
                                                                            if (v === null || v === undefined || v === '') {
                                                                                this.display = '';
                                                                                return;
                                                                            }
                                                                            const clean = v.toString().replace(/\D/g, '');
                                                                            const formatted = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                                            if (this.display !== formatted) {
                                                                                this.display = formatted;
                                                                            }
                                                                        });
                                                                    },
                                                                    onInput(e) {
                                                                        let clean = e.target.value.replace(/\D/g, '');
                                                                        this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                                        e.target.value = this.display;
                                                                        $wire.set('permohonanApprovedAmounts.{{ $pmhRow->id }}', clean !== '' ? parseInt(clean, 10) : null, false);
                                                                    }
                                                                }"
                                                                class="relative flex items-center"
                                                            >
                                                                <span class="pointer-events-none absolute left-2.5 text-[11px] font-semibold text-slate-400">Rp</span>
                                                                <input
                                                                    type="text"
                                                                    x-model="display"
                                                                    @input="onInput($event)"
                                                                    @blur="if (display === '') { display = '0'; $wire.set('permohonanApprovedAmounts.{{ $pmhRow->id }}', 0, false); }"
                                                                    inputmode="numeric"
                                                                    placeholder="0"
                                                                    aria-label="Nominal disetujui (Rp) untuk {{ $pmhRow->uraian }}"
                                                                    class="w-full min-h-[38px] rounded-lg border border-slate-300 text-xs font-bold text-slate-900 pl-8 pr-2.5 py-1 text-right tabular-nums focus:border-[#1E60D5] focus:outline-hidden @error('permohonanApprovedAmounts.' . $pmhRow->id) border-red-500 @enderror"
                                                                    required
                                                                />
                                                            </div>
                                                            @error("permohonanApprovedAmounts.{$pmhRow->id}")
                                                                <p class="text-[11px] text-red-600 mt-1 text-right">{{ $message }}</p>
                                                            @enderror
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @error('permohonanApprovedAmounts')
                                        <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                    @enderror

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                                            Catatan Keuangan (Opsional)
                                        </label>
                                        <textarea
                                            wire:model="permohonanNotes"
                                            rows="2"
                                            placeholder="Catatan verifikasi atau penyesuaian nominal..."
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#1E60D5] focus:outline-hidden"
                                        ></textarea>
                                    </div>

                                    <div
                                        x-data="{ confirmOpen: false, confirmAndProcess: false }"
                                        class="space-y-3 pt-2 border-t border-slate-100"
                                    >
                                        @include('livewire.partials.approval-read-carefully-warning')

                                        <div class="flex flex-wrap items-center justify-end gap-2.5">
                                            <button
                                                type="button"
                                                wire:click="bukaBatalPermohonan({{ $pmhItem['id'] }})"
                                                class="min-h-[44px] px-4 py-2 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 text-xs font-semibold transition-colors cursor-pointer"
                                            >
                                                Batalkan
                                            </button>
                                            <a
                                                href="{{ route('permohonan.detail', ['id' => $pmhItem['id'], 'tolak' => 1]) }}"
                                                wire:navigate
                                                class="inline-flex min-h-[44px] items-center px-4 py-2 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 text-xs font-semibold transition-colors"
                                            >
                                                Tolak Pengajuan
                                            </a>
                                            <button
                                                type="button"
                                                @click="confirmAndProcess = false; confirmOpen = true"
                                                wire:loading.attr="disabled"
                                                class="min-h-[44px] px-5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                            >
                                                Setujui
                                            </button>
                                            <button
                                                type="button"
                                                @click="confirmAndProcess = true; confirmOpen = true"
                                                wire:loading.attr="disabled"
                                                class="min-h-[44px] px-6 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                            >
                                                Setujui &amp; Proses
                                            </button>
                                        </div>

                                        <div
                                            x-show="confirmOpen"
                                            x-cloak
                                            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
                                            role="dialog"
                                            aria-modal="true"
                                            aria-label="Konfirmasi Persetujuan Permohonan"
                                        >
                                            <div
                                                @click.outside="confirmOpen = false"
                                                class="bg-white rounded-3xl border border-slate-200 shadow-xl max-w-md w-full p-6 space-y-4"
                                            >
                                                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                                    <h3 class="text-base font-bold text-[#0F2F57]" x-text="confirmAndProcess ? 'Konfirmasi Setujui & Proses PPD' : 'Konfirmasi Persetujuan Sementara'"></h3>
                                                    <button
                                                        type="button"
                                                        @click="confirmOpen = false"
                                                        class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                @include('livewire.partials.approval-read-carefully-warning')

                                                <p class="text-xs text-slate-700" x-text="confirmAndProcess ? 'Permohonan siap diproses ke PPD dan tidak bisa ditolak lagi.' : 'Nominal disimpan, tetapi permohonan belum bisa dicairkan dan masih bisa ditolak.'"></p>

                                                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button
                                                        type="button"
                                                        @click="confirmOpen = false"
                                                        class="min-h-[42px] px-4 py-2 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                                    >
                                                        Periksa Kembali
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="confirmOpen = false; if (confirmAndProcess) { $wire.setujuiDanProsesPermohonan({{ $pmhItem['id'] }}); } else { $wire.setujuiPermohonan({{ $pmhItem['id'] }}); }"
                                                        class="min-h-[42px] px-5 py-2 rounded-full text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                                        :class="confirmAndProcess ? 'bg-[#1E60D5] hover:bg-[#0F2F57]' : 'bg-emerald-700 hover:bg-emerald-800'"
                                                        x-text="confirmAndProcess ? 'Setujui & Proses' : 'Setujui Sementara'"
                                                    >
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-[#424750]">
                        {{ $search !== '' || $permohonanFilter !== 'semua'
                            ? 'Tidak ada Permohonan Dana yang cocok dengan filter atau pencarian.'
                            : 'Belum ada Permohonan Dana di antrean verifikasi.' }}
                    </li>
                @endforelse
            </ul>
        </section>
    @else
        {{-- TAB 2: ANTREAN VERIFIKASI & PERSETUJUAN LAPORAN (UMP) --}}
        <section aria-label="Antrean verifikasi Laporan" class="overflow-hidden rounded-2xl border border-[#CBD5E1] bg-white">
            @php
                $statusTabs = [
                    'belum' => 'Menunggu Verifikasi',
                    'menunggu_persetujuan' => 'Menunggu Persetujuan Mgr / Kadiv Keu',
                    'perbaikan' => 'Perlu Perbaikan',
                    'terverifikasi' => 'Terverifikasi / Selesai',
                    'semua' => 'Semua',
                ];
            @endphp

            <div class="space-y-4 border-b border-[#CBD5E1] bg-[#F1F5F9] p-4 sm:p-5">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter status verifikasi Laporan">
                    @foreach ($statusTabs as $tabKey => $tabLabel)
                        @php
                            $isSelected = $filterStatus === $tabKey;
                        @endphp
                        <button
                            type="button"
                            wire:click="setFilterStatus('{{ $tabKey }}')"
                            role="tab"
                            aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $isSelected ? 'border-[#0F2F57] bg-[#DCE5F6] text-[#001B3E]' : 'border-[#CBD5E1] bg-white text-[#424750] hover:bg-[#E9EFF6]' }}"
                        >
                            <span>{{ $tabLabel }}</span>
                            <span class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $isSelected ? 'bg-[#0F2F57] text-white' : 'bg-[#E9EFF6] text-[#0F2F57]' }}">
                                {{ $counts[$tabKey] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <label class="grid gap-1 text-xs font-medium text-[#424750]">
                        Cari Laporan
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="No. PPD, kegiatan, unit, pos anggaran, atau PJ..."
                            class="min-h-[48px] min-w-0 rounded-xl border border-[#727782] bg-white px-3.5 text-sm font-normal text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                        >
                    </label>
                    <label class="grid gap-1 text-xs font-medium text-[#424750]">
                        Status antrean
                        <select
                            wire:key="laporan-status-filter"
                            wire:model.live="filterStatus"
                            class="min-h-[48px] rounded-xl border border-[#727782] bg-white px-3.5 text-sm font-normal text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                        >
                            @foreach ($statusTabs as $tabKey => $tabLabel)
                                <option value="{{ $tabKey }}" @selected($filterStatus === $tabKey)>{{ $tabLabel }} ({{ $counts[$tabKey] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            <p wire:loading role="status" class="border-b border-slate-200 px-4 py-2 text-sm text-[#424750]">Memperbarui antrean…</p>
            @error('catatan')
                <p id="kesalahan-catatan" role="alert" class="border-b border-red-200 bg-[#FFDAD6] px-4 py-3 text-sm font-medium text-[#410002]">{{ $message }}</p>
            @enderror
            @error('approvalNotes')
                <p id="kesalahan-persetujuan" role="alert" class="border-b border-red-200 bg-[#FFDAD6] px-4 py-3 text-sm font-medium text-[#410002]">{{ $message }}</p>
            @enderror

            <ul class="divide-y divide-slate-200">
                @forelse ($items as $item)
                    <li wire:key="verifikasi-ump-{{ $item['id'] }}" class="space-y-3.5 p-4 sm:p-5">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ $item['url'] }}" wire:navigate
                                        class="inline-flex min-h-[44px] items-center break-all font-mono text-sm font-bold text-[#0F2F57] underline underline-offset-4">
                                        {{ $item['number'] }}
                                    </a>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $item['statusBadge']['class'] }}">
                                        {{ $item['statusBadge']['label'] }}
                                    </span>
                                    @if ($item['verified'])
                                        <span class="inline-flex items-center rounded-full border border-emerald-200 bg-[#D0F7E3] px-2.5 py-0.5 text-[11px] font-semibold text-[#002114]">
                                            Terverifikasi{{ $item['reviewer'] ? ' · '.$item['reviewer'] : '' }}
                                        </span>
                                    @endif
                                </div>

                                <p class="break-words text-sm font-semibold text-[#171C22]">{{ $item['activity'] }}</p>
                                <p class="break-words text-xs text-[#424750]">
                                    {{ implode(' · ', array_filter([
                                        $item['unit'],
                                        $item['budget'],
                                        'PJ: '.$item['pjName'],
                                        $item['date']?->format('d/m/Y'),
                                    ])) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ $item['url'] }}" wire:navigate
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#727782] bg-white px-4 text-xs font-semibold text-[#0F2F57] hover:bg-[#F1F5F9] transition-colors">
                                    Lihat Detail Laporan
                                </a>

                                @if ($item['canReview'])
                                    <button type="button" wire:click="pilih({{ $item['id'] }})"
                                        aria-expanded="{{ $dokumenDipilih === $item['id'] ? 'true' : 'false' }}"
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#0F2F57] px-5 text-xs font-semibold text-white hover:bg-[#1E60D5] transition-colors cursor-pointer">
                                        Periksa Kelengkapan
                                    </button>
                                @elseif ($item['isResponsible'] && ! $item['verified'] && ! $item['returned'])
                                    <p class="max-w-[16rem] text-xs text-[#424750]">
                                        Anda adalah PJ Laporan ini (tidak dapat memverifikasi sendiri).
                                    </p>
                                @endif

                                @if ($item['canUnverify'])
                                    <button type="button" wire:click="batalVerifikasi({{ $item['id'] }})"
                                        wire:confirm="Batalkan verifikasi dan kembalikan Laporan ke antrean?"
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#727782] px-4 text-xs font-semibold text-[#424750] hover:bg-[#F1F5F9] transition-colors cursor-pointer">
                                        Batalkan Verifikasi
                                    </button>
                                @endif

                                @if ($item['canApprove'])
                                    <button type="button" wire:click="bukaPersetujuan({{ $item['id'] }}, 'setuju')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#006C4C] px-4 text-xs font-semibold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                                        Setujui
                                    </button>
                                    <button type="button" wire:click="bukaPersetujuan({{ $item['id'] }}, 'perbaikan')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-amber-600 px-4 text-xs font-semibold text-white hover:bg-amber-700 transition-colors cursor-pointer">
                                        Minta Perbaikan
                                    </button>
                                    <button type="button" wire:click="bukaPersetujuan({{ $item['id'] }}, 'batal')"
                                        wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#BA1A1A] px-4 text-xs font-semibold text-[#BA1A1A] hover:bg-[#FFDAD6]/40 transition-colors cursor-pointer">
                                        Void
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 rounded-xl bg-[#F1F5F9] p-3 sm:grid-cols-4 text-xs">
                            <div>
                                <span class="block text-[11px] text-[#424750]">Dana Diterima</span>
                                <span class="font-bold tabular-nums text-[#0F2F57]">
                                    Rp {{ number_format($item['amount'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-[#424750]">Total Penggunaan</span>
                                <span class="font-bold tabular-nums text-[#171C22]">
                                    Rp {{ number_format($item['usedAmount'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-[#424750]">Saldo / Defisit</span>
                                @if ($item['kekurangan'] > 0 || $item['saldo'] < 0)
                                    <span class="font-bold tabular-nums text-[#BA1A1A]">
                                        Defisit Rp {{ number_format(abs($item['saldo']), 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="font-bold tabular-nums text-[#006C4C]">
                                        Rp {{ number_format($item['saldo'], 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                            <div>
                                <span class="block text-[11px] text-[#424750]">Rincian &amp; Bukti Transaksi</span>
                                <span class="font-semibold tabular-nums text-[#171C22]">
                                    {{ $item['itemsCount'] }} baris · {{ $item['buktiCount'] }} bukti transaksi
                                </span>
                            </div>
                        </div>

                        @if ($item['note'] !== null)
                            <div class="rounded-xl border border-slate-200 bg-[#E9EFF6]/60 px-3.5 py-2.5 text-xs text-[#171C22] space-y-0.5">
                                <span class="block text-[11px] font-semibold text-[#424750]">
                                    Catatan Verifikasi{{ $item['reviewer'] ? ' ('.$item['reviewer'].')' : '' }}
                                </span>
                                <p class="whitespace-pre-wrap break-words">{{ $item['note'] }}</p>
                            </div>
                        @endif

                        @if ($item['canReview'] && $dokumenDipilih === $item['id'])
                            <form wire:submit="verifikasi({{ $item['id'] }})"
                                class="space-y-3 rounded-2xl border border-[#CBD5E1] bg-[#F1F5F9] p-4">
                                <label for="catatan-verifikasi-{{ $item['id'] }}" class="block text-sm font-semibold text-[#0F2F57]">
                                    Periksa Kelengkapan Laporan
                                </label>
                                <p id="petunjuk-catatan-{{ $item['id'] }}" class="text-xs text-[#424750]">
                                    Catatan opsional untuk verifikasi; wajib diisi minimal 5 karakter jika dikembalikan ke PJ untuk perbaikan.
                                </p>
                                <textarea
                                    id="catatan-verifikasi-{{ $item['id'] }}"
                                    wire:model="catatan"
                                    aria-describedby="petunjuk-catatan-{{ $item['id'] }}{{ $errors->has('catatan') ? ' kesalahan-catatan' : '' }}"
                                    aria-invalid="{{ $errors->has('catatan') ? 'true' : 'false' }}"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Tuliskan catatan pemeriksaan atau alasan perbaikan..."
                                    class="w-full rounded-xl border border-[#727782] bg-white px-3.5 py-2.5 text-sm text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                                ></textarea>

                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#0F2F57] px-5 text-xs font-semibold text-white hover:bg-[#1E60D5] transition-colors cursor-pointer">
                                        Verifikasi &amp; Minta Persetujuan
                                    </button>
                                    <button type="button" wire:click="kembalikan({{ $item['id'] }})" wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-amber-700 bg-[#FEF3C7] px-4 text-xs font-semibold text-[#92400E] hover:bg-amber-200/70 transition-colors cursor-pointer">
                                        Kembalikan untuk Perbaikan
                                    </button>
                                    <button type="button" wire:click="tutupCatatan" wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full px-4 text-xs font-semibold text-[#424750] hover:bg-slate-200 transition-colors cursor-pointer">
                                        Tutup
                                    </button>
                                </div>
                            </form>
                        @endif

                        @if ($item['canApprove'] && $approvalTargetId === $item['id'])
                            <form
                                wire:submit="prosesPersetujuan({{ $item['id'] }})"
                                class="space-y-3 rounded-2xl border-2 border-[#DCE5F6] bg-white p-4"
                            >
                                <h3 class="text-sm font-bold text-[#0F2F57]">
                                    @if ($approvalAction === 'setuju')
                                        Konfirmasi Persetujuan Laporan
                                    @elseif ($approvalAction === 'perbaikan')
                                        Minta Perbaikan Laporan
                                    @else
                                        Konfirmasi Void Laporan
                                    @endif
                                </h3>
                                <p class="text-xs text-[#424750]">
                                    @if ($approvalAction === 'setuju')
                                        Persetujuan dicatat dengan nama dan jabatan Anda pada tahap berjalan.
                                    @elseif ($approvalAction === 'perbaikan')
                                        Laporan dikembalikan ke Penanggung Jawab untuk perbaikan dan harus melalui Verifikasi Keuangan ulang.
                                    @else
                                        Laporan yang di-void tidak dapat diproses lebih lanjut.
                                    @endif
                                </p>

                                @if ($approvalAction === 'setuju')
                                    @include('livewire.partials.approval-read-carefully-warning', [
                                        'message' => 'Pastikan Anda telah membaca dan memeriksa seluruh rincian penggunaan dana, saldo/kekurangan, nomor bukti, serta lampiran nota Laporan dengan teliti sebelum menyetujui.',
                                    ])
                                @endif

                                <div>
                                    <label for="approval-notes-{{ $item['id'] }}" class="block text-xs font-semibold text-[#424750] mb-1">
                                        Catatan {{ $approvalAction === 'setuju' ? '(Opsional)' : '(Wajib, minimal 5 karakter)' }}
                                    </label>
                                    <textarea
                                        id="approval-notes-{{ $item['id'] }}"
                                        wire:model="approvalNotes"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Tuliskan catatan di sini..."
                                        class="w-full rounded-xl border border-[#727782] bg-white px-3.5 py-2.5 text-sm text-[#171C22] focus:border-2 focus:border-[#0F2F57] focus:outline-hidden"
                                    ></textarea>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full px-5 text-xs font-semibold text-white transition-colors cursor-pointer {{ $approvalAction === 'setuju' ? 'bg-[#006C4C] hover:bg-emerald-800' : ($approvalAction === 'perbaikan' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-[#BA1A1A] hover:bg-red-800') }}">
                                        Konfirmasi
                                    </button>
                                    <button type="button" wire:click="tutupPersetujuan" wire:loading.attr="disabled"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#CBD5E1] px-4 text-xs font-semibold text-[#424750] hover:bg-[#F1F5F9] transition-colors cursor-pointer">
                                        Tutup
                                    </button>
                                </div>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-[#424750]">
                        {{ $search !== '' || $filterStatus !== 'semua'
                            ? 'Tidak ada Laporan yang cocok dengan filter atau pencarian.'
                            : 'Belum ada Laporan di antrean atau riwayat verifikasi.' }}
                    </li>
                @endforelse
            </ul>
        </section>
    @endif
</div>