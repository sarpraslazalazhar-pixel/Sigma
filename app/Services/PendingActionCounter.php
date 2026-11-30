<?php

namespace App\Services;

use App\Models\Permohonan;
use App\Models\Ump;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PendingActionCounter
{
    /**
     * @var array<int, array{permohonan: int, verifikasi_keuangan: int, ump: int, pending_signatures: int, total: int}>
     */
    protected static array $cache = [];

    public function clearCache(): void
    {
        static::$cache = [];
    }

    /**
     * Hitung seluruh pengajuan & konfirmasi TTD yang perlu ditindaklanjuti pengguna.
     *
     * @return array{permohonan: int, verifikasi_keuangan: int, ump: int, pending_signatures: int, total: int}
     */
    public function forUser(User $user): array
    {
        if (! $user->is_active) {
            return [
                'permohonan' => 0,
                'verifikasi_keuangan' => 0,
                'ump' => 0,
                'pending_signatures' => 0,
                'total' => 0,
            ];
        }

        if (isset(static::$cache[$user->id])) {
            return static::$cache[$user->id];
        }

        $pmhWorkflow = new PermohonanWorkflow;
        $umpWorkflow = new UmpWorkflow;
        $verifikasi = new VerifikasiKeuangan;
        $sigService = new DigitalSignatureService;

        $pendingConfirmations = $sigService->getPendingConfirmationsForUser($user);
        $pendingSignaturesCount = $pendingConfirmations->count();

        $permohonanIds = [];
        $verifikasiKeys = [];
        $umpIds = [];
        $totalKeys = [];

        // 1. Permohonan Dana yang membutuhkan tindakan user
        $candidatePermohonans = Permohonan::with([
            'user.leveling',
            'user.unit.parent',
            'unit.parent',
            'levelingRequired',
        ])
            ->whereIn('status', ['menunggu_tu', 'diajukan', 'menunggu_kadiv', 'diketahui_kadiv', 'perlu_perbaikan'])
            ->get();

        foreach ($candidatePermohonans as $pmh) {
            $needsPermohonanAction = false;

            if ($pmh->status === 'menunggu_tu' && $pmhWorkflow->canUserAssignBudget($user, $pmh)) {
                $needsPermohonanAction = true;
            } elseif (in_array($pmh->status, ['diajukan', 'menunggu_kadiv', 'diketahui_kadiv'], true)
                && $pmhWorkflow->canUserApprove($user, $pmh)) {
                $needsPermohonanAction = true;
            } elseif ($pmh->status === 'perlu_perbaikan'
                && ($pmh->user_id === $user->id || $pmh->pengusul_id === $user->id)) {
                $needsPermohonanAction = true;
            }

            if ($needsPermohonanAction) {
                $permohonanIds[$pmh->id] = true;
                $totalKeys["pmh:{$pmh->id}"] = true;
            }
        }

        // 2. Verifikasi Keuangan (Permohonan + UMP)
        $canVerifikasiKeuangan = Gate::forUser($user)->allows('verifikasi-keuangan');
        if ($canVerifikasiKeuangan) {
            foreach ($candidatePermohonans as $pmh) {
                if ($pmh->status === 'diketahui_kadiv' && $pmhWorkflow->canUserApprove($user, $pmh)) {
                    $verifikasiKeys["pmh:{$pmh->id}"] = true;
                    $totalKeys["pmh:{$pmh->id}"] = true;
                } elseif ($pmh->status === 'menunggu_tu' && $pmhWorkflow->canUserAssignBudget($user, $pmh)) {
                    $verifikasiKeys["pmh:{$pmh->id}"] = true;
                    $totalKeys["pmh:{$pmh->id}"] = true;
                }
            }

            $pendingVerifikasiUmps = $verifikasi->pending()
                ->with(['pj', 'pencairan.permohonan'])
                ->get();
            foreach ($pendingVerifikasiUmps as $ump) {
                if ($verifikasi->mayReview($ump, $user)) {
                    $verifikasiKeys["ump:{$ump->id}"] = true;
                    $totalKeys["ump:{$ump->id}"] = true;
                }
            }

            $awaitingApprovalUmps = $verifikasi->awaitingApproval()
                ->with(['pj.unit', 'pencairan.permohonan.user.unit', 'pencairan.permohonan.unit'])
                ->get();
            foreach ($awaitingApprovalUmps as $ump) {
                if ($umpWorkflow->canUserApprove($user, $ump)) {
                    $verifikasiKeys["ump:{$ump->id}"] = true;
                    $totalKeys["ump:{$ump->id}"] = true;
                }
            }
        }

        // 3. Laporan (UMP) yang membutuhkan tindakan user
        $candidateUmps = Ump::with([
            'pj.unit',
            'pencairan.permohonan.user.unit',
            'pencairan.permohonan.unit',
        ])
            ->whereIn('status', ['ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan', 'perlu_perbaikan'])
            ->get();

        foreach ($candidateUmps as $ump) {
            $needsUmpAction = false;

            if (in_array($ump->status, ['ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan'], true)
                && $umpWorkflow->canUserApprove($user, $ump)) {
                $needsUmpAction = true;
            } elseif ($ump->status === 'perlu_perbaikan' && $ump->pj_id === $user->id) {
                $needsUmpAction = true;
            }

            if ($needsUmpAction) {
                $umpIds[$ump->id] = true;
                $totalKeys["ump:{$ump->id}"] = true;
            }
        }

        // 4. Konfirmasi tanda tangan digital tertunda
        foreach ($pendingConfirmations as $approval) {
            $totalKeys["sig:{$approval->id}"] = true;

            if ($approval->approvable_type === Permohonan::class && $approval->approvable_id !== null) {
                $permohonanIds[(int) $approval->approvable_id] = true;
            } elseif ($approval->approvable_type === Ump::class && $approval->approvable_id !== null) {
                $umpIds[(int) $approval->approvable_id] = true;
            }
        }

        $counts = [
            'permohonan' => count($permohonanIds),
            'verifikasi_keuangan' => $canVerifikasiKeuangan ? count($verifikasiKeys) : 0,
            'ump' => count($umpIds),
            'pending_signatures' => $pendingSignaturesCount,
            'total' => count($totalKeys),
        ];

        static::$cache[$user->id] = $counts;

        return $counts;
    }
}
