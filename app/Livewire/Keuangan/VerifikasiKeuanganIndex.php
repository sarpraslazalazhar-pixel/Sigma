<?php

namespace App\Livewire\Keuangan;

use App\Models\Permohonan;
use App\Models\Ump;
use App\Services\PermohonanHistoryService;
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

    #[Url(as: 'focus')]
    public ?int $focusId = null;

    public string $search = '';

    // Tab 1: Verifikasi Permohonan Dana
    #[Url(as: 'filter', except: 'semua')]
    public string $permohonanFilter = 'semua';

    public ?int $selectedPermohonanId = null;

    public ?int $expandedHistoryId = null;

    public string $drawerTab = 'keputusan';

    public array $permohonanApprovedAmounts = [];

    public string $permohonanNotes = '';

    public bool $confirmingCancelPermohonan = false;

    public string $permohonanCancelNotes = '';

    // Tab 2: Verifikasi Laporan (UMP)
    #[Url(as: 'status', except: 'semua')]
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
        $this->tutupDrawer();
    }

    public function setPermohonanFilter(string $filter): void
    {
        Gate::authorize('verifikasi-keuangan');
        $allowed = ['menunggu_keuangan', 'menunggu_tu', 'siap_cair', 'semua'];
        $this->permohonanFilter = in_array($filter, $allowed, true) ? $filter : 'semua';
        $this->tutupDrawer();
    }

    public function toggleHistory(int $id): void
    {
        Gate::authorize('verifikasi-keuangan');
        if ($this->expandedHistoryId === $id) {
            $this->expandedHistoryId = null;
            $this->drawerTab = 'keputusan';

            return;
        }

        $this->selectedPermohonanId = null;
        $this->confirmingCancelPermohonan = false;
        $this->expandedHistoryId = $id;
        $this->drawerTab = 'riwayat';
    }

    public function switchDrawerTab(string $tab): void
    {
        Gate::authorize('verifikasi-keuangan');
        $target = in_array($tab, ['keputusan', 'riwayat'], true) ? $tab : 'riwayat';

        if ($target === 'keputusan') {
            $activeId = $this->selectedPermohonanId ?? $this->expandedHistoryId;
            if ($activeId !== null && $this->selectedPermohonanId !== $activeId) {
                $pmh = Permohonan::with(['items', 'user.leveling', 'unit.parent', 'levelingRequired'])->find($activeId);
                if ($pmh && $pmh->status === 'diketahui_kadiv' && (new PermohonanWorkflow)->canUserApprove(Auth::user(), $pmh)) {
                    $this->pilihPermohonan($activeId);

                    return;
                }
            }
        }

        $this->drawerTab = $target;
    }

    public function tutupDrawer(): void
    {
        $this->tutupPermohonan();
        $this->tutupCatatan();
        $this->tutupPersetujuan();
        $this->expandedHistoryId = null;
        $this->drawerTab = 'keputusan';
    }

    public function resetQueueFilters(): void
    {
        Gate::authorize('verifikasi-keuangan');
        $this->search = '';
        if ($this->activeTab === 'permohonan') {
            $this->permohonanFilter = 'semua';
        } else {
            $this->filterStatus = 'semua';
        }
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
        $this->expandedHistoryId = null;
        $this->drawerTab = 'keputusan';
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

        $pendingTotalDiminta = (int) Permohonan::where('status', 'diketahui_kadiv')->sum('total_diminta');
        $siapCairTotal = (int) Permohonan::where('status', 'disetujui_keuangan')->sum('total_disetujui');

        $pmhQuery = Permohonan::with([
            'unit.parent',
            'user.leveling',
            'user.unit.parent',
            'pengusul',
            'kodeAnggaran',
            'items',
            'levelingRequired',
            'pencairan.ump.pj',
            'approvals.approver.leveling',
            'approvals.expectedSigner.leveling',
            'approvals.recordedBy.leveling',
        ]);

        match ($this->permohonanFilter) {
            'menunggu_tu' => $pmhQuery->where('status', 'menunggu_tu'),
            'siap_cair' => $pmhQuery->where('status', 'disetujui_keuangan'),
            'menunggu_keuangan' => $pmhQuery->where('status', 'diketahui_kadiv'),
            default => $pmhQuery->whereIn('status', ['menunggu_tu', 'diketahui_kadiv', 'disetujui_keuangan']),
        };

        $permohonanDocs = $pmhQuery->orderByDesc('updated_at')->orderByDesc('id')->get();
        $historiesByPmh = (new PermohonanHistoryService)->forPermohonans($permohonanDocs);

        $permohonanItems = $permohonanDocs->map(function (Permohonan $pmh) use ($pmhWorkflow, $user, $historiesByPmh): array {
            $statusBadge = match ($pmh->status) {
                'menunggu_tu' => [
                    'label' => 'Menunggu Pos Anggaran TU',
                    'dot' => 'bg-md-warning',
                    'text' => 'text-md-on-warning-container',
                    'class' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
                ],
                'diketahui_kadiv' => [
                    'label' => $pmh->persetujuan_sementara !== null ? 'Disetujui Sementara (Belum Siap Cair)' : 'Menunggu Persetujuan Keuangan',
                    'dot' => $pmh->persetujuan_sementara !== null ? 'bg-md-secondary' : 'bg-md-primary',
                    'text' => 'text-md-on-primary-container',
                    'class' => 'bg-md-primary-container text-md-on-primary-container border-md-outline-variant',
                ],
                'disetujui_keuangan' => [
                    'label' => 'Disetujui Keuangan (Siap PPD)',
                    'dot' => 'bg-md-tertiary',
                    'text' => 'text-md-tertiary',
                    'class' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary',
                ],
                default => [
                    'label' => ucfirst(str_replace('_', ' ', $pmh->status)),
                    'dot' => 'bg-md-outline',
                    'text' => 'text-md-on-surface-variant',
                    'class' => 'bg-md-surface-container-low text-md-on-surface-variant border-md-outline-variant',
                ],
            };

            $history = $historiesByPmh[$pmh->id] ?? [
                'events' => [],
                'revision_count' => 0,
                'edit_count' => 0,
                'total_events' => 0,
                'latest_revision_note' => null,
                'latest_revision_by' => null,
                'latest_revision_at' => null,
            ];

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
                'history' => $history,
                'revisionCount' => $history['revision_count'],
                'editCount' => $history['edit_count'],
                'latestRevisionNote' => $history['latest_revision_note'],
                'latestRevisionBy' => $history['latest_revision_by'],
                'latestRevisionAt' => $history['latest_revision_at'],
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

        if ($this->focusId !== null && $this->activeTab === 'laporan') {
            $items = $items->sortByDesc(fn (array $item) => $item['id'] === $this->focusId ? 1 : 0);
        }

        $permohonanList = $permohonanItems->values();
        $umpList = $items->values();

        $activePmhId = $this->selectedPermohonanId ?? $this->expandedHistoryId;
        $activeDrawerPmh = $activePmhId !== null
            ? $permohonanList->firstWhere('id', $activePmhId)
            : null;

        $activeUmpId = $this->dokumenDipilih ?? $this->approvalTargetId;
        $activeDrawerUmp = $activeUmpId !== null
            ? $umpList->firstWhere('id', $activeUmpId)
            : null;

        return view('livewire.keuangan.verifikasi-keuangan-index', [
            'permohonanItems' => $permohonanList,
            'permohonanCounts' => $permohonanCounts,
            'pendingTotalDiminta' => $pendingTotalDiminta,
            'siapCairTotal' => $siapCairTotal,
            'items' => $umpList,
            'counts' => $counts,
            'activeDrawerPmh' => $activeDrawerPmh,
            'activeDrawerUmp' => $activeDrawerUmp,
        ]);
    }

    /**
     * @return array{label: string, dot: string, text: string, class: string}
     */
    private function resolveStatusBadge(Ump $ump): array
    {
        $badge = Ump::statusBadge($ump->status, $ump);

        return [
            'label' => $badge['label'],
            'dot' => match ($ump->status) {
                'perlu_perbaikan' => 'bg-md-warning',
                'ttd_manager_keuangan' => $ump->verifikasi_keuangan_at === null ? 'bg-md-warning' : 'bg-md-primary',
                'ttd_kepala_keuangan' => 'bg-md-secondary',
                'selesai' => 'bg-md-tertiary',
                'dibatalkan' => 'bg-md-error',
                default => 'bg-md-outline',
            },
            'text' => match ($ump->status) {
                'perlu_perbaikan' => 'text-md-on-warning-container',
                'ttd_manager_keuangan' => $ump->verifikasi_keuangan_at === null ? 'text-md-on-warning-container' : 'text-md-primary',
                'ttd_kepala_keuangan' => 'text-md-secondary',
                'selesai' => 'text-md-tertiary',
                'dibatalkan' => 'text-md-error',
                default => 'text-md-on-surface-variant',
            },
            'class' => match ($ump->status) {
                'perlu_perbaikan' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
                'ttd_manager_keuangan' => $ump->verifikasi_keuangan_at === null
                    ? 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline'
                    : 'bg-md-primary-container text-md-on-primary-container border-md-outline-variant',
                'ttd_kepala_keuangan' => 'bg-md-secondary-container text-md-on-secondary-container border-md-outline-variant',
                'selesai' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary',
                'dibatalkan' => 'bg-md-error-container text-md-on-error-container border-md-error',
                default => 'bg-md-surface-container-low text-md-on-surface-variant border-md-outline-variant',
            },
        ];
    }
}
