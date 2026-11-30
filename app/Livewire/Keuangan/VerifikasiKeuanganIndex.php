<?php

namespace App\Livewire\Keuangan;

use App\Models\Permohonan;
use App\Models\Ump;
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use App\Services\VerifikasiKeuangan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Verifikasi Keuangan: SIGMA LAZ Al-Azhar')]
class VerifikasiKeuanganIndex extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'permohonan';

    public string $search = '';

    // Tab 1: Verifikasi Permohonan Dana
    public string $permohonanFilter = 'semua';

    public ?int $selectedPermohonanId = null;

    public array $permohonanApprovedAmounts = [];

    public string $permohonanNotes = '';

    public bool $confirmingCancelPermohonan = false;

    public string $permohonanCancelNotes = '';

    // Tab 2: Verifikasi Laporan (UMP)
    public string $filterStatus = 'semua';

    public ?int $dokumenDipilih = null;

    public string $catatan = '';

    public ?int $approvalTargetId = null;

    public string $approvalAction = '';

    public string $approvalNotes = '';

    public function mount(): void
    {
        abort_unless(Gate::allows('verifikasi-keuangan'), 403);

        if (! in_array($this->activeTab, ['permohonan', 'laporan'], true)) {
            $this->activeTab = 'permohonan';
        }
    }

    public function setActiveTab(string $tab): void
    {
        Gate::authorize('verifikasi-keuangan');
        $this->activeTab = in_array($tab, ['permohonan', 'laporan'], true) ? $tab : 'permohonan';
        $this->tutupCatatan();
        $this->tutupPersetujuan();
        $this->tutupPermohonan();
    }

    public function setPermohonanFilter(string $filter): void
    {
        Gate::authorize('verifikasi-keuangan');
        $allowed = ['menunggu_keuangan', 'menunggu_tu', 'siap_cair', 'semua'];
        $this->permohonanFilter = in_array($filter, $allowed, true) ? $filter : 'semua';
        $this->tutupPermohonan();
    }

    public function pilihPermohonan(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');

        $pmh = Permohonan::with(['items', 'user.leveling', 'unit.parent', 'levelingRequired'])->findOrFail($id);
        abort_unless((new PermohonanWorkflow)->canUserApprove(Auth::user(), $pmh), 403);

        $this->resetValidation(['permohonanApprovedAmounts', 'permohonanApprovedAmounts.*', 'permohonanNotes', 'permohonanCancelNotes']);
        $this->permohonanNotes = $pmh->persetujuan_sementara['catatan'] ?? '';
        $this->confirmingCancelPermohonan = false;
        $this->permohonanCancelNotes = '';
        $this->permohonanApprovedAmounts = [];

        foreach ($pmh->items as $item) {
            $this->permohonanApprovedAmounts[$item->id] = $item->jumlah_disetujui
                ?? $pmh->persetujuan_sementara['items'][$item->id]
                ?? $item->jumlah_diminta;
        }

        $this->selectedPermohonanId = $id;
    }

    public function tutupPermohonan(): void
    {
        $this->resetValidation(['permohonanApprovedAmounts', 'permohonanApprovedAmounts.*', 'permohonanNotes', 'permohonanCancelNotes']);
        $this->reset([
            'selectedPermohonanId',
            'permohonanApprovedAmounts',
            'permohonanNotes',
            'confirmingCancelPermohonan',
            'permohonanCancelNotes',
        ]);
    }

    public function bukaBatalPermohonan(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');

        $pmh = Permohonan::with(['user.leveling', 'unit.parent', 'levelingRequired'])->findOrFail($id);
        $workflow = new PermohonanWorkflow;
        $user = Auth::user();
        $canCancel = $user->isAdmin()
            || $workflow->canUserApprove($user, $pmh)
            || ($pmh->status === 'menunggu_tu' && $workflow->canUserAssignBudget($user, $pmh));
        abort_unless($canCancel, 403);

        if ($this->selectedPermohonanId !== $id) {
            if ($pmh->status === 'diketahui_kadiv' && $workflow->canUserApprove($user, $pmh)) {
                $this->pilihPermohonan($id);
            } else {
                $this->selectedPermohonanId = $id;
            }
        }

        $this->resetValidation('permohonanCancelNotes');
        $this->permohonanCancelNotes = '';
        $this->confirmingCancelPermohonan = true;
    }

    public function batalkanPermohonan(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');

        $pmh = Permohonan::with(['user.leveling', 'unit.parent', 'levelingRequired'])->findOrFail($id);
        $workflow = new PermohonanWorkflow;
        $user = Auth::user();
        $canCancel = $user->isAdmin()
            || $workflow->canUserApprove($user, $pmh)
            || ($pmh->status === 'menunggu_tu' && $workflow->canUserAssignBudget($user, $pmh));
        abort_unless($canCancel, 403);

        $this->validate([
            'permohonanCancelNotes' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'permohonanCancelNotes.required' => 'Alasan pembatalan (void) wajib diisi.',
            'permohonanCancelNotes.min' => 'Alasan pembatalan minimal 5 karakter.',
            'permohonanCancelNotes.max' => 'Alasan pembatalan maksimal 1000 karakter.',
        ]);

        try {
            $workflow->cancel($pmh, $user, trim($this->permohonanCancelNotes));
        } catch (RuntimeException $e) {
            $this->addError('permohonanCancelNotes', $e->getMessage());

            return;
        }

        $this->tutupPermohonan();
        $msg = "Permohonan {$pmh->no_pengajuan} berhasil di-void.";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function setujuiDanProsesPermohonan(int $id): void
    {
        $this->setujuiPermohonan($id, true);
    }

    public function setujuiPermohonan(int $id, bool $andProcess = false): void
    {
        Gate::authorize('verifikasi-keuangan');

        $pmh = Permohonan::with(['items', 'user.leveling', 'unit.parent', 'levelingRequired'])->findOrFail($id);
        $workflow = new PermohonanWorkflow;
        $user = Auth::user();

        abort_unless($pmh->status === 'diketahui_kadiv' && $workflow->canUserApprove($user, $pmh), 403);

        foreach ($this->permohonanApprovedAmounts as $itemId => $val) {
            if (is_string($val)) {
                $trimmed = trim($val);
                if (preg_match('/^-\d+$/', $trimmed)) {
                    $this->permohonanApprovedAmounts[$itemId] = (int) $trimmed;
                } else {
                    $clean = preg_replace('/\D/', '', $trimmed);
                    $this->permohonanApprovedAmounts[$itemId] = $clean !== '' ? (int) $clean : 0;
                }
            }
        }

        $rules = [
            'permohonanNotes' => ['nullable', 'string', 'max:1000'],
        ];
        $messages = [];

        foreach ($pmh->items as $item) {
            $rules["permohonanApprovedAmounts.{$item->id}"] = ['required', 'integer', 'min:0', "max:{$item->jumlah_diminta}"];
            $messages["permohonanApprovedAmounts.{$item->id}.required"] = "Nominal disetujui untuk \"{$item->uraian}\" wajib diisi.";
            $messages["permohonanApprovedAmounts.{$item->id}.integer"] = "Nominal disetujui untuk \"{$item->uraian}\" harus berupa angka.";
            $messages["permohonanApprovedAmounts.{$item->id}.min"] = "Nominal disetujui untuk \"{$item->uraian}\" tidak boleh negatif.";
            $messages["permohonanApprovedAmounts.{$item->id}.max"] = "Nominal disetujui untuk \"{$item->uraian}\" maksimal Rp ".number_format($item->jumlah_diminta, 0, ',', '.').'.';
        }

        $this->validate($rules, $messages);

        $totalApproved = 0;
        foreach ($pmh->items as $item) {
            $totalApproved += (int) ($this->permohonanApprovedAmounts[$item->id] ?? 0);
        }

        if ($totalApproved <= 0) {
            $this->addError('permohonanApprovedAmounts', 'Total nominal yang disetujui harus lebih dari Rp 0.');

            return;
        }

        try {
            $workflow->approve($pmh, $user, [
                'items' => $this->permohonanApprovedAmounts,
                'catatan' => trim($this->permohonanNotes) ?: ($andProcess ? 'Disetujui oleh Keuangan' : null),
            ], finalizeFinance: $andProcess);
        } catch (RuntimeException $e) {
            $this->addError('permohonanApprovedAmounts', $e->getMessage());

            return;
        }

        $this->tutupPermohonan();

        if ($andProcess) {
            $msg = "Permohonan {$pmh->no_pengajuan} disetujui final. Lengkapi penerbitan PPD untuk mencatat pencairan.";
            session()->flash('success', $msg);
            $this->redirect(route('permohonan.detail', ['id' => $pmh->id, 'cairkan' => 1]), navigate: true);

            return;
        }

        $msg = "Persetujuan sementara {$pmh->no_pengajuan} disimpan. Permohonan belum bisa dicairkan dan masih bisa ditolak.";
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function setFilterStatus(string $status): void
    {
        Gate::authorize('verifikasi-keuangan');
        $allowed = ['belum', 'menunggu_persetujuan', 'perbaikan', 'terverifikasi', 'semua'];
        $this->filterStatus = in_array($status, $allowed, true) ? $status : 'semua';
        $this->tutupCatatan();
        $this->tutupPersetujuan();
    }

    public function pilih(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');
        $this->tutupPersetujuan();
        $this->resetValidation('catatan');
        $this->reset('catatan');
        $this->dokumenDipilih = $id;
    }

    public function tutupCatatan(): void
    {
        $this->resetValidation('catatan');
        $this->reset('dokumenDipilih', 'catatan');
    }

    public function verifikasi(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');
        app(VerifikasiKeuangan::class)->decide($id, Auth::user(), 'verified', $this->catatan);
        $this->tutupCatatan();
        $msg = 'Kelengkapan Laporan terverifikasi dan diteruskan ke Manager Keuangan.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function kembalikan(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');
        app(VerifikasiKeuangan::class)->decide($id, Auth::user(), 'returned', $this->catatan);
        $this->tutupCatatan();
        $msg = 'Laporan dikembalikan ke PJ untuk perbaikan.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function batalVerifikasi(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');
        app(VerifikasiKeuangan::class)->decide($id, Auth::user(), 'unverified');
        $msg = 'Verifikasi dibatalkan. Laporan kembali menunggu verifikasi.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function bukaPersetujuan(int $id, string $action = 'setuju'): void
    {
        Gate::authorize('verifikasi-keuangan');
        if (! in_array($action, ['setuju', 'perbaikan', 'batal'], true)) {
            return;
        }

        $ump = Ump::with(['pencairan.permohonan.unit', 'pj.unit'])->findOrFail($id);
        abort_unless((new UmpWorkflow)->canUserApprove(Auth::user(), $ump), 403);

        $this->tutupCatatan();
        $this->resetValidation('approvalNotes');
        $this->approvalNotes = '';
        $this->approvalTargetId = $id;
        $this->approvalAction = $action;
    }

    public function tutupPersetujuan(): void
    {
        $this->resetValidation('approvalNotes');
        $this->reset('approvalTargetId', 'approvalAction', 'approvalNotes');
    }

    public function prosesPersetujuan(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');

        $ump = Ump::with(['pencairan.permohonan.unit', 'pj.unit'])->findOrFail($id);
        $workflow = new UmpWorkflow;
        $user = Auth::user();

        abort_unless($workflow->canUserApprove($user, $ump), 403);

        $action = $this->approvalAction;
        if (! in_array($action, ['setuju', 'perbaikan', 'batal'], true)) {
            return;
        }

        if (in_array($action, ['perbaikan', 'batal'], true)) {
            $this->validate([
                'approvalNotes' => ['required', 'string', 'min:5', 'max:1000'],
            ], [
                'approvalNotes.required' => 'Catatan alasan wajib diisi.',
                'approvalNotes.min' => 'Catatan alasan minimal 5 karakter.',
                'approvalNotes.max' => 'Catatan alasan maksimal 1000 karakter.',
            ]);
        }

        try {
            $msg = match ($action) {
                'setuju' => (function () use ($workflow, $ump, $user): string {
                    $workflow->approve($ump, $user, [
                        'catatan' => trim($this->approvalNotes) !== '' ? trim($this->approvalNotes) : null,
                    ]);

                    return 'Persetujuan Laporan berhasil dicatat.';
                })(),
                'perbaikan' => (function () use ($workflow, $ump, $user): string {
                    $workflow->requestRevision($ump, $user, trim($this->approvalNotes));

                    return 'Laporan dikembalikan untuk perbaikan.';
                })(),
                'batal' => (function () use ($workflow, $ump, $user): string {
                    $workflow->cancel($ump, $user, trim($this->approvalNotes));

                    return 'Laporan berhasil di-void.';
                })(),
            };

            $this->tutupPersetujuan();
            session()->flash('success', $msg);
            $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
        } catch (RuntimeException $e) {
            $this->addError('approvalNotes', $e->getMessage());
        }
    }

    public function render(VerifikasiKeuangan $verification): View
    {
        Gate::authorize('verifikasi-keuangan');

        $user = Auth::user();
        $umpWorkflow = new UmpWorkflow;
        $pmhWorkflow = new PermohonanWorkflow;
        $term = mb_strtolower(trim($this->search));

        // Data Tab 1: Verifikasi Permohonan Dana
        $permohonanCounts = [
            'menunggu_keuangan' => Permohonan::where('status', 'diketahui_kadiv')->count(),
            'menunggu_tu' => Permohonan::where('status', 'menunggu_tu')->count(),
            'siap_cair' => Permohonan::where('status', 'disetujui_keuangan')->count(),
            'semua' => Permohonan::whereIn('status', ['menunggu_tu', 'diketahui_kadiv', 'disetujui_keuangan'])->count(),
        ];

        $pmhQuery = Permohonan::with([
            'unit.parent',
            'user.leveling',
            'user.unit.parent',
            'kodeAnggaran',
            'items',
            'levelingRequired',
        ]);

        match ($this->permohonanFilter) {
            'menunggu_tu' => $pmhQuery->where('status', 'menunggu_tu'),
            'siap_cair' => $pmhQuery->where('status', 'disetujui_keuangan'),
            'menunggu_keuangan' => $pmhQuery->where('status', 'diketahui_kadiv'),
            default => $pmhQuery->whereIn('status', ['menunggu_tu', 'diketahui_kadiv', 'disetujui_keuangan']),
        };

        $permohonanDocs = $pmhQuery->orderByDesc('updated_at')->orderByDesc('id')->get();
        $permohonanItems = $permohonanDocs->map(function (Permohonan $pmh) use ($pmhWorkflow, $user): array {
            $statusBadge = match ($pmh->status) {
                'menunggu_tu' => ['label' => 'Menunggu Pos Anggaran TU', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
                'diketahui_kadiv' => [
                    'label' => $pmh->persetujuan_sementara !== null ? 'Disetujui Sementara (Belum Siap Cair)' : 'Menunggu Persetujuan Keuangan',
                    'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                ],
                'disetujui_keuangan' => ['label' => 'Disetujui Keuangan (Siap PPD)', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                default => ['label' => ucfirst(str_replace('_', ' ', $pmh->status)), 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
            };

            return [
                'id' => $pmh->id,
                'number' => $pmh->no_pengajuan ?: 'DRAFT',
                'activity' => $pmh->nama_kegiatan,
                'unit' => $pmh->unit?->nama ?? '-',
                'budget' => $pmh->kodeAnggaran ? ($pmh->kodeAnggaran->kode.' - '.$pmh->kodeAnggaran->nama) : 'Belum ditetapkan TU',
                'pemohonName' => $pmh->user?->name ?? '-',
                'pemohonRole' => $pmh->user?->jabatan ?? $pmh->user?->leveling?->nama ?? 'Pemohon',
                'date' => $pmh->submitted_at ?? $pmh->created_at,
                'totalDiminta' => (int) $pmh->total_diminta,
                'totalDisetujui' => $pmh->total_disetujui,
                'totalSementara' => $pmh->persetujuan_sementara !== null
                    ? array_sum($pmh->persetujuan_sementara['items'])
                    : null,
                'items' => $pmh->items,
                'status' => $pmh->status,
                'statusBadge' => $statusBadge,
                'catatanOver' => $pmh->catatan_over,
                'url' => route('permohonan.detail', $pmh->id),
                'cairkanUrl' => route('permohonan.detail', ['id' => $pmh->id, 'cairkan' => 1]),
                'canApproveFinance' => $pmh->status === 'diketahui_kadiv' && $pmhWorkflow->canUserApprove($user, $pmh),
                'canAssignBudget' => $pmh->status === 'menunggu_tu' && $pmhWorkflow->canUserAssignBudget($user, $pmh),
                'canCairkan' => $pmh->status === 'disetujui_keuangan' && ($user->isKeuangan() || $user->isAdmin() || (bool) $user->is_petugas_input),
                'isSelfOrPengusul' => $pmhWorkflow->isSelfOrPengusul($user, $pmh),
            ];
        });

        if ($term !== '' && $this->activeTab === 'permohonan') {
            $permohonanItems = $permohonanItems->filter(fn (array $item) => str_contains(mb_strtolower(implode(' ', array_filter([
                $item['number'],
                $item['activity'],
                $item['unit'],
                $item['budget'],
                $item['pemohonName'],
            ]))), $term));
        }

        // Data Tab 2: Verifikasi Laporan (UMP)
        $counts = [
            'belum' => $verification->pending()->count(),
            'menunggu_persetujuan' => $verification->awaitingApproval()->count(),
            'perbaikan' => $verification->returned()->count(),
            'terverifikasi' => $verification->documents()->whereNotNull('verifikasi_keuangan_at')->count(),
            'semua' => $verification->documents()->where(fn ($group) => $verification->active($group)
                ->orWhereNotNull('verifikasi_keuangan_at')
                ->orWhere(fn ($ret) => $verification->returned($ret)))->count(),
        ];

        $query = match ($this->filterStatus) {
            'menunggu_persetujuan' => $verification->awaitingApproval(),
            'perbaikan' => $verification->returned(),
            'terverifikasi' => $verification->documents()->whereNotNull('verifikasi_keuangan_at'),
            'belum' => $verification->pending(),
            default => $verification->documents()->where(fn ($group) => $verification->active($group)
                ->orWhereNotNull('verifikasi_keuangan_at')
                ->orWhere(fn ($ret) => $verification->returned($ret))),
        };

        $documents = $query->with([
            'pencairan.permohonan.unit',
            'pencairan.permohonan.kodeAnggaran',
            'pj.unit',
            'verifikator',
            'items' => fn ($q) => $q->withCount('lampiran'),
        ])->withCount('items')->orderByDesc('updated_at')->orderByDesc('id')->get();

        $activeIds = in_array($this->filterStatus, ['terverifikasi', 'semua'], true) && $documents->isNotEmpty()
            ? $verification->active()->whereKey($documents->modelKeys())->pluck('id')->flip()
            : null;

        $items = $documents->map(function (Ump $document) use ($verification, $umpWorkflow, $user, $activeIds): array {
            $permohonan = $document->pencairan?->permohonan;
            $verified = $document->verifikasi_keuangan_at !== null;
            $returned = $document->status === 'perlu_perbaikan' && ! $verified && $document->verifikasi_keuangan_catatan !== null;
            $isActive = $activeIds === null
                ? ! $returned && in_array($document->status, ['ttd_manager_keuangan', 'ttd_kepala_keuangan'], true)
                : $activeIds->has($document->id);
            $mayReview = $isActive && ! $returned && $verification->mayReview($document, $user);

            return [
                'id' => $document->id,
                'number' => $document->pencairan?->no_ppd ?? 'LAP-'.$document->id,
                'activity' => $permohonan?->nama_kegiatan ?? $document->tujuan,
                'tujuan' => $document->tujuan,
                'unit' => $permohonan?->unit?->nama,
                'budget' => $permohonan?->kodeAnggaran?->kode,
                'pjName' => $document->pj?->name ?? '-',
                'amount' => (int) $document->jumlah_total,
                'usedAmount' => (int) $document->total_penggunaan,
                'saldo' => (int) $document->saldo,
                'kekurangan' => (int) $document->kekurangan,
                'itemsCount' => (int) $document->items_count,
                'buktiCount' => (int) $document->items->sum('lampiran_count'),
                'date' => $document->tgl_terima ?? $document->created_at,
                'url' => $verification->sourceUrl($document->id),
                'status' => $document->status,
                'statusBadge' => $this->resolveStatusBadge($document),
                'note' => $document->verifikasi_keuangan_catatan,
                'verified' => $verified,
                'verifiedAt' => $document->verifikasi_keuangan_at,
                'returned' => $returned,
                'reviewer' => $document->verifikator?->name,
                'isResponsible' => $verification->isResponsible($document, $user),
                'canReview' => $mayReview && ! $verified,
                'canUnverify' => $mayReview && $verified && $document->status === 'ttd_manager_keuangan',
                'canApprove' => $umpWorkflow->canUserApprove($user, $document),
            ];
        });

        if ($term !== '' && $this->activeTab === 'laporan') {
            $items = $items->filter(fn (array $item) => str_contains(mb_strtolower(implode(' ', array_filter([
                $item['number'],
                $item['activity'],
                $item['tujuan'],
                $item['unit'],
                $item['budget'],
                $item['pjName'],
            ]))), $term));
        }

        return view('livewire.keuangan.verifikasi-keuangan-index', [
            'permohonanItems' => $permohonanItems->values(),
            'permohonanCounts' => $permohonanCounts,
            'items' => $items->values(),
            'counts' => $counts,
        ]);
    }

    /**
     * @return array{label: string, class: string}
     */
    private function resolveStatusBadge(Ump $ump): array
    {
        return match ($ump->status) {
            'perlu_perbaikan' => ['label' => 'Perlu Perbaikan', 'class' => 'bg-amber-50 text-amber-900 border-amber-200'],
            'ttd_manager_keuangan' => $ump->verifikasi_keuangan_at === null
                ? ['label' => 'Menunggu Verifikasi Keuangan', 'class' => 'bg-amber-50 text-amber-800 border-amber-200']
                : ['label' => 'Menunggu TTD Mgr Keuangan', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
            'ttd_kepala_keuangan' => ['label' => 'Menunggu TTD Kepala Keuangan', 'class' => 'bg-purple-50 text-purple-700 border-purple-200'],
            'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'dibatalkan' => ['label' => 'Void', 'class' => 'bg-red-50 text-red-700 border-red-200'],
            default => ['label' => ucfirst(str_replace('_', ' ', $ump->status)), 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    }
}
