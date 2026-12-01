<div class="space-y-6">
    {{-- Top Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('permohonan.index') }}"
                wire:navigate
                class="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors"
                title="Kembali ke daftar permohonan"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-bold text-[#0F2F57] tracking-tight font-mono">
                        {{ $permohonan->no_pengajuan ?: 'DRAFT PERMOHONAN' }}
                    </h1>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusBadge['class'] }}">
                        {{ $statusBadge['label'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Diajukan oleh <span class="font-semibold text-slate-700">{{ $permohonan->user?->name ?? '-' }}</span>
                    @if ($permohonan->pengusul && $permohonan->pengusul_id !== $permohonan->user_id)
                        &bull; Diusulkan oleh <span class="font-semibold text-slate-700">{{ $permohonan->pengusul->name }}</span>
                    @endif
                    pada {{ $permohonan->submitted_at ? $permohonan->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : ($permohonan->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB') }}
                </p>
            </div>
        </div>

        {{-- Action Buttons Header --}}
        <div class="flex items-center gap-2 flex-wrap">
            {{-- Tombol Cetak PDF --}}
            <a
                href="{{ route('permohonan.cetak-pdf', $permohonan->id) }}"
                target="_blank"
                class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak PDF</span>
            </a>
            @if ($this->canEdit)
                <a
                    href="{{ route('permohonan.edit', $permohonan->id) }}"
                    wire:navigate
                    class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors inline-flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Permohonan</span>
                </a>
            @endif

            @if ($this->canChangePemohon)
                <button
                    type="button"
                    wire:click="openChangePemohonModal"
                    class="min-h-[44px] px-4 py-2.5 rounded-full border border-amber-300 bg-amber-50 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Alih Pejabat Pemohon</span>
                </button>
            @endif

            {{-- Resubmit jika Draft / Perlu Perbaikan --}}
            @if ($canResubmit)
                <button
                    type="button"
                    wire:click="submitPermohonan"
                    wire:loading.attr="disabled"
                    class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer m3-press inline-flex items-center gap-2 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="submitPermohonan">Ajukan Permohonan</span>
                    <span wire:loading wire:target="submitPermohonan" class="inline-flex items-center gap-1.5">
                        <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span>Memproses...</span>
                    </span>
                </button>
            @endif

            {{-- Tombol Batal Pengaju --}}
            @if ($canCancel)
                <button
                    type="button"
                    wire:click="openAction('batal')"
                    class="min-h-[44px] px-4 py-2.5 rounded-full border border-red-200 text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                >
                    Void Pengajuan
                </button>
            @endif
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 110 18A9 9 0 0112 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- OVER BUDGET ALERT BANNER --}}
    @if ($permohonan->catatan_over)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-1.5 shadow-2xs">
            <div class="flex items-center gap-2 font-bold text-amber-800">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Dokumen Berstatus Over Budget</span>
            </div>
            <p class="text-amber-950 font-medium pl-6">
                Catatan Alasan: "{{ $permohonan->catatan_over }}"
            </p>
        </div>
    @endif

    {{-- SECTION 1: METADATA UTAMA --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-2 border-b border-slate-100">
            Rincian Dokumen Permohonan
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-slate-400 block text-[11px]">Nama Kegiatan / Keperluan</span>
                <span class="font-bold text-slate-900 text-sm block mt-0.5">
                    {{ $permohonan->nama_kegiatan }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Program</span>
                <span class="font-semibold text-slate-800 block mt-0.5">
                    {{ $permohonan->kodeAnggaran?->nama ?? $permohonan->program }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Unit / Divisi</span>
                <span class="font-semibold text-slate-800 block mt-0.5">
                    {{ $permohonan->unit?->nama_lengkap ?? '-' }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Sumber Dana</span>
                <span class="font-semibold text-slate-800 block mt-0.5">
                    {{ $permohonan->sumberDana?->nama ?? '-' }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Mata Anggaran</span>
                <span class="font-mono font-semibold {{ $permohonan->kodeAnggaran ? 'text-slate-800' : 'text-amber-700 font-sans' }} block mt-0.5">
                    {{ $permohonan->kodeAnggaran ? ($permohonan->kodeAnggaran->kode . ' — ' . $permohonan->kodeAnggaran->nama) : 'Belum ditetapkan oleh Petugas TU' }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Jadwal Kegiatan</span>
                <span class="font-semibold text-slate-800 block mt-0.5 tabular-nums">
                    {{ $permohonan->tgl_mulai ? $permohonan->tgl_mulai->format('d/m/Y') : '-' }}
                    {{ $permohonan->tgl_selesai ? 's.d ' . $permohonan->tgl_selesai->format('d/m/Y') : '' }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Total Diminta</span>
                <span class="font-bold text-[#0F2F57] text-sm block mt-0.5 tabular-nums">
                    Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-slate-400 block text-[11px]">Total Disetujui</span>
                <span class="font-bold text-emerald-700 text-sm block mt-0.5 tabular-nums">
                    {{ $permohonan->total_disetujui !== null ? 'Rp ' . number_format($permohonan->total_disetujui, 0, ',', '.') : 'Belum Ditentukan' }}
                </span>
            </div>
            @if ($permohonan->atasan)
                <div>
                    <span class="text-slate-400 block text-[11px]">Atasan Langsung Ditunjuk</span>
                    <span class="font-semibold text-slate-800 block mt-0.5">
                        {{ $permohonan->atasan->name }}
                        <span class="text-[11px] text-slate-500 font-normal">({{ $permohonan->atasan->jabatan ?? 'Manager' }})</span>
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- SECTION 1B: KONFIRMASI TANDA TANGAN DIGITAL (PROXY TU) --}}
    @include('livewire.partials.pending-signature-panel', ['pendingSignatureApprovals' => $pendingSignatureApprovals])

    {{-- SECTION 2: STEPPER TIMELINE PERSETUJUAN M3 --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider pb-2 border-b border-slate-100">
            Alur & Jenjang Persetujuan (Workflow Timeline)
        </h2>

        @php
            $sigService = new \App\Services\DigitalSignatureService;
            $latestSiklus = (new \App\Services\PermohonanWorkflow)->getCurrentCycle($permohonan);
            $approvalsByTahap = $permohonan->approvals->where('siklus', $latestSiklus)->keyBy('tahap');
            $signerPemohon = $approvalsByTahap->get('pemohon');
            $signerTu = $approvalsByTahap->get('tu_anggaran');
            $isSupervisorMode = ($approvalChain['mode'] ?? '') === 'supervisor' && ! empty($approvalChain['step3']);
            $signerStep1 = $isSupervisorMode
                ? $approvalsByTahap->get('atasan')
                : ($approvalsByTahap->get('kadiv') ?? $approvalsByTahap->get('atasan'));
            $signerKadiv = $approvalsByTahap->get('kadiv');
            $signerKeuangan = $approvalsByTahap->get('keuangan');
            $creatorLeveling = $permohonan->user?->leveling?->nama ?? ($permohonan->user?->jabatan ?? 'Supervisor');
            $resolveStepProxyRole = fn (?\App\Models\Approval $appr): string => $appr !== null
                ? $sigService->resolveProxyRoleLabel($sigService->resolveProxyActor($appr))
                : 'Perwakilan';

            $isStep1Done = in_array($permohonan->status, ['menunggu_kadiv', 'diketahui_kadiv', 'disetujui_keuangan', 'dicairkan', 'selesai'], true);
            $isKadivDone = in_array($permohonan->status, ['diketahui_kadiv', 'disetujui_keuangan', 'dicairkan', 'selesai'], true);
            $isFinalDone = in_array($permohonan->status, ['disetujui_keuangan', 'dicairkan', 'selesai'], true);

            $steps = [
                [
                    'key' => 'pengajuan',
                    'title' => 'Pengajuan (Dibuat)',
                    'role' => 'Pembuat: ' . ($permohonan->user?->name ?? '-') . ' (' . $creatorLeveling . ')',
                    'done' => $permohonan->status !== 'draft',
                    'date' => $permohonan->submitted_at,
                    'signer' => $permohonan->user?->name,
                    'pending_sig' => (bool) $signerPemohon?->isPendingSignatureConfirmation(),
                    'proxy_role' => $resolveStepProxyRole($signerPemohon),
                    'notes' => null,
                ],
            ];

            if ($permohonan->kode_anggaran_id === null || $signerTu) {
                $steps[] = [
                    'key' => 'tu_anggaran',
                    'title' => 'Penetapan Pos Anggaran (TU)',
                    'role' => 'Petugas TU / Admin',
                    'done' => $permohonan->kode_anggaran_id !== null && $permohonan->status !== 'menunggu_tu',
                    'date' => $signerTu?->signed_at,
                    'signer' => $signerTu?->signer_name,
                    'pending_sig' => false,
                    'proxy_role' => 'TU',
                    'notes' => $signerTu?->catatan,
                ];
            }

            if (! empty($approvalChain['auto_approve'])) {
                $steps[] = [
                    'key' => 'keuangan',
                    'title' => 'Persetujuan Otomatis (Kadiv Keuangan)',
                    'role' => 'Penyetuju: Kepala Divisi Keuangan',
                    'done' => $isFinalDone,
                    'date' => $signerKeuangan?->signed_at ?? $permohonan->submitted_at,
                    'signer' => $signerKeuangan?->signer_name ?? $permohonan->user?->name,
                    'pending_sig' => (bool) $signerKeuangan?->isPendingSignatureConfirmation(),
                    'proxy_role' => $resolveStepProxyRole($signerKeuangan),
                    'notes' => $signerKeuangan?->catatan,
                ];
            } else {
                if (! empty($approvalChain['step1'])) {
                    $step1Info = $approvalChain['step1'];
                    $steps[] = [
                        'key' => 'step1',
                        'title' => 'Pemeriksaan (' . $step1Info['label'] . ')',
                        'role' => 'Pemeriksa: ' . $step1Info['label'],
                        'done' => $isSupervisorMode ? $isStep1Done : $isKadivDone,
                        'date' => $signerStep1?->signed_at,
                        'signer' => $signerStep1?->signer_name,
                        'pending_sig' => (bool) $signerStep1?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerStep1),
                        'notes' => $signerStep1?->catatan,
                    ];
                }

                if ($isSupervisorMode && ! empty($approvalChain['step2'])) {
                    $step2Info = $approvalChain['step2'];
                    $steps[] = [
                        'key' => 'kadiv',
                        'title' => 'Pemeriksaan (' . $step2Info['label'] . ')',
                        'role' => 'Pemeriksa: ' . $step2Info['label'],
                        'done' => $isKadivDone,
                        'date' => $signerKadiv?->signed_at,
                        'signer' => $signerKadiv?->signer_name,
                        'pending_sig' => (bool) $signerKadiv?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerKadiv),
                        'notes' => $signerKadiv?->catatan,
                    ];
                }

                $finalStepInfo = $approvalChain['final_step'] ?? ($isSupervisorMode ? ($approvalChain['step3'] ?? null) : ($approvalChain['step2'] ?? null));
                if (! empty($finalStepInfo)) {
                    $steps[] = [
                        'key' => 'keuangan',
                        'title' => 'Persetujuan Keuangan',
                        'role' => 'Penyetuju: ' . $finalStepInfo['label'],
                        'done' => $isFinalDone,
                        'date' => $signerKeuangan?->signed_at,
                        'signer' => $signerKeuangan?->signer_name,
                        'pending_sig' => (bool) $signerKeuangan?->isPendingSignatureConfirmation(),
                        'proxy_role' => $resolveStepProxyRole($signerKeuangan),
                        'notes' => $signerKeuangan?->catatan,
                    ];
                }
            }

            if (in_array($permohonan->status, ['dicairkan', 'selesai'], true) || $permohonan->pencairan) {
                $steps[] = [
                    'key' => 'pencairan',
                    'title' => 'Pencairan PPD',
                    'role' => 'PJ: ' . ($permohonan->pencairan?->ump?->pj?->name ?? 'Manager Divisi'),
                    'done' => true,
                    'date' => $permohonan->pencairan?->tgl_cair,
                    'signer' => $permohonan->pencairan?->no_ppd,
                    'notes' => null,
                ];
            }

            if ($permohonan->status === 'selesai') {
                $steps[] = [
                    'key' => 'selesai',
                    'title' => 'Selesai (Laporan)',
                    'role' => 'Pertanggungjawaban dana selesai',
                    'done' => true,
                    'date' => $permohonan->pencairan?->ump?->updated_at,
                    'signer' => 'Selesai',
                    'notes' => null,
                ];
            }

            $gridColsClass = match (count($steps)) {
                1 => 'lg:grid-cols-1',
                2 => 'lg:grid-cols-2',
                3 => 'lg:grid-cols-3',
                4 => 'lg:grid-cols-4',
                default => 'lg:grid-cols-5',
            };
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $gridColsClass }} gap-3">
            @foreach ($steps as $idx => $step)
                <div class="rounded-xl p-3 border {{ $step['done'] ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50 border-slate-200' }} space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">
                            Tahap {{ $idx + 1 }}: {{ $step['title'] }}
                        </span>
                        @if ($step['done'])
                            <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        @else
                            <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 font-bold text-[10px]">
                                {{ $idx + 1 }}
                            </span>
                        @endif
                    </div>

                    <p class="text-[11px] text-slate-500">
                        {{ $step['role'] }}
                    </p>

                    @if ($step['done'] && isset($step['signer']))
                        <div class="pt-1 border-t border-emerald-100 text-[11px] text-emerald-900">
                            <span class="font-semibold block truncate">{{ $step['signer'] }}</span>
                            @if (! empty($step['pending_sig']))
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-semibold bg-amber-100 text-amber-950 mt-0.5">
                                    Menunggu TTD Pejabat (Via {{ $step['proxy_role'] ?? 'Perwakilan' }})
                                </span>
                            @endif
                            @if ($step['date'])
                                <span class="text-slate-500 text-[10px] block mt-0.5">
                                    {{ \Carbon\Carbon::parse($step['date'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                </span>
                            @endif
                        </div>
                    @endif

                    @if (!empty($step['notes']))
                        <p class="text-[10px] text-slate-600 italic bg-white/70 p-1.5 rounded border border-slate-200">
                            "{{ $step['notes'] }}"
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- SECTION 3: TABEL RINCIAN ITEM PENGELUARAN --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                Rincian Item Anggaran ({{ $permohonan->items->count() }} Baris)
            </h2>
            <span class="font-bold text-sm text-[#0F2F57]">
                Total: Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
            </span>
        </div>

        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                    <th class="py-3 px-4 w-12 text-center">No</th>
                    <th class="py-3 px-4">Uraian Kebutuhan</th>
                    <th class="py-3 px-4">Asnaf</th>
                    <th class="py-3 px-4 text-right">Jumlah Diminta</th>
                    <th class="py-3 px-4 text-right">Jumlah Disetujui</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-sans">
                @foreach ($permohonan->items as $idx => $item)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-4 text-center font-bold text-slate-400">
                            {{ $idx + 1 }}
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-900">
                            {{ $item->uraian }}
                        </td>
                        <td class="py-3 px-4 text-slate-600">
                            {{ $item->asnaf?->nama ?? '-' }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 tabular-nums">
                            Rp {{ number_format($item->jumlah_diminta, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-emerald-700 tabular-nums">
                            {{ $item->jumlah_disetujui !== null ? 'Rp ' . number_format($item->jumlah_disetujui, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                <tr>
                    <td colspan="3" class="py-3 px-4 text-right uppercase text-slate-600">
                        Total Permohonan
                    </td>
                    <td class="py-3 px-4 text-right font-mono text-slate-900 text-sm">
                        Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}
                    </td>
                    <td class="py-3 px-4 text-right font-mono text-emerald-800 text-sm">
                        {{ $permohonan->total_disetujui !== null ? 'Rp ' . number_format($permohonan->total_disetujui, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- SECTION 4: LAMPIRAN & BERKAS SCAN --}}
    @if ($permohonan->lampiran->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider pb-2 border-b border-slate-100">
                Lampiran Permohonan &amp; Berkas Pendukung
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($permohonan->lampiran as $lamp)
                    <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between gap-3 text-xs bg-slate-50">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-800 block truncate">
                                {{ $lamp->original_name }}
                            </span>
                            <span class="text-[10px] text-slate-500">
                                {{ $lamp->jenis === 'bukti' ? 'Lampiran Permohonan' : ucfirst(str_replace('_', ' ', $lamp->jenis)) }}
                                &bull; {{ $lamp->size ? number_format($lamp->size / 1024, 0, ',', '.') . ' KB' : '-' }}
                                &bull; Diunggah oleh {{ $lamp->uploadedBy?->name ?? 'User' }}
                            </span>
                        </div>
                        <a
                            href="{{ route('lampiran.show', $lamp->id) }}"
                            target="_blank"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold inline-flex items-center gap-1 shrink-0"
                        >
                            Lihat Berkas
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- SECTION 4B: PANEL PENETAPAN POS ANGGARAN (KHUSUS TU / ADMIN TAHAP MENUNGGU_TU) --}}
    @if ($permohonan->status === 'menunggu_tu' && $canAssignBudget)
        <div class="bg-white rounded-2xl border-2 border-amber-300 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-amber-100">
                <div>
                    <h2 class="text-sm font-bold text-[#0F2F57] uppercase tracking-wider">
                        Penetapan Pos Anggaran (Petugas TU)
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Tetapkan mata anggaran (leaf aktif) untuk pengajuan ini sebelum diteruskan ke rantai persetujuan berjenjang.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">
                    Menunggu Pos Anggaran TU
                </span>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="tuKodeAnggaranId" class="block text-xs font-semibold text-slate-700 mb-1">
                        Pilih Pos Anggaran Aktif *
                    </label>
                    <x-searchable-select
                        wire:model.live="tuKodeAnggaranId"
                        :options="$tuKodeAnggaranOptions"
                        placeholder="Pilih Pos Anggaran Aktif..."
                        search-placeholder="Ketik kode atau nama pos anggaran..."
                        :nullable="false"
                    />
                    @error('tuKodeAnggaranId')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if ($tuBudgetInfo)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 rounded-xl p-3 border border-slate-200 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Plafon Disahkan</span>
                            <span class="font-bold text-slate-800 tabular-nums">
                                Rp {{ number_format($tuBudgetInfo['plafon'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Dana Terikat</span>
                            <span class="font-bold text-amber-700 tabular-nums">
                                Rp {{ number_format($tuBudgetInfo['dana_terikat'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Realisasi</span>
                            <span class="font-bold text-blue-700 tabular-nums">
                                Rp {{ number_format($tuBudgetInfo['realisasi'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Sisa Tersedia</span>
                            <span class="font-bold {{ ($tuBudgetInfo['sisa_tersedia'] ?? 0) <= 0 ? 'text-red-600' : 'text-emerald-700' }} tabular-nums text-sm">
                                Rp {{ number_format($tuBudgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if ($tuIsOverBudget)
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-2">
                            <p class="font-bold">
                                Perhatian: Total permohonan (Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}) melebihi Sisa Anggaran Tersedia (Rp {{ number_format($tuBudgetInfo['sisa_tersedia'] ?? 0, 0, ',', '.') }}).
                            </p>
                            <div>
                                <label for="tuCatatanOver" class="block font-semibold text-amber-900 mb-1">
                                    Catatan Justifikasi Over Budget * (Minimal 10 karakter)
                                </label>
                                <textarea
                                    id="tuCatatanOver"
                                    wire:model="tuCatatanOver"
                                    rows="2"
                                    placeholder="Tuliskan justifikasi over budget untuk pertimbangan pemeriksa & Keuangan..."
                                    class="w-full rounded-xl border border-amber-300 text-xs text-slate-800 p-2.5 bg-white focus:border-amber-600 focus:outline-hidden @error('tuCatatanOver') border-red-500 @enderror"
                                ></textarea>
                                @error('tuCatatanOver')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                @endif

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="openAction('perbaikan')"
                            class="min-h-[44px] px-4 py-2 rounded-full border border-amber-300 text-xs font-semibold text-amber-800 hover:bg-amber-50 transition-colors cursor-pointer"
                        >
                            Minta Perbaikan
                        </button>
                        <button
                            type="button"
                            wire:click="openAction('batal')"
                            class="min-h-[44px] px-4 py-2 rounded-full border border-red-300 text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                        >
                            Batalkan
                        </button>
                    </div>
                    <button
                        type="button"
                        wire:click="submitTuBudgetAssignment"
                        wire:loading.attr="disabled"
                        class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#0F2F57] hover:bg-[#1E60D5] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        Tetapkan Pos Anggaran &amp; Teruskan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION 5: PANEL AKSI PEMERIKSAAN (DIAJUKAN / MENUNGGU_KADIV — TANPA PENETAPAN NOMINAL) --}}
    @if ($canApprove && !$isFinanceStage)
        @php
            $isKadivCheckStage = $permohonan->status === 'menunggu_kadiv';
            $currentStageLabel = $isKadivCheckStage
                ? ($approvalChain['step2']['label'] ?? 'Kepala Divisi')
                : ($approvalChain['step1']['label'] ?? 'Pemeriksa');
            $nextStageLabel = ($permohonan->status === 'diajukan' && ($approvalChain['mode'] ?? '') === 'supervisor')
                ? ($approvalChain['step2']['label'] ?? 'Kepala Divisi')
                : ($approvalChain['final_step']['label'] ?? 'Keuangan');
            $stageBadgeLabel = $isKadivCheckStage ? 'Pemeriksaan Tahap 2' : 'Pemeriksaan Tahap 1';
        @endphp
        <div class="bg-white rounded-2xl border-2 border-blue-200 p-5 shadow-xs space-y-3 bg-blue-50/20">
            <div class="flex items-center justify-between pb-2 border-b border-blue-100">
                <div>
                    <h2 class="text-sm font-bold text-[#0F2F57] uppercase tracking-wider">
                        Panel Aksi Pemeriksaan Dokumen ({{ $currentStageLabel }})
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Sebagai {{ $currentStageLabel }}, Anda dapat memeriksa kelayakan permohonan ini agar diteruskan ke {{ $nextStageLabel }}, atau meminta perbaikan jika terdapat rincian yang perlu direvisi. Penetapan nominal disetujui dilakukan pada tahap Keuangan.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-800">
                    {{ $stageBadgeLabel }}
                </span>
            </div>
            <div class="pt-1 space-y-3">
                @include('livewire.partials.approval-read-carefully-warning')

                <div class="flex items-center gap-2.5 flex-wrap">
                    <button
                        type="button"
                        wire:click="openAction('setuju')"
                        class="min-h-[44px] px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        Setujui Dokumen (Teruskan ke {{ $nextStageLabel }})
                    </button>
                    <button
                        type="button"
                        wire:click="openAction('perbaikan')"
                        class="min-h-[44px] px-4 py-2.5 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        Minta Perbaikan
                    </button>
                    <button
                        type="button"
                        wire:click="openAction('tolak')"
                        class="min-h-[44px] px-4 py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        Tolak Pengajuan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION 6: PERSETUJUAN KEUANGAN --}}
    @if ($canProxyFinanceApprove)
        <div class="bg-white rounded-2xl border-2 border-blue-200 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-blue-100">
                <div>
                    <h2 class="text-sm font-bold text-[#0F2F57] uppercase tracking-wider">
                        Persetujuan Keuangan
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Setujui menyimpan nominal sementara. Setujui &amp; Proses memberi persetujuan final dan membuka penerbitan PPD.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-purple-100 text-purple-800">
                    Tahap Keuangan
                </span>
            </div>

            <div class="space-y-4">
                {{-- Penyesuaian Nominal Per Item --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-800">
                        Nominal Disetujui per Baris Rincian (Maksimal sebesar jumlah diminta):
                    </label>
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Uraian</th>
                                    <th class="py-2.5 px-3 text-right">Jumlah Diminta</th>
                                    <th class="py-2.5 px-3 w-48 text-right">Jumlah Disetujui (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($permohonan->items as $item)
                                    <tr wire:key="item-row-{{ $item->id }}">
                                        <td class="py-2.5 px-3 font-medium text-slate-800">
                                            {{ $item->uraian }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono tabular-nums text-slate-600">
                                            Rp {{ number_format($item->jumlah_diminta, 0, ',', '.') }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div
                                                x-data="{
                                                    display: '',
                                                    init() {
                                                        let val = $wire.get('approvedItemAmounts.{{ $item->id }}');
                                                        if (val || val === 0) this.display = new Intl.NumberFormat('id-ID').format(val.toString().replace(/\D/g, ''));
                                                        $watch('$wire.approvedItemAmounts.{{ $item->id }}', (v) => {
                                                            if (!v && v !== 0) { this.display = ''; return; }
                                                            this.display = new Intl.NumberFormat('id-ID').format(v.toString().replace(/\D/g, ''));
                                                        });
                                                    },
                                                    onInput(e) {
                                                        let clean = e.target.value.replace(/\D/g, '');
                                                        this.display = clean ? new Intl.NumberFormat('id-ID').format(clean) : '';
                                                        e.target.value = this.display;
                                                        $wire.set('approvedItemAmounts.{{ $item->id }}', clean ? parseInt(clean, 10) : 0);
                                                    }
                                                }"
                                            >
                                                <input
                                                    type="text"
                                                    x-model="display"
                                                    @input="onInput($event)"
                                                    inputmode="numeric"
                                                    placeholder="0"
                                                    class="w-full min-h-[36px] rounded-lg border border-slate-300 text-xs font-bold text-slate-900 px-2 py-1 text-right tabular-nums focus:border-[#1E60D5] focus:outline-hidden @error('approvedItemAmounts.' . $item->id) border-red-500 @enderror"
                                                    required
                                                />
                                            </div>
                                            @error("approvedItemAmounts.{$item->id}")
                                                <p class="text-[11px] text-red-600 mt-1 text-right">{{ $message }}</p>
                                            @enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('approvedItemAmounts')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Catatan Opsional --}}
                <div>
                    <label for="proxyNotes" class="block text-xs font-semibold text-slate-700 mb-1">
                        Catatan Persetujuan (Opsional)
                    </label>
                    <textarea
                        id="proxyNotes"
                        wire:model="proxyNotes"
                        rows="2"
                        placeholder="Catatan verifikasi atau penyesuaian nominal anggaran..."
                        class="w-full rounded-xl border border-slate-300 text-xs text-slate-800 p-2.5 bg-white focus:border-[#1E60D5] focus:outline-hidden"
                    ></textarea>
                    @error('proxyNotes')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div
                    x-data="{ confirmOpen: false, confirmAndProcess: false }"
                    class="pt-3 space-y-3 border-t border-slate-100"
                >
                    @include('livewire.partials.approval-read-carefully-warning')

                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <button
                            type="button"
                            wire:click="openAction('perbaikan')"
                            class="min-h-[44px] px-4 py-2.5 rounded-full border border-amber-300 text-xs font-semibold text-amber-800 hover:bg-amber-50 transition-colors cursor-pointer"
                        >
                            Minta Perbaikan
                        </button>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                wire:click="openAction('batal')"
                                class="min-h-[44px] px-4 py-2.5 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Batalkan
                            </button>
                            <button
                                type="button"
                                wire:click="openAction('tolak')"
                                class="min-h-[44px] px-4 py-2.5 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 text-xs font-semibold transition-colors cursor-pointer"
                            >
                                Tolak Pengajuan
                            </button>
                            <button
                                type="button"
                                @click="confirmAndProcess = false; confirmOpen = true"
                                wire:loading.attr="disabled"
                                class="min-h-[44px] px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                            >
                                Setujui
                            </button>
                            <button
                                type="button"
                                @click="confirmAndProcess = true; confirmOpen = true"
                                wire:loading.attr="disabled"
                                class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                            >
                                Setujui &amp; Proses
                            </button>
                        </div>
                    </div>

                    {{-- Modal Peringatan Baca Dengan Teliti Sebelum Persetujuan Keuangan --}}
                    <div
                        x-show="confirmOpen"
                        x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Konfirmasi Persetujuan Keuangan"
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
                                    @click="confirmOpen = false; if (confirmAndProcess) { $wire.submitKeuanganApprovalAndProcess(); } else { $wire.submitKeuanganApproval(); }"
                                    class="min-h-[42px] px-5 py-2 rounded-full text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                                    :class="confirmAndProcess ? 'bg-[#1E60D5] hover:bg-[#0F2F57]' : 'bg-emerald-700 hover:bg-emerald-800'"
                                    x-text="confirmAndProcess ? 'Setujui & Proses' : 'Setujui Sementara'"
                                >
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    {{-- SECTION 6B: PENCAIRAN DANA PPD (BAGIAN KEUANGAN) --}}
    @if ($canCairkan)
        <div class="bg-white rounded-2xl border-2 border-emerald-300 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-emerald-50/20">
            <div>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 mb-1">
                    Tahap Pencairan PPD
                </span>
                <h2 class="text-sm font-bold text-slate-900">
                    Permohonan Telah Disetujui Keuangan
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Total dana disetujui: <strong class="text-emerald-700">Rp {{ number_format($permohonan->total_disetujui, 0, ',', '.') }}</strong>. Anda dapat menerbitkan berkas PPD dan menugaskan Penanggung Jawab (PJ) sekarang.
                </p>
            </div>
            <button
                type="button"
                wire:click="openCairkanModal"
                class="min-h-[44px] px-6 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer shrink-0"
            >
                Cairkan Dana (Terbitkan PPD)
            </button>
        </div>
    @endif

    {{-- SECTION 7: INFORMASI PENCAIRAN PPD & UMP --}}
    @if ($permohonan->pencairan)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 bg-teal-50 border border-teal-200 px-2.5 py-0.5 rounded-full">
                        Dokumen Telah Dicairkan
                    </span>
                    <h2 class="text-base font-bold text-slate-900 mt-1 font-mono">
                        {{ $permohonan->pencairan->no_ppd }}
                    </h2>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('pencairan.cetak-pdf', $permohonan->pencairan->id) }}"
                        target="_blank"
                        class="min-h-[40px] px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Cetak Bukti PPD (PDF)</span>
                    </a>
                    @if ($permohonan->pencairan->ump)
                        <a
                            href="{{ route('ump.detail', $permohonan->pencairan->ump->id) }}"
                            wire:navigate
                            class="min-h-[40px] px-4 py-2 rounded-xl bg-[#0F2F57] hover:bg-[#1E60D5] text-white text-xs font-semibold shadow-2xs transition-colors flex items-center gap-1.5"
                        >
                            <span>Lihat Laporan</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-100">
                <div>
                    <span class="text-slate-400 block text-[11px]">Tanggal Pencairan</span>
                    <span class="font-bold text-slate-800 block mt-0.5">{{ $permohonan->pencairan->tgl_cair->format('d/m/Y') }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Nominal Dicairkan</span>
                    <span class="font-bold text-emerald-700 block mt-0.5">Rp {{ number_format($permohonan->pencairan->jumlah, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Penanggung Jawab (PJ)</span>
                    <span class="font-bold text-slate-800 block mt-0.5">
                        {{ $permohonan->pencairan->ump?->pj?->name ?? ($permohonan->user?->name ?? '-') }}
                        <span class="text-[11px] text-slate-500 font-normal">({{ $permohonan->pencairan->ump?->pj?->jabatan ?? ($permohonan->pencairan->ump?->pj?->leveling?->nama ?? 'Penanggung Jawab') }})</span>
                    </span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Status PPD</span>
                    <span class="font-semibold text-slate-800 block mt-0.5">{{ ucfirst($permohonan->pencairan->status) }}</span>
                </div>
            </div>

            @php
                $buktiTf = $permohonan->pencairan->buktiTransfer;
                $isPpdAktif = $permohonan->pencairan->status === 'dicairkan';
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="min-w-0 space-y-0.5">
                    <span class="block text-[11px] font-semibold text-slate-500">Bukti Transfer Bank (PPD)</span>
                    @if ($buktiTf)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-[#0F2F57] break-all">{{ $buktiTf->original_name }}</span>
                            <span class="inline-flex items-center rounded-full bg-[#DCE5F6] px-2 py-0.5 text-[10px] font-bold text-[#001B3E]">
                                v{{ $buktiTf->version }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Diunggah oleh {{ $buktiTf->uploadedBy?->name ?? 'Keuangan' }}
                            @if ($buktiTf->created_at)
                                &bull; {{ $buktiTf->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @endif
                        </p>
                    @else
                        <span class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-500">
                            Belum Ada Bukti TF
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($buktiTf)
                        <a
                            href="{{ route('lampiran.show', $buktiTf->id) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="min-h-[44px] px-4 py-2 rounded-full bg-[#DCE5F6] hover:bg-[#CBD8F1] text-[#001B3E] text-xs font-semibold transition-colors inline-flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4 text-[#0F2F57]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Lihat Bukti Transfer</span>
                        </a>
                    @endif

                    @if ($canUploadBuktiTransfer && $isPpdAktif)
                        <button
                            type="button"
                            wire:click="openBuktiTransferModal"
                            class="min-h-[44px] px-4 py-2 rounded-full {{ $buktiTf ? 'border border-[#727782] text-[#0F2F57] bg-white hover:bg-slate-50' : 'bg-[#0F2F57] hover:bg-[#1E60D5] text-white' }} text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>{{ $buktiTf ? 'Perbarui Bukti TF' : 'Unggah Bukti TF' }}</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL PENCAIRAN DANA PPD --}}
    @if ($showCairkanModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto transition-opacity duration-300 ease-m3-standard"
            x-transition:enter="transition-opacity duration-300 ease-m3-standard"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-200 ease-m3-standard"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div
                class="bg-white rounded-3xl border border-slate-200 shadow-xl max-w-lg w-full overflow-visible transition-all duration-300 ease-m3-emphasized-decel"
                x-transition:enter="transition-all duration-300 ease-m3-emphasized-decel"
                x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition-all duration-200 ease-m3-emphasized-accel"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-3"
                @click.outside="$wire.closeCairkanModal()"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#0F2F57]">
                            Pencairan Permohonan Dana (PPD)
                        </h2>
                        <p class="text-xs text-slate-500">Penerbitan nomor PPD &amp; penunjukan Penanggung Jawab (PJ Manager / Kepala Divisi)</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeCairkanModal"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitCairkan" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div class="bg-blue-50/50 border border-blue-100 rounded-xl p-3 text-xs text-slate-600">
                        <span class="font-semibold text-slate-800">Total Nominal Disetujui:</span>
                        <span class="font-bold text-emerald-700 ml-1">Rp {{ number_format($permohonan->total_disetujui, 0, ',', '.') }}</span>
                    </div>

                    <div>
                        <label for="noPpd" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nomor PPD *
                        </label>
                        <input
                            type="text"
                            id="noPpd"
                            wire:model="noPpd"
                            placeholder="Contoh: PPD/202610/0001"
                            class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs text-slate-800 px-3 py-2 bg-white focus:border-[#1E60D5] focus:outline-hidden @error('noPpd') border-red-500 @enderror"
                            required
                        />
                        @error('noPpd')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tglCair" class="block text-xs font-semibold text-slate-700 mb-1">
                            Tanggal Pencairan *
                        </label>
                        <input
                            type="date"
                            id="tglCair"
                            wire:model="tglCair"
                            class="w-full min-h-[44px] rounded-xl border border-slate-300 text-xs text-slate-800 px-3 py-2 bg-white focus:border-[#1E60D5] focus:outline-hidden @error('tglCair') border-red-500 @enderror"
                            required
                        />
                        @error('tglCair')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="pjId" class="block text-xs font-semibold text-slate-700 mb-1">
                            Penanggung Jawab (PJ) PPD &amp; Laporan *
                        </label>
                        <x-searchable-select
                            wire:model="pjId"
                            :options="$pjCandidates"
                            placeholder="Pilih Penanggung Jawab (Manager / Kadiv)..."
                            search-placeholder="Cari nama, manager, kadiv, atau jabatan..."
                            :nullable="false"
                        />
                        <p class="text-[11px] text-slate-400 mt-1">
                            Otomatis terpilih Kepala Divisi (jika pengajuan Kadiv) atau Manager unit terkait (jika pengajuan Supervisor/Manager); Anda tetap dapat memilih pejabat lain.
                        </p>
                        @error('pjId')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Penerima Dana (opsional, boleh lebih dari satu)
                        </label>
                        <div x-data="{ search: '', open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                class="w-full text-left rounded-xl border border-slate-300 bg-white min-h-[44px] py-2.5 px-3 text-xs flex items-center justify-between gap-2 cursor-pointer hover:bg-slate-50 transition-colors"
                                :aria-expanded="open"
                            >
                                <span class="truncate" :class="$wire.penerimaIds.length > 0 ? 'text-slate-900 font-medium' : 'text-slate-500'"
                                    x-text="$wire.penerimaIds.length > 0
                                        ? $wire.penerimaIds.length + ' orang dipilih'
                                        : 'Pilih penerima dana...'"></span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-xl shadow-xl border border-slate-200 z-50 overflow-hidden"
                            >
                                <div class="p-2 border-b border-slate-100 bg-slate-50/80">
                                    <input
                                        type="text"
                                        x-model="search"
                                        placeholder="Cari nama atau jabatan..."
                                        class="w-full text-xs rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-hidden"
                                    />
                                </div>
                                <div class="max-h-56 overflow-y-auto divide-y divide-slate-50 p-1">
                                    @forelse ($penerimaCandidates as $cand)
                                        <label
                                            x-show="!search || @js(strtolower($cand['name'].' '.$cand['sub'])).includes(search.toLowerCase())"
                                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg cursor-pointer hover:bg-slate-100 transition-colors"
                                        >
                                            <input
                                                type="checkbox"
                                                value="{{ $cand['id'] }}"
                                                wire:model="penerimaIds"
                                                class="w-4 h-4 rounded border-slate-300 text-[#1E60D5] focus:ring-[#1E60D5]"
                                            />
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-xs font-medium text-slate-800 truncate">{{ $cand['name'] }}</span>
                                                @if ($cand['sub'])
                                                    <span class="block text-[11px] text-slate-500 truncate">{{ $cand['sub'] }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @empty
                                        <div class="py-4 px-3 text-center text-xs text-slate-400">
                                            Tidak ada pengguna pada divisi ini.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">
                            Penerima yang dipilih dapat mengisi baris Penggunaan Dana pada Laporan secara mandiri (masing-masing bisa mengisi beberapa baris).
                        </p>
                        @error('penerimaIds.*')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="buktiTransferFile" class="block text-xs font-semibold text-slate-700 mb-1">
                            Bukti Transfer (PDF, JPG, PNG, WEBP) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="file"
                            id="buktiTransferFile"
                            wire:model="buktiTransferFile"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            required
                            class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white text-xs text-slate-700 file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-[#DCE5F6] file:text-[#001B3E] file:font-semibold hover:file:bg-[#CBD8F1] cursor-pointer @error('buktiTransferFile') border-red-500 @enderror"
                        />
                        <p class="text-[11px] text-slate-500 mt-1">
                            Wajib mengunggah bukti transfer saat menerbitkan pencairan PPD. Maksimal {{ $maxLampiranLabel }}.
                        </p>
                        <div wire:loading wire:target="buktiTransferFile" class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-[#1E60D5]">
                            <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Mengunggah berkas bukti transfer...</span>
                        </div>
                        @error('buktiTransferFile')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeCairkanModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitCairkan,buktiTransferFile"
                            class="min-h-[44px] px-6 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-all shadow-xs cursor-pointer m3-press inline-flex items-center gap-2 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="submitCairkan">Terbitkan PPD &amp; Buat Laporan</span>
                            <span wire:loading wire:target="submitCairkan" class="inline-flex items-center gap-2">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span>Menerbitkan PPD...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL UNGGAH / PERBARUI BUKTI TRANSFER PPD --}}
    @if ($showBuktiTransferModal && $permohonan->pencairan)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto">
            <div
                @click.outside="$wire.closeBuktiTransferModal()"
                class="bg-white rounded-3xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#0F2F57]">
                            {{ $permohonan->pencairan->buktiTransfer ? 'Perbarui Bukti Transfer PPD' : 'Unggah Bukti Transfer PPD' }}
                        </h2>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">{{ $permohonan->pencairan->no_ppd }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeBuktiTransferModal"
                        class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="submitBuktiTransfer" action="#" onsubmit="return false;" class="p-6 space-y-4">
                    <div>
                        <label for="buktiTransferUpload" class="block text-xs font-semibold text-slate-700 mb-1">
                            Pilih Berkas Bukti Transfer (PDF, JPG, PNG, WEBP) *
                        </label>
                        <input
                            type="file"
                            id="buktiTransferUpload"
                            wire:model="buktiTransferUpload"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white text-xs text-slate-700 file:mr-3 file:min-h-[44px] file:px-4 file:border-0 file:bg-[#DCE5F6] file:text-[#001B3E] file:font-semibold hover:file:bg-[#CBD8F1] cursor-pointer @error('buktiTransferUpload') border-red-500 @enderror"
                        />
                        <p class="text-[11px] text-slate-400 mt-1">
                            Format: PDF, JPG, PNG, atau WEBP. Maksimal {{ $maxLampiranLabel }}. Versi baru akan tercatat di log audit.
                        </p>
                        <div wire:loading wire:target="buktiTransferUpload" class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-[#1E60D5]">
                            <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span>Mengunggah berkas...</span>
                        </div>
                        @error('buktiTransferUpload')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeBuktiTransferModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitBuktiTransfer,buktiTransferUpload"
                            class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#0F2F57] hover:bg-[#1E60D5] text-white text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="submitBuktiTransfer">Simpan Bukti Transfer</span>
                            <span wire:loading wire:target="submitBuktiTransfer" class="inline-flex items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL AKSI KONFIRMASI (Setuju, Perbaikan, Tolak, Batal) --}}
    @if ($showActionModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs transition-opacity duration-300 ease-m3-standard"
            x-transition:enter="transition-opacity duration-300 ease-m3-standard"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-200 ease-m3-standard"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div
                class="bg-white rounded-3xl border border-slate-200 shadow-xl max-w-md sm:max-w-lg w-full overflow-hidden transition-all duration-300 ease-m3-emphasized-decel"
                x-transition:enter="transition-all duration-300 ease-m3-emphasized-decel"
                x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition-all duration-200 ease-m3-emphasized-accel"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-3"
                @click.outside="$wire.closeActionModal()"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#0F2F57]">
                        @if ($actionType === 'setuju')
                            Konfirmasi Persetujuan Dokumen
                        @elseif ($actionType === 'perbaikan')
                            Minta Perbaikan Dokumen
                        @elseif ($actionType === 'tolak')
                            Konfirmasi Penolakan Pengajuan
                        @elseif ($actionType === 'batal')
                            Konfirmasi Void Pengajuan
                        @endif
                    </h2>
                    <button
                        type="button"
                        wire:click="closeActionModal"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    wire:submit="submitAction"
                    action="#"
                    onsubmit="return false;"
                    class="p-6 space-y-4"
                >
                    <p class="text-xs text-slate-600">
                        @if ($actionType === 'setuju')
                            Apakah Anda yakin menyetujui permohonan dana ini untuk diteruskan ke tahap selanjutnya?
                        @elseif ($actionType === 'perbaikan')
                            Tuliskan catatan detail bagian mana yang harus diperbaiki oleh staf pengaju:
                        @elseif ($actionType === 'tolak')
                            Tuliskan alasan penolakan permohonan dana ini secara jelas:
                        @elseif ($actionType === 'batal')
                            Apakah Anda yakin melakukan void pada permohonan ini? Dokumen yang di-void tidak dapat diproses lebih lanjut.
                        @endif
                    </p>

                    @if ($actionType === 'setuju')
                        @include('livewire.partials.approval-read-carefully-warning')

                        <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-3 text-xs text-slate-700">
                            Persetujuan akan dicatat otomatis atas nama <strong>{{ auth()->user()?->name }}</strong>
                            ({{ auth()->user()?->jabatan ?? 'Pemeriksa' }}).
                        </div>
                    @endif
                    <div>
                        <label for="actionNotes" class="block text-xs font-semibold text-slate-700 mb-1">
                            Catatan / Alasan {{ $actionType === 'setuju' ? '(Opsional)' : '*' }}
                        </label>
                        <textarea
                            id="actionNotes"
                            wire:model="actionNotes"
                            rows="3"
                            placeholder="Tuliskan catatan di sini..."
                            class="w-full rounded-xl border border-slate-300 text-xs text-slate-800 p-2.5 bg-white focus:border-[#1E60D5] focus:outline-hidden @error('actionNotes') border-red-500 @enderror"
                        ></textarea>
                        @error('actionNotes')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="closeActionModal"
                            class="min-h-[44px] px-4 py-2.5 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="min-h-[44px] px-5 py-2.5 rounded-full text-white text-xs font-semibold transition-all shadow-xs cursor-pointer m3-press inline-flex items-center gap-2 {{ $actionType === 'setuju' ? 'bg-emerald-600 hover:bg-emerald-700' : ($actionType === 'perbaikan' ? 'bg-amber-500 hover:bg-amber-600' : 'bg-red-600 hover:bg-red-700') }}"
                        >
                            <span wire:loading.remove wire:target="submitAction">Konfirmasi</span>
                            <span wire:loading wire:target="submitAction" class="inline-flex items-center gap-1.5">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL UBAH PEJABAT PEMOHON --}}
    @if ($showChangePemohonModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                @click.outside="$wire.closeChangePemohonModal()"
                class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4 border border-slate-100 animate-in fade-in zoom-in-95 duration-150"
            >
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-[#0F2F57]">Alihkan Pejabat Pemohon</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih pejabat dengan batas kewenangan yang mencukupi untuk total pengajuan Rp {{ number_format($permohonan->total_diminta, 0, ',', '.') }}.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeChangePemohonModal"
                        class="text-slate-400 hover:text-slate-600 p-1 rounded-lg"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="newPemohonId" class="block text-xs font-semibold text-slate-700 mb-1">
                            Pejabat Pemohon Baru *
                        </label>
                        <x-searchable-select
                            wire:model.live="newPemohonId"
                            :options="$this->pemohonCandidates"
                            placeholder="Pilih Pejabat Pemohon..."
                            search-placeholder="Cari nama pejabat, jabatan, atau limit..."
                            :nullable="false"
                        />
                        @error('newPemohonId')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-900">
                        <span class="block font-semibold">Catatan:</span>
                        Unit/Divisi pengajuan akan otomatis disesuaikan dengan unit dari pejabat yang dipilih.
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="closeChangePemohonModal"
                        class="min-h-[40px] px-4 py-2 rounded-full border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="updatePejabatPemohon"
                        class="min-h-[40px] px-5 py-2 rounded-full bg-[#1E60D5] hover:bg-[#0F2F57] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
