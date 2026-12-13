<?php

namespace App\Livewire\Ump;

use App\Models\TahunAnggaran;
use App\Models\Ump;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Laporan: SIGMA LAZ Al-Azhar')]
class UmpIndex extends Component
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

    /**
     * @return array{label: string, class: string}
     */
    public function getStatusBadge(string $status, ?Ump $ump = null): array
    {
        return Ump::statusBadge($status, $ump);
    }

    protected function applyAccessScope(Builder $query, ?User $user): void
    {
        if (! $user || in_array($user->role, ['admin', 'keuangan'], true) || (bool) $user->is_petugas_input) {
            return;
        }

        $divisiUnitIds = $user->unit?->getSameDivisiUnitIds() ?? ($user->unit_id ? [$user->unit_id] : []);

        $query->where(function (Builder $scoped) use ($user, $divisiUnitIds): void {
            $scoped->where('pj_id', $user->id)
                ->orWhereHas('penerima', fn (Builder $pq) => $pq->where('user_id', $user->id));

            if (! empty($divisiUnitIds)) {
                $scoped->orWhereHas('pencairan.permohonan', fn (Builder $dq) => $dq->whereIn('unit_id', $divisiUnitIds));
            }
        });
    }

    public function render(): View
    {
        $user = Auth::user();

        $query = Ump::with(['pencairan.permohonan.unit', 'pj'])
            ->when($this->tahunAnggaranId, function ($q) {
                $q->whereHas('pencairan.permohonan.kodeAnggaran', fn ($k) => $k->where('tahun_anggaran_id', $this->tahunAnggaranId));
            })
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('pencairan', function ($q2) use ($term) {
                        $q2->where('no_ppd', 'like', $term);
                    })
                        ->orWhere('tujuan', 'like', $term)
                        ->orWhereHas('pj', function ($q2) use ($term) {
                            $q2->where('name', 'like', $term);
                        });
                });
            })
            ->when($this->statusFilter !== '', function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->when($this->unitFilter !== '', function ($q) {
                $q->whereHas('pencairan.permohonan', function ($q2) {
                    $q2->where('unit_id', $this->unitFilter);
                });
            });

        // Filter per hak akses: selaras dengan UmpPolicy::view (keuangan/admin/petugas input lihat semua)
        $this->applyAccessScope($query, $user);

        $umpList = $query->orderBy('id', 'desc')->paginate(15);

        $unitsQuery = Unit::with('parent');
        if ($user && ! in_array($user->role, ['admin', 'keuangan'], true) && ! (bool) $user->is_petugas_input && $user->unit) {
            $unitsQuery->whereIn('id', $user->unit->getSameDivisiUnitIds());
        }
        $units = Unit::formatDropdownOptions($unitsQuery->get());

        // Scope metrics the same way as listing, excluding voided UMPs from financial totals
        $metricsBase = Ump::query()
            ->when($this->tahunAnggaranId, function ($q) {
                $q->whereHas('pencairan.permohonan.kodeAnggaran', fn ($k) => $k->where('tahun_anggaran_id', $this->tahunAnggaranId));
            });
        $this->applyAccessScope($metricsBase, $user);

        $activeQuery = (clone $metricsBase)->whereIn('status', ['draft', 'perlu_perbaikan', 'ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan']);
        $nonVoidQuery = (clone $metricsBase)->where('status', '!=', 'dibatalkan');

        return view('livewire.ump.ump-index', [
            'umpList' => $umpList,
            'units' => $units,
            'metrics' => [
                'berjalan' => (clone $activeQuery)->count(),
                'diterima' => (int) (clone $nonVoidQuery)->sum('jumlah_total'),
                'realisasi' => (int) (clone $nonVoidQuery)->sum('total_penggunaan'),
                'saldo' => (int) (clone $nonVoidQuery)->sum('saldo'),
            ],
        ]);
    }
}
