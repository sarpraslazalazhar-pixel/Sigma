<?php

namespace App\Livewire\Permohonan;

use App\Models\Permohonan;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Permohonan Dana: SIGMA LAZ Al-Azhar')]
class PermohonanIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $unitFilter = '';

    public ?int $tahunAnggaranId = null;

    public function mount(): void
    {
        $this->tahunAnggaranId = (int) session(
            'tahun_anggaran_id',
            TahunAnggaran::where('status', 'aktif')->value('id') ?? 0
        );
    }

    #[On('tahun-anggaran-changed')]
    public function onYearChanged(int $tahunAnggaranId): void
    {
        $this->tahunAnggaranId = $tahunAnggaranId;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'unitFilter']);
        $this->resetPage();
    }

    public function getStatusBadge(string $status, bool $approvedProvisionally): array
    {
        return match ($status) {
            'draft' => [
                'label' => 'Draft',
                'class' => 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant',
            ],
            'menunggu_tu' => [
                'label' => 'Menunggu Pos Anggaran TU',
                'class' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
            ],
            'diajukan' => [
                'label' => 'Menunggu Persetujuan',
                'class' => 'bg-md-primary-container text-md-on-primary-container border-md-primary/25',
            ],
            'menunggu_kadiv' => [
                'label' => 'Menunggu Pemeriksaan Kadiv',
                'class' => 'bg-md-primary-container text-md-on-primary-container border-md-primary/25',
            ],
            'diketahui_kadiv' => [
                'label' => $approvedProvisionally ? 'Disetujui Sementara (Belum Siap Cair)' : 'Menunggu Persetujuan Keuangan',
                'class' => 'bg-md-secondary-container text-md-on-secondary-container border-md-outline-variant',
            ],
            'disetujui_keuangan' => [
                'label' => 'Disetujui Keuangan (Terikat)',
                'class' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary/25',
            ],
            'perlu_perbaikan' => [
                'label' => 'Perlu Perbaikan',
                'class' => 'bg-md-warning-container text-md-on-warning-container border-md-warning-outline',
            ],
            'ditolak' => [
                'label' => 'Ditolak',
                'class' => 'bg-md-error-container text-md-on-error-container border-md-error/30',
            ],
            'dibatalkan' => [
                'label' => 'Void',
                'class' => 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant',
            ],
            'dicairkan' => [
                'label' => 'Dicairkan',
                'class' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary/25',
            ],
            'selesai' => [
                'label' => 'Selesai',
                'class' => 'bg-md-tertiary-container text-md-on-tertiary-container border-md-tertiary/30',
            ],
            default => [
                'label' => ucfirst($status),
                'class' => 'bg-md-surface-container text-md-on-surface-variant border-md-outline-variant',
            ],
        };
    }

    public function render(): View
    {
        $user = Auth::user();

        $selectedTa = $this->tahunAnggaranId ? TahunAnggaran::find($this->tahunAnggaranId) : null;

        $query = Permohonan::with(['unit', 'user', 'kodeAnggaran', 'sumberDana'])
            ->when($this->tahunAnggaranId, function ($q) use ($selectedTa) {
                $q->where(function ($sub) use ($selectedTa) {
                    $sub->whereHas('kodeAnggaran', fn ($k) => $k->where('tahun_anggaran_id', $this->tahunAnggaranId));
                    if ($selectedTa && $selectedTa->status === 'aktif') {
                        $sub->orWhereNull('kode_anggaran_id');
                    }
                });
            })
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('no_pengajuan', 'like', $term)
                        ->orWhere('nama_kegiatan', 'like', $term)
                        ->orWhere('program', 'like', $term);
                });
            })
            ->when($this->statusFilter !== '', function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->when($this->unitFilter !== '', function ($q) {
                $q->where('unit_id', $this->unitFilter);
            });

        // Filter per hak akses: admin, keuangan, dan petugas input TU melihat lintas divisi; staf unit melihat divisinya sendiri
        if ($user && ! in_array($user->role, ['admin', 'keuangan']) && ! $user->is_petugas_input) {
            $divisiUnitIds = $user->unit?->getSameDivisiUnitIds() ?? ($user->unit_id ? [$user->unit_id] : []);
            $query->where(function ($q) use ($user, $divisiUnitIds) {
                if (! empty($divisiUnitIds)) {
                    $q->whereIn('unit_id', $divisiUnitIds);
                }
                $q->orWhere('user_id', $user->id)
                    ->orWhere('pengusul_id', $user->id);
            });
        }

        $permohonanList = $query->orderBy('id', 'desc')->paginate(15);

        $unitsQuery = Unit::with('parent');
        if ($user && ! in_array($user->role, ['admin', 'keuangan']) && ! $user->is_petugas_input && $user->unit) {
            $unitsQuery->whereIn('id', $user->unit->getSameDivisiUnitIds());
        }
        $units = Unit::formatDropdownOptions($unitsQuery->get());

        return view('livewire.permohonan.permohonan-index', [
            'permohonanList' => $permohonanList,
            'units' => $units,
        ]);
    }
}
