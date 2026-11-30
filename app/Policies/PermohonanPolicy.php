<?php

namespace App\Policies;

use App\Models\Permohonan;
use App\Models\User;
use App\Services\PermohonanWorkflow;

class PermohonanPolicy
{
    /**
     * Super-admin bypass: Admin memiliki akses ke seluruh operasi kecuali persetujuan & penetapan anggaran (delegasi ke policy & workflow).
     */
    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['approveKadiv', 'approveKeuangan', 'assignBudget', 'update'], true)) {
            return null;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Melihat daftar permohonan dana.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Melihat detail dokumen permohonan dana.
     * Hanya boleh dilihat oleh:
     * - Admin
     * - Bagian Keuangan
     * - Petugas input TU
     * - Pemohon / Pengusul sendiri
     * - Pengguna dari divisi yang sama
     */
    public function view(User $user, Permohonan $permohonan): bool
    {
        if (
            $user->isKeuangan()
            || $user->is_petugas_input
            || $permohonan->user_id === $user->id
            || $permohonan->pengusul_id === $user->id
        ) {
            return true;
        }

        $docDivisiId = $permohonan->unit?->getDivisiId();

        return $user->canAccessDivision($docDivisiId);
    }

    /**
     * Membuat permohonan dana baru.
     * Viewer tidak boleh membuat permohonan.
     */
    public function create(User $user): bool
    {
        return ! $user->isViewer();
    }

    /**
     * Memperbarui dokumen permohonan dana.
     * Saat menunggu TU, izin edit mengikuti izin penetapan Pos Anggaran.
     */
    public function update(User $user, Permohonan $permohonan): bool
    {
        if ($permohonan->status === 'menunggu_tu') {
            return $this->assignBudget($user, $permohonan);
        }

        return in_array($permohonan->status, ['draft', 'perlu_perbaikan'], true)
            && ($user->isAdmin() || $user->is_petugas_input
                || $permohonan->user_id === $user->id || $permohonan->pengusul_id === $user->id);
    }

    /**
     * Menetapkan Pos Anggaran oleh Petugas TU / Admin pada status menunggu_tu.
     */
    public function assignBudget(User $user, Permohonan $permohonan): bool
    {
        return (new PermohonanWorkflow)->canUserAssignBudget($user, $permohonan);
    }

    /**
     * Membatalkan permohonan dana.
     */
    public function cancel(User $user, Permohonan $permohonan): bool
    {
        $workflow = new PermohonanWorkflow;
        $allowedStatuses = ['draft', 'menunggu_tu', 'diajukan', 'menunggu_kadiv', 'diketahui_kadiv', 'perlu_perbaikan'];

        if (! in_array($permohonan->status, $allowedStatuses, true)) {
            return false;
        }

        if ($permohonan->user_id === $user->id || $permohonan->pengusul_id === $user->id) {
            return true;
        }

        if ($permohonan->status === 'menunggu_tu' && $workflow->canUserAssignBudget($user, $permohonan)) {
            return true;
        }

        return $permohonan->status === 'diketahui_kadiv' && $workflow->canUserApprove($user, $permohonan);
    }

    /**
     * Memeriksa dokumen pada tahap pemeriksaan (status diajukan atau menunggu_kadiv).
     */
    public function approveKadiv(User $user, Permohonan $permohonan): bool
    {
        if (! in_array($permohonan->status, ['diajukan', 'menunggu_kadiv'], true)) {
            return false;
        }

        return (new PermohonanWorkflow)->canUserApprove($user, $permohonan);
    }

    /**
     * Menyetujui dokumen pada tahap akhir Keuangan (status diketahui_kadiv).
     */
    public function approveKeuangan(User $user, Permohonan $permohonan): bool
    {
        if ($permohonan->status !== 'diketahui_kadiv') {
            return false;
        }

        return (new PermohonanWorkflow)->canUserApprove($user, $permohonan);
    }

    /**
     * Menerbitkan pencairan dana (PPD).
     */
    public function cairkan(User $user, Permohonan $permohonan): bool
    {
        $isAuthorized = $user->isKeuangan() || (bool) $user->is_petugas_input;

        return $isAuthorized && $permohonan->status === 'disetujui_keuangan';
    }
}
