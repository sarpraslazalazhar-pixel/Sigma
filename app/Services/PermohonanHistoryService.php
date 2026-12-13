<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\KodeAnggaran;
use App\Models\Permohonan;
use App\Models\SumberDana;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class PermohonanHistoryService
{
    /**
     * Susun riwayat transparan untuk satu Permohonan Dana.
     *
     * @return array{
     *     events: list<array{
     *         id: string,
     *         source: string,
     *         category: string,
     *         title: string,
     *         actor_name: string,
     *         actor_role: ?string,
     *         cycle: ?int,
     *         timestamp: ?Carbon,
     *         note: ?string,
     *         changes: list<array{label: string, from: ?string, to: ?string}>,
     *         signature_pending: bool,
     *         expected_signer: ?string,
     *         tone: string
     *     }>,
     *     revision_count: int,
     *     edit_count: int,
     *     total_events: int,
     *     latest_revision_note: ?string,
     *     latest_revision_by: ?string,
     *     latest_revision_at: ?Carbon
     * }
     */
    public function forPermohonan(Permohonan $permohonan): array
    {
        $batch = $this->forPermohonans(collect([$permohonan]));

        return $batch[$permohonan->id];
    }

    /**
     * Susun riwayat transparan secara batch untuk beberapa Permohonan tanpa N+1 query.
     *
     * @param  Collection<int, Permohonan>  $permohonans
     * @return array<int, array{
     *     events: list<array{
     *         id: string,
     *         source: string,
     *         category: string,
     *         title: string,
     *         actor_name: string,
     *         actor_role: ?string,
     *         cycle: ?int,
     *         timestamp: ?Carbon,
     *         note: ?string,
     *         changes: list<array{label: string, from: ?string, to: ?string}>,
     *         signature_pending: bool,
     *         expected_signer: ?string,
     *         tone: string
     *     }>,
     *     revision_count: int,
     *     edit_count: int,
     *     total_events: int,
     *     latest_revision_note: ?string,
     *     latest_revision_by: ?string,
     *     latest_revision_at: ?Carbon
     * }>
     */
    public function forPermohonans(Collection $permohonans): array
    {
        if ($permohonans->isEmpty()) {
            return [];
        }

        if ($permohonans instanceof EloquentCollection) {
            $permohonans->loadMissing([
                'user',
                'pengusul',
                'pencairan.ump.pj',
                'approvals.approver.leveling',
                'approvals.expectedSigner.leveling',
                'approvals.recordedBy.leveling',
            ]);
        } else {
            foreach ($permohonans as $pmh) {
                $pmh->loadMissing([
                    'user',
                    'pengusul',
                    'pencairan.ump.pj',
                    'approvals.approver.leveling',
                    'approvals.expectedSigner.leveling',
                    'approvals.recordedBy.leveling',
                ]);
            }
        }

        $ids = $permohonans->pluck('id')->all();

        $auditLogsByPmh = AuditLog::with('user')
            ->where('entity_type', Permohonan::class)
            ->whereIn('entity_id', $ids)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('entity_id');

        // Kumpulkan semua ID referensi dari before/after untuk batch lookup
        $kodeIds = [];
        $userIds = [];
        $sumberIds = [];

        foreach ($auditLogsByPmh as $logs) {
            foreach ($logs as $log) {
                foreach ([$log->before, $log->after] as $state) {
                    if (! is_array($state)) {
                        continue;
                    }
                    if (! empty($state['kode_anggaran_id'])) {
                        $kodeIds[] = (int) $state['kode_anggaran_id'];
                    }
                    if (! empty($state['user_id'])) {
                        $userIds[] = (int) $state['user_id'];
                    }
                    if (! empty($state['sumber_dana_id'])) {
                        $sumberIds[] = (int) $state['sumber_dana_id'];
                    }
                }
            }
        }

        $kodeMap = ! empty($kodeIds)
            ? KodeAnggaran::whereIn('id', array_unique($kodeIds))->get()->keyBy('id')
            : collect();
        $userMap = ! empty($userIds)
            ? User::whereIn('id', array_unique($userIds))->get()->keyBy('id')
            : collect();
        $sumberMap = ! empty($sumberIds)
            ? SumberDana::whereIn('id', array_unique($sumberIds))->get()->keyBy('id')
            : collect();

        $sigService = new DigitalSignatureService;
        $results = [];

        foreach ($permohonans as $pmh) {
            $logs = $auditLogsByPmh->get($pmh->id, collect());
            $results[$pmh->id] = $this->buildTimeline($pmh, $logs, $kodeMap, $userMap, $sumberMap, $sigService);
        }

        return $results;
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @param  Collection<int, KodeAnggaran>  $kodeMap
     * @param  Collection<int, User>  $userMap
     * @param  Collection<int, SumberDana>  $sumberMap
     * @return array{
     *     events: list<array{
     *         id: string,
     *         source: string,
     *         category: string,
     *         title: string,
     *         actor_name: string,
     *         actor_role: ?string,
     *         cycle: ?int,
     *         timestamp: ?Carbon,
     *         note: ?string,
     *         changes: list<array{label: string, from: ?string, to: ?string}>,
     *         signature_pending: bool,
     *         expected_signer: ?string,
     *         tone: string
     *     }>,
     *     revision_count: int,
     *     edit_count: int,
     *     total_events: int,
     *     latest_revision_note: ?string,
     *     latest_revision_by: ?string,
     *     latest_revision_at: ?Carbon
     * }
     */
    private function buildTimeline(
        Permohonan $pmh,
        Collection $logs,
        Collection $kodeMap,
        Collection $userMap,
        Collection $sumberMap,
        DigitalSignatureService $sigService
    ): array {
        $events = [];

        $budgetAssignedQueue = $logs->where('action', 'permohonan.budget_assigned')->values();
        $keuanganApprovedQueue = $logs->where('action', 'permohonan.approved.keuangan')->values();
        $budgetLogIdx = 0;
        $keuLogIdx = 0;

        $approvals = $pmh->approvals->sortBy(['siklus', 'id'])->values();
        $pemohonApprovalTimestamps = $approvals
            ->where('tahap', 'pemohon')
            ->map(fn (Approval $a) => $a->signed_at?->timestamp ?? $a->created_at?->timestamp)
            ->filter()
            ->values();

        foreach ($approvals as $approval) {
            $changes = [];
            if ($approval->tahap === 'tu_anggaran' && isset($budgetAssignedQueue[$budgetLogIdx])) {
                $changes = $this->extractChanges(
                    $budgetAssignedQueue[$budgetLogIdx]->before,
                    $budgetAssignedQueue[$budgetLogIdx]->after,
                    $kodeMap,
                    $userMap,
                    $sumberMap
                );
                $budgetLogIdx++;
            } elseif ($approval->tahap === 'keuangan' && $approval->keputusan === 'setuju' && isset($keuanganApprovedQueue[$keuLogIdx])) {
                $keuLog = $keuanganApprovedQueue[$keuLogIdx];
                $keuLogIdx++;
                $afterDisetujui = $keuLog->after['total_disetujui'] ?? null;
                $diminta = $keuLog->after['total_diminta'] ?? $pmh->total_diminta;
                if ($afterDisetujui !== null) {
                    $changes[] = [
                        'label' => 'Nominal Disetujui',
                        'from' => 'Rp '.number_format((int) $diminta, 0, ',', '.'),
                        'to' => 'Rp '.number_format((int) $afterDisetujui, 0, ',', '.'),
                    ];
                }
            }

            [$category, $title, $tone] = $this->describeApproval($approval);
            $isPendingSig = $approval->isPendingSignatureConfirmation();
            $proxyRole = null;
            if ($isPendingSig) {
                $proxyActor = $sigService->resolveProxyActor($approval);
                $proxyRole = 'Via '.$sigService->resolveProxyRoleLabel($proxyActor).': '.($proxyActor?->name ?? $approval->signer_name ?? 'Perwakilan');
            }

            $events[] = [
                'id' => 'approval-'.$approval->id,
                'source' => 'approval',
                'category' => $category,
                'title' => $title,
                'actor_name' => $approval->signer_name ?: ($approval->approver?->name ?? 'Pejabat'),
                'actor_role' => $proxyRole ?? ($approval->signer_jabatan ?: $approval->approver?->leveling?->nama),
                'cycle' => (int) ($approval->siklus ?: 1),
                'timestamp' => $approval->signed_at ?? $approval->created_at,
                'note' => filled($approval->catatan) ? trim((string) $approval->catatan) : null,
                'changes' => $changes,
                'signature_pending' => $isPendingSig,
                'expected_signer' => $isPendingSig ? ($approval->expectedSigner?->name ?? 'Pejabat Berwenang') : null,
                'tone' => $tone,
                '_sort_cycle' => (int) ($approval->siklus ?: 1),
                '_sort_order' => $this->approvalSortOrder($approval),
            ];
        }

        $consumedDuplicateActions = [
            'permohonan.budget_assigned',
            'permohonan.approved.atasan',
            'permohonan.approved.kadiv',
            'permohonan.approved.keuangan',
            'permohonan.revision_requested',
            'permohonan.rejected',
            'permohonan.cancelled',
        ];

        $hasAnyApprovalForAction = [
            'permohonan.budget_assigned' => $approvals->where('tahap', 'tu_anggaran')->isNotEmpty(),
            'permohonan.revision_requested' => $approvals->where('keputusan', 'perlu_perbaikan')->isNotEmpty(),
            'permohonan.rejected' => $approvals->where('keputusan', 'tolak')->isNotEmpty(),
            'permohonan.cancelled' => $approvals->where('keputusan', 'batal')->isNotEmpty(),
            'permohonan.approved.atasan' => $approvals->where('tahap', 'atasan')->isNotEmpty(),
            'permohonan.approved.kadiv' => $approvals->where('tahap', 'kadiv')->isNotEmpty(),
            'permohonan.approved.keuangan' => $approvals->where('tahap', 'keuangan')->isNotEmpty(),
        ];

        $maxCycle = max(1, (int) ($approvals->max('siklus') ?? 1));
        $revisionTimestamps = $approvals
            ->filter(fn (Approval $a) => $a->keputusan === 'perlu_perbaikan' || $a->tahap === 'revisi')
            ->map(fn (Approval $a) => [
                'siklus' => (int) ($a->siklus ?: 1),
                'ts' => $a->signed_at?->timestamp ?? $a->created_at?->timestamp ?? 0,
            ])
            ->values();

        foreach ($logs as $log) {
            if (in_array($log->action, $consumedDuplicateActions, true) && ($hasAnyApprovalForAction[$log->action] ?? false)) {
                continue;
            }

            if ($log->action === 'permohonan.submitted') {
                $logTs = $log->created_at?->timestamp;
                $matchedApproval = $logTs !== null && $pemohonApprovalTimestamps->contains(
                    fn (int $ts) => abs($ts - $logTs) <= 60
                );
                if ($matchedApproval) {
                    continue;
                }
            }

            $event = $this->mapAuditLog($log, $pmh, $kodeMap, $userMap, $sumberMap);
            if ($event !== null) {
                $event['_sort_cycle'] = $this->inferAuditCycle($log, $revisionTimestamps, $maxCycle);
                $event['_sort_order'] = $this->auditSortOrder($log->action);
                $events[] = $event;
            }
        }

        $hasOrigin = collect($events)->contains(fn (array $e) => in_array($e['category'], ['create', 'submit'], true));
        if (! $hasOrigin) {
            $originActor = $pmh->pengusul ?? $pmh->user;
            array_unshift($events, [
                'id' => 'origin-'.$pmh->id,
                'source' => 'system',
                'category' => 'create',
                'title' => 'Permohonan Dibuat',
                'actor_name' => $originActor?->name ?? 'Pemohon',
                'actor_role' => $originActor?->jabatan ?: $originActor?->leveling?->nama,
                'cycle' => 1,
                'timestamp' => $pmh->submitted_at ?? $pmh->created_at,
                'note' => null,
                'changes' => [
                    [
                        'label' => 'Nominal Pengajuan',
                        'from' => null,
                        'to' => 'Rp '.number_format((int) $pmh->total_diminta, 0, ',', '.'),
                    ],
                ],
                'signature_pending' => false,
                'expected_signer' => null,
                'tone' => 'neutral',
                '_sort_cycle' => 1,
                '_sort_order' => 10,
            ]);
        }

        usort($events, function (array $a, array $b): int {
            $ta = $a['timestamp']?->timestamp ?? 0;
            $tb = $b['timestamp']?->timestamp ?? 0;
            if ($ta !== $tb) {
                return $ta <=> $tb;
            }

            $ca = (int) ($a['_sort_cycle'] ?? $a['cycle'] ?? 1);
            $cb = (int) ($b['_sort_cycle'] ?? $b['cycle'] ?? 1);
            if ($ca !== $cb) {
                return $ca <=> $cb;
            }

            return (int) ($a['_sort_order'] ?? 50) <=> (int) ($b['_sort_order'] ?? 50);
        });

        $events = array_map(function (array $event): array {
            unset($event['_sort_cycle'], $event['_sort_order']);

            return $event;
        }, $events);

        $revisions = array_values(array_filter($events, fn (array $e) => $e['category'] === 'revision'));
        $edits = array_values(array_filter($events, fn (array $e) => $e['category'] === 'edit'));
        $latestRevision = ! empty($revisions) ? $revisions[count($revisions) - 1] : null;

        return [
            'events' => $events,
            'revision_count' => count($revisions),
            'edit_count' => count($edits),
            'total_events' => count($events),
            'latest_revision_note' => $latestRevision['note'] ?? null,
            'latest_revision_by' => $latestRevision['actor_name'] ?? null,
            'latest_revision_at' => $latestRevision['timestamp'] ?? null,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function describeApproval(Approval $approval): array
    {
        if ($approval->keputusan === 'perlu_perbaikan' || $approval->tahap === 'revisi') {
            return ['revision', 'Diminta Perbaikan (Revisi)', 'warning'];
        }

        if ($approval->keputusan === 'tolak' || $approval->tahap === 'penolakan') {
            return ['reject', 'Permohonan Ditolak', 'error'];
        }

        if ($approval->keputusan === 'batal' || $approval->tahap === 'pembatalan') {
            return ['void', 'Permohonan Dibatalkan (Void)', 'error'];
        }

        return match ($approval->tahap) {
            'pemohon' => ['submit', 'Diajukan oleh Pemohon', 'info'],
            'tu_anggaran' => ['tu', 'Pos Anggaran Ditetapkan TU', 'info'],
            'atasan' => ['approve', 'Disetujui Pemeriksa (Atasan)', 'success'],
            'kadiv' => ['approve', 'Disetujui Kepala Divisi', 'success'],
            'keuangan' => ['approve', 'Disetujui Final Keuangan', 'success'],
            default => ['approve', 'Persetujuan '.ucfirst(str_replace('_', ' ', (string) $approval->tahap)), 'success'],
        };
    }

    private function approvalSortOrder(Approval $approval): int
    {
        if ($approval->keputusan === 'perlu_perbaikan' || $approval->tahap === 'revisi') {
            return 60;
        }

        if ($approval->keputusan === 'tolak' || $approval->tahap === 'penolakan') {
            return 70;
        }

        if ($approval->keputusan === 'batal' || $approval->tahap === 'pembatalan') {
            return 75;
        }

        return match ($approval->tahap) {
            'pemohon' => 30,
            'tu_anggaran' => 40,
            'atasan' => 44,
            'kadiv' => 46,
            'keuangan' => 52,
            default => 50,
        };
    }

    /**
     * @param  Collection<int, array{siklus: int, ts: int}>  $revisionTimestamps
     */
    private function inferAuditCycle(AuditLog $log, Collection $revisionTimestamps, int $maxCycle): int
    {
        if ($log->action === 'permohonan.created_draft') {
            return 1;
        }

        if (in_array($log->action, ['permohonan.cairkan', 'permohonan.approved_provisionally.keuangan'], true)) {
            return $maxCycle;
        }

        $logTs = $log->created_at?->timestamp ?? 0;
        $revisionsAtOrBefore = $revisionTimestamps->filter(fn (array $rev) => $rev['ts'] <= $logTs)->count();

        if ($log->action === 'permohonan.revised') {
            return min($maxCycle, max(2, $revisionsAtOrBefore + 1));
        }

        return min($maxCycle, max(1, $revisionsAtOrBefore + 1));
    }

    private function auditSortOrder(string $action): int
    {
        return match ($action) {
            'permohonan.created_draft' => 10,
            'permohonan.updated_draft', 'permohonan.updated_before_submit', 'permohonan.revised' => 20,
            'permohonan.pemohon_changed' => 25,
            'permohonan.lampiran_uploaded', 'permohonan.lampiran_deleted' => 28,
            'permohonan.submitted' => 30,
            'permohonan.updated_by_tu' => 35,
            'permohonan.budget_assigned' => 40,
            'permohonan.approved_provisionally.keuangan' => 48,
            'permohonan.revision_requested' => 60,
            'permohonan.rejected' => 70,
            'permohonan.cancelled' => 75,
            'permohonan.cairkan' => 80,
            default => 50,
        };
    }

    /**
     * @param  Collection<int, KodeAnggaran>  $kodeMap
     * @param  Collection<int, User>  $userMap
     * @param  Collection<int, SumberDana>  $sumberMap
     * @return ?array{
     *     id: string,
     *     source: string,
     *     category: string,
     *     title: string,
     *     actor_name: string,
     *     actor_role: ?string,
     *     cycle: ?int,
     *     timestamp: ?Carbon,
     *     note: ?string,
     *     changes: list<array{label: string, from: ?string, to: ?string}>,
     *     signature_pending: bool,
     *     expected_signer: ?string,
     *     tone: string
     * }
     */
    private function mapAuditLog(
        AuditLog $log,
        Permohonan $pmh,
        Collection $kodeMap,
        Collection $userMap,
        Collection $sumberMap
    ): ?array {
        $actorName = $log->user?->name ?? 'Sistem';
        $actorRole = $log->user?->jabatan ?: $log->user?->leveling?->nama;
        $changes = [];
        $note = null;

        switch ($log->action) {
            case 'permohonan.created_draft':
                $category = 'create';
                $title = 'Draft Permohonan Dibuat';
                $tone = 'neutral';
                $nominal = $log->after['total_diminta'] ?? $pmh->total_diminta;
                $changes[] = [
                    'label' => 'Nominal Pengajuan',
                    'from' => null,
                    'to' => 'Rp '.number_format((int) $nominal, 0, ',', '.'),
                ];
                break;

            case 'permohonan.submitted':
                $category = 'submit';
                $title = ($log->before['status'] ?? '') === 'perlu_perbaikan'
                    ? 'Diajukan Ulang Setelah Perbaikan'
                    : 'Permohonan Diajukan';
                $tone = 'info';
                break;

            case 'permohonan.revised':
                $category = 'edit';
                $title = 'Dokumen Direvisi oleh Pengaju';
                $tone = 'info';
                $changes = $this->extractChanges($log->before, $log->after, $kodeMap, $userMap, $sumberMap);
                break;

            case 'permohonan.updated_by_tu':
                $category = 'edit';
                $title = 'Dokumen Diperbarui Petugas TU';
                $tone = 'info';
                $changes = $this->extractChanges($log->before, $log->after, $kodeMap, $userMap, $sumberMap);
                break;

            case 'permohonan.updated_draft':
            case 'permohonan.updated_before_submit':
                $category = 'edit';
                $title = 'Rincian Permohonan Diperbarui';
                $tone = 'neutral';
                $changes = $this->extractChanges($log->before, $log->after, $kodeMap, $userMap, $sumberMap);
                if (empty($changes)) {
                    return null;
                }
                break;

            case 'permohonan.pemohon_changed':
                $category = 'pemohon';
                $title = 'Pejabat Pemohon Dialihkan';
                $tone = 'info';
                $changes = $this->extractChanges($log->before, $log->after, $kodeMap, $userMap, $sumberMap);
                break;

            case 'permohonan.budget_assigned':
                $category = 'tu';
                $title = 'Pos Anggaran Ditetapkan TU';
                $tone = 'info';
                $changes = $this->extractChanges($log->before, $log->after, $kodeMap, $userMap, $sumberMap);
                break;

            case 'permohonan.approved_provisionally.keuangan':
                $category = 'provisional';
                $title = 'Nominal Disetujui Sementara (Keuangan)';
                $tone = 'info';
                $provisional = $log->after['persetujuan_sementara'] ?? null;
                if (is_array($provisional)) {
                    $totalProv = isset($provisional['items']) && is_array($provisional['items'])
                        ? array_sum($provisional['items'])
                        : null;
                    if ($totalProv !== null) {
                        $changes[] = [
                            'label' => 'Nominal Sementara',
                            'from' => 'Rp '.number_format((int) ($log->after['total_diminta'] ?? $pmh->total_diminta), 0, ',', '.'),
                            'to' => 'Rp '.number_format((int) $totalProv, 0, ',', '.'),
                        ];
                    }
                    if (! empty($provisional['catatan'])) {
                        $note = trim((string) $provisional['catatan']);
                    }
                }
                break;

            case 'permohonan.cairkan':
                $category = 'cairkan';
                $title = 'Dana Dicairkan & PPD Diterbitkan';
                $tone = 'success';
                if ($pmh->pencairan) {
                    $changes[] = [
                        'label' => 'Nomor PPD',
                        'from' => null,
                        'to' => $pmh->pencairan->no_ppd,
                    ];
                }
                $cairTotal = $log->after['total_disetujui'] ?? $pmh->total_disetujui;
                if ($cairTotal !== null) {
                    $changes[] = [
                        'label' => 'Nominal Dicairkan',
                        'from' => null,
                        'to' => 'Rp '.number_format((int) $cairTotal, 0, ',', '.'),
                    ];
                }
                break;

            case 'permohonan.lampiran_uploaded':
                $category = 'lampiran';
                $title = 'Lampiran Pendukung Diunggah';
                $tone = 'neutral';
                if (! empty($log->after['original_name'])) {
                    $changes[] = [
                        'label' => 'Berkas',
                        'from' => null,
                        'to' => (string) $log->after['original_name'],
                    ];
                }
                break;

            case 'permohonan.lampiran_deleted':
                $category = 'lampiran';
                $title = 'Lampiran Pendukung Dihapus';
                $tone = 'warning';
                if (! empty($log->before['original_name'])) {
                    $changes[] = [
                        'label' => 'Berkas Dihapus',
                        'from' => (string) $log->before['original_name'],
                        'to' => null,
                    ];
                }
                break;

            case 'permohonan.revision_requested':
                $category = 'revision';
                $title = 'Diminta Perbaikan (Revisi)';
                $tone = 'warning';
                break;

            case 'permohonan.rejected':
                $category = 'reject';
                $title = 'Permohonan Ditolak';
                $tone = 'error';
                break;

            case 'permohonan.cancelled':
                $category = 'void';
                $title = 'Permohonan Dibatalkan (Void)';
                $tone = 'error';
                break;

            default:
                return null;
        }

        return [
            'id' => 'audit-'.$log->id,
            'source' => 'audit',
            'category' => $category,
            'title' => $title,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'cycle' => null,
            'timestamp' => $log->created_at,
            'note' => $note,
            'changes' => $changes,
            'signature_pending' => false,
            'expected_signer' => null,
            'tone' => $tone,
        ];
    }

    /**
     * Ekstrak daftar perubahan field manusiawi antara snapshot before dan after.
     *
     * @param  ?array<string, mixed>  $before
     * @param  ?array<string, mixed>  $after
     * @param  Collection<int, KodeAnggaran>  $kodeMap
     * @param  Collection<int, User>  $userMap
     * @param  Collection<int, SumberDana>  $sumberMap
     * @return list<array{label: string, from: ?string, to: ?string}>
     */
    private function extractChanges(
        ?array $before,
        ?array $after,
        Collection $kodeMap,
        Collection $userMap,
        Collection $sumberMap
    ): array {
        if (! is_array($before) || ! is_array($after)) {
            return [];
        }

        $changes = [];

        if (array_key_exists('total_diminta', $before) && array_key_exists('total_diminta', $after)) {
            $oldTotal = (int) $before['total_diminta'];
            $newTotal = (int) $after['total_diminta'];
            if ($oldTotal !== $newTotal) {
                $changes[] = [
                    'label' => 'Nominal Diajukan',
                    'from' => 'Rp '.number_format($oldTotal, 0, ',', '.'),
                    'to' => 'Rp '.number_format($newTotal, 0, ',', '.'),
                ];
            }
        }

        $oldKodeId = $before['kode_anggaran_id'] ?? null;
        $newKodeId = $after['kode_anggaran_id'] ?? null;
        $kodeChanged = (string) ($oldKodeId ?? '') !== (string) ($newKodeId ?? '');
        if ($kodeChanged) {
            $oldKode = $oldKodeId ? $kodeMap->get((int) $oldKodeId) : null;
            $newKode = $newKodeId ? $kodeMap->get((int) $newKodeId) : null;
            $changes[] = [
                'label' => 'Pos Anggaran',
                'from' => $oldKode ? ($oldKode->kode.' - '.$oldKode->nama) : 'Belum ditetapkan',
                'to' => $newKode ? ($newKode->kode.' - '.$newKode->nama) : 'Belum ditetapkan',
            ];
        }

        if (($before['nama_kegiatan'] ?? null) !== ($after['nama_kegiatan'] ?? null)) {
            $changes[] = [
                'label' => 'Nama Kegiatan',
                'from' => (string) ($before['nama_kegiatan'] ?? '-'),
                'to' => (string) ($after['nama_kegiatan'] ?? '-'),
            ];
        }

        if (! $kodeChanged && ($before['program'] ?? null) !== ($after['program'] ?? null)) {
            $changes[] = [
                'label' => 'Program / Saran Pos',
                'from' => (string) ($before['program'] ?? '-'),
                'to' => (string) ($after['program'] ?? '-'),
            ];
        }

        $oldUserId = $before['user_id'] ?? null;
        $newUserId = $after['user_id'] ?? null;
        if ((string) ($oldUserId ?? '') !== (string) ($newUserId ?? '')) {
            $oldUser = $oldUserId ? $userMap->get((int) $oldUserId) : null;
            $newUser = $newUserId ? $userMap->get((int) $newUserId) : null;
            $changes[] = [
                'label' => 'Pejabat Pemohon',
                'from' => $oldUser?->name ?? 'User #'.$oldUserId,
                'to' => $newUser?->name ?? 'User #'.$newUserId,
            ];
        }

        $oldSumberId = $before['sumber_dana_id'] ?? null;
        $newSumberId = $after['sumber_dana_id'] ?? null;
        if ((string) ($oldSumberId ?? '') !== (string) ($newSumberId ?? '')) {
            $oldSumber = $oldSumberId ? $sumberMap->get((int) $oldSumberId) : null;
            $newSumber = $newSumberId ? $sumberMap->get((int) $newSumberId) : null;
            $changes[] = [
                'label' => 'Sumber Dana',
                'from' => $oldSumber?->nama ?? '-',
                'to' => $newSumber?->nama ?? '-',
            ];
        }

        if (($before['catatan_over'] ?? null) !== ($after['catatan_over'] ?? null) && filled($after['catatan_over'] ?? null)) {
            $changes[] = [
                'label' => 'Justifikasi Over Budget',
                'from' => filled($before['catatan_over'] ?? null) ? (string) $before['catatan_over'] : null,
                'to' => (string) $after['catatan_over'],
            ];
        }

        $oldItems = $before['items_summary'] ?? null;
        $newItems = $after['items_summary'] ?? null;
        if (is_array($oldItems) && is_array($newItems) && $oldItems !== $newItems) {
            $changes[] = [
                'label' => 'Rincian Item',
                'from' => count($oldItems).' baris',
                'to' => count($newItems).' baris diperbarui',
            ];
        }

        return $changes;
    }
}
