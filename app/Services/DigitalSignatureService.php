<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Permohonan;
use App\Models\Ump;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DigitalSignatureService
{
    public const SIGNATURE_WIDTH = 354;

    public const SIGNATURE_HEIGHT = 236;

    /**
     * Validasi dimensi gambar persegi sempurna (rasio 1:1) untuk foto profil.
     *
     * @return array{valid: bool, width: int, height: int}
     */
    public function validateSquareDimensions(string $absolutePath): array
    {
        return $this->inspectImageDimensions($absolutePath, fn (int $w, int $h): bool => $w === $h);
    }

    /**
     * Validasi dimensi gambar tanda tangan digital (wajib 354 x 236 px).
     *
     * @return array{valid: bool, width: int, height: int}
     */
    public function validateSignatureDimensions(
        string $absolutePath,
        int $expectedWidth = self::SIGNATURE_WIDTH,
        int $expectedHeight = self::SIGNATURE_HEIGHT,
    ): array {
        return $this->inspectImageDimensions(
            $absolutePath,
            fn (int $w, int $h): bool => $w === $expectedWidth && $h === $expectedHeight
        );
    }

    /**
     * @param  callable(int, int): bool  $predicate
     * @return array{valid: bool, width: int, height: int}
     */
    private function inspectImageDimensions(string $absolutePath, callable $predicate): array
    {
        if (! is_file($absolutePath)) {
            return ['valid' => false, 'width' => 0, 'height' => 0];
        }

        $info = @getimagesize($absolutePath);
        if (! is_array($info) || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0) {
            return ['valid' => false, 'width' => 0, 'height' => 0];
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        return [
            'valid' => $predicate($width, $height),
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Ambil Data URI base64 dari tanda tangan digital user untuk disematkan ke DomPDF.
     */
    public function resolveSignatureDataUri(?User $user): ?string
    {
        if (! $user || empty($user->signature_path)) {
            return null;
        }

        return $user->signatureBase64();
    }

    /**
     * Siapkan data tampilan kotak tanda tangan PDF agar konsisten di Permohonan, PPD, dan UMP.
     *
     * @return array{
     *     status: 'signed'|'pending_confirmation'|'none',
     *     image_uri: ?string,
     *     badge_text: ?string,
     *     sub_text: ?string,
     *     name: string,
     *     jabatan: string,
     *     date: ?Carbon,
     * }
     */
    public function resolvePdfSignatureBox(
        ?Approval $approval,
        ?User $fallbackUser = null,
        string $defaultSignedLabel = '&#10003; Disetujui Digital',
        string $emptyName = '................................................',
        string $emptyRole = '',
    ): array {
        if ($approval !== null) {
            if ($approval->signature_status === 'pending_confirmation') {
                $expected = $approval->expectedSigner ?? $fallbackUser;

                return [
                    'status' => 'pending_confirmation',
                    'image_uri' => null,
                    'badge_text' => 'Menunggu TTD Pejabat',
                    'sub_text' => 'Via TU: '.$approval->signer_name,
                    'name' => $expected?->name ?? $emptyName,
                    'jabatan' => $expected?->jabatan ?: ($expected?->leveling?->nama ?: $emptyRole),
                    'date' => $approval->signed_at,
                ];
            }

            $signerUser = $approval->approver ?? $fallbackUser;
            $imageUri = $this->resolveSignatureDataUri($signerUser);
            $viaTu = $approval->recorded_by !== null
                && $approval->approver_id !== null
                && $approval->recorded_by !== $approval->approver_id;

            return [
                'status' => 'signed',
                'image_uri' => $imageUri,
                'badge_text' => $imageUri !== null ? null : $defaultSignedLabel,
                'sub_text' => $viaTu ? 'Dikonfirmasi Pejabat' : null,
                'name' => $approval->signer_name ?: ($signerUser?->name ?? $emptyName),
                'jabatan' => $approval->signer_jabatan ?: ($signerUser?->jabatan ?: $emptyRole),
                'date' => $approval->signature_confirmed_at ?? $approval->signed_at,
            ];
        }

        if ($fallbackUser !== null) {
            $imageUri = $this->resolveSignatureDataUri($fallbackUser);

            return [
                'status' => 'signed',
                'image_uri' => $imageUri,
                'badge_text' => $imageUri !== null ? null : $defaultSignedLabel,
                'sub_text' => null,
                'name' => $fallbackUser->name,
                'jabatan' => $fallbackUser->jabatan ?: ($fallbackUser->leveling?->nama ?: $emptyRole),
                'date' => null,
            ];
        }

        return [
            'status' => 'none',
            'image_uri' => null,
            'badge_text' => null,
            'sub_text' => null,
            'name' => $emptyName,
            'jabatan' => $emptyRole,
            'date' => null,
        ];
    }

    /**
     * Pastikan dokumen dan siklus approval masih aktif (bukan void/ditolak/revisi/lama).
     */
    public function isApprovalActiveForSignature(Approval $approval): bool
    {
        if ($approval->signature_status !== 'pending_confirmation') {
            return false;
        }

        $approvable = $approval->approvable;
        if ($approvable instanceof Permohonan) {
            if (in_array($approvable->status, ['draft', 'perlu_perbaikan', 'ditolak', 'dibatalkan'], true)) {
                return false;
            }

            $currentCycle = (new PermohonanWorkflow)->getCurrentCycle($approvable);

            return (int) $approval->siklus === $currentCycle;
        }

        if ($approvable instanceof Ump) {
            if (in_array($approvable->status, ['draft', 'perlu_perbaikan', 'dibatalkan'], true)) {
                return false;
            }

            $currentCycle = max(1, (int) $approvable->approvals()->max('siklus'));

            return (int) $approval->siklus === $currentCycle;
        }

        return false;
    }

    /**
     * Cek apakah user berwenang mengonfirmasi & membubuhkan TTD digital pada approval yang diproxy TU.
     */
    public function canUserConfirmSignature(User $user, Approval $approval): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (! $this->isApprovalActiveForSignature($approval)) {
            return false;
        }

        // Petugas TU yang mencatat proxy dilarang mengonfirmasi atas nama pejabat
        if ($approval->recorded_by === $user->id && $approval->expected_signer_id !== $user->id) {
            return false;
        }

        if ($approval->expected_signer_id !== null && $approval->expected_signer_id === $user->id) {
            return true;
        }

        if ($approval->approvable_type === Permohonan::class && $approval->tahap === 'keuangan') {
            return $user->isKadivKeuangan();
        }

        if ($approval->approvable_type === Ump::class && $approval->tahap === 'ttd_manager_keuangan') {
            return (new UmpWorkflow)->canApproveManagerKeuangan($user) && ! $user->isAdmin();
        }

        if ($approval->approvable_type === Ump::class && $approval->tahap === 'ttd_kepala_keuangan') {
            return (new UmpWorkflow)->canApproveKepalaKeuangan($user) && ! $user->isAdmin();
        }

        return false;
    }

    /**
     * Label manusia untuk tahap approval pada UI & notifikasi.
     */
    public function labelTahap(Approval $approval): string
    {
        return match ($approval->tahap) {
            'pemohon' => 'Pemohon',
            'atasan' => 'Pemeriksa (Atasan / Manajer)',
            'kadiv' => 'Kepala Divisi',
            'keuangan' => 'Kepala Divisi Keuangan',
            'ttd_pj' => 'Penanggung Jawab (PJ)',
            'ttd_kadiv' => 'Diperiksa Oleh (Kadiv / Manajer PJ)',
            'ttd_manager_keuangan' => 'Manajer Keuangan',
            'ttd_kepala_keuangan' => 'Kepala Keuangan',
            default => ucfirst(str_replace('_', ' ', $approval->tahap)),
        };
    }

    /**
     * Pejabat menandatangani dan mengonfirmasi approval yang sebelumnya disetujui / diajukan via TU.
     */
    public function confirmSignature(Approval $approval, User $signer): Approval
    {
        return DB::transaction(function () use ($approval, $signer): Approval {
            $locked = Approval::with('approvable')->lockForUpdate()->findOrFail($approval->id);

            if (! $this->canUserConfirmSignature($signer, $locked)) {
                throw new RuntimeException('Anda tidak berwenang menandatangani konfirmasi pada tahap ini.');
            }

            if (! $signer->hasDigitalSignature()) {
                throw new RuntimeException('Anda wajib mengunggah gambar tanda tangan digital (354 x 236 px) di halaman Profil sebelum menandatangani dokumen.');
            }

            $signer->loadMissing('leveling');
            $before = $locked->toArray();

            $locked->approver_id = $signer->id;
            $locked->signer_name = $signer->name;
            $locked->signer_jabatan = $signer->jabatan ?: ($signer->leveling?->nama ?? ucfirst($signer->role));
            $locked->signature_status = 'signed';
            $locked->expected_signer_id = $signer->id;
            $locked->signature_confirmed_at = now();
            $locked->save();

            // Jika pengajuan TU untuk Kadiv menimbulkan 2 kotak milik pejabat yang sama (pemohon + kadiv), konfirmasi keduanya sekaligus.
            if ($locked->approvable_type === Permohonan::class && in_array($locked->tahap, ['pemohon', 'kadiv'], true)) {
                Approval::where('approvable_type', Permohonan::class)
                    ->where('approvable_id', $locked->approvable_id)
                    ->where('siklus', $locked->siklus)
                    ->where('id', '!=', $locked->id)
                    ->whereIn('tahap', ['pemohon', 'kadiv'])
                    ->where('signature_status', 'pending_confirmation')
                    ->where('expected_signer_id', $signer->id)
                    ->update([
                        'approver_id' => $signer->id,
                        'signer_name' => $signer->name,
                        'signer_jabatan' => $locked->signer_jabatan,
                        'signature_status' => 'signed',
                        'signature_confirmed_at' => now(),
                    ]);
            }

            $auditPrefix = $locked->approvable_type === Ump::class ? 'ump' : 'permohonan';
            (new AuditLogger)->log(
                "{$auditPrefix}.signature_confirmed",
                $locked->approvable ?? $locked,
                $before,
                $locked->fresh()->toArray()
            );

            $this->markSignatureNotificationsRead($locked, $signer);

            return $locked->fresh(['approver', 'expectedSigner', 'recordedBy']);
        });
    }

    /**
     * Tandai notifikasi konfirmasi TTD terkait sebagai terbaca setelah pejabat menandatangani.
     */
    protected function markSignatureNotificationsRead(Approval $approval, User $signer): void
    {
        $entityId = (int) $approval->approvable_id;
        $jenis = $approval->approvable_type === Ump::class ? 'ump' : 'permohonan';

        $signer->unreadNotifications()
            ->whereIn('type', ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'])
            ->get()
            ->filter(function ($notif) use ($entityId, $jenis, $approval): bool {
                $data = is_array($notif->data) ? $notif->data : json_decode((string) $notif->data, true);
                if (! is_array($data)) {
                    return false;
                }

                if ((int) ($data['approval_id'] ?? 0) === (int) $approval->id) {
                    return true;
                }

                return (int) ($data['entity_id'] ?? 0) === $entityId
                    && ($data['jenis'] ?? '') === $jenis
                    && ($data['tahap'] ?? '') === $approval->tahap;
            })
            ->each(function ($notif): void {
                $notif->markAsRead();
            });
    }

    /**
     * Tandai approval tertunda di siklus tersebut sebagai superseded saat dokumen direvisi/ditolak/void.
     */
    public function supersedePendingForDocument(Model $approvable, int $siklus): void
    {
        Approval::where('approvable_type', get_class($approvable))
            ->where('approvable_id', $approvable->getKey())
            ->where('siklus', $siklus)
            ->where('signature_status', 'pending_confirmation')
            ->update(['signature_status' => 'superseded']);
    }

    /**
     * Ambil daftar konfirmasi tanda tangan digital yang masih tertunda milik user login.
     *
     * @return Collection<int, Approval>
     */
    public function getPendingConfirmationsForUser(User $user): Collection
    {
        if (! $user->is_active) {
            return collect();
        }

        return Approval::with([
            'approvable' => function ($morphTo): void {
                $morphTo->morphWith([
                    Permohonan::class => ['unit', 'user'],
                    Ump::class => ['pencairan.permohonan.unit', 'pj'],
                ]);
            },
            'recordedBy',
            'expectedSigner',
        ])
            ->where('signature_status', 'pending_confirmation')
            ->orderBy('created_at')
            ->get()
            ->filter(fn (Approval $approval): bool => $this->canUserConfirmSignature($user, $approval))
            ->values();
    }

    /**
     * Ambil semua approval pending signature confirmation yang masih aktif untuk reminder terjadwal.
     *
     * @return Collection<int, Approval>
     */
    public function getAllActivePendingConfirmations(): Collection
    {
        return Approval::with([
            'approvable' => function ($morphTo): void {
                $morphTo->morphWith([
                    Permohonan::class => ['user'],
                    Ump::class => ['pencairan', 'pj'],
                ]);
            },
            'expectedSigner',
            'recordedBy',
        ])
            ->where('signature_status', 'pending_confirmation')
            ->whereNotNull('expected_signer_id')
            ->get()
            ->filter(fn (Approval $approval): bool => $this->isApprovalActiveForSignature($approval))
            ->values();
    }

    /**
     * Kirim notifikasi langsung atau pengingat harian kepada pejabat untuk konfirmasi TTD digital.
     */
    public function notifyExpectedSigner(Approval $approval, bool $isReminder = false): void
    {
        $approval->loadMissing(['expectedSigner', 'recordedBy', 'approvable']);
        $recipient = $approval->expectedSigner;
        if (! $recipient || ! $recipient->is_active) {
            return;
        }

        $approvable = $approval->approvable;
        if (! $approvable) {
            return;
        }

        $tahapLabel = $this->labelTahap($approval);
        $proxyName = $approval->recordedBy?->name ?? $approval->signer_name ?? 'Petugas TU';

        if ($approvable instanceof Permohonan) {
            $docNo = $approvable->no_pengajuan ?: 'DRAFT';
            $docTitle = $approvable->nama_kegiatan;
            $jenis = 'permohonan';
            $entityId = $approvable->id;
            $url = route('permohonan.detail', $entityId);
        } elseif ($approvable instanceof Ump) {
            $approvable->loadMissing('pencairan');
            $docNo = $approvable->pencairan?->no_ppd ?? "Laporan #{$approvable->id}";
            $docTitle = $approvable->tujuan ?: $docNo;
            $jenis = 'ump';
            $entityId = $approvable->id;
            $url = route('ump.detail', $entityId);
        } else {
            return;
        }

        $type = $isReminder ? 'reminder_tanda_tangan' : 'konfirmasi_tanda_tangan';
        $judul = $isReminder
            ? "Pengingat TTD Digital: {$docNo}"
            : "Perlu Tanda Tangan Digital: {$docNo}";

        $pesan = $approval->tahap === 'pemohon'
            ? "Permohonan {$docNo} ({$docTitle}) diajukan oleh {$proxyName} (TU) atas nama Anda. Mohon buka dokumen untuk konfirmasi & membubuhkan TTD digital untuk cetak PDF."
            : "Dokumen {$docNo} ({$docTitle}) telah disetujui via TU ({$proxyName}) pada tahap {$tahapLabel}. Mohon konfirmasi & bubuhkan tanda tangan digital Anda untuk kelengkapan PDF.";

        $dedupKey = $isReminder
            ? "remind_ttd_{$approval->id}_".now()->toDateString()
            : "ttd_confirm_{$jenis}_{$entityId}_{$approval->siklus}_{$approval->tahap}_{$recipient->id}";

        NotificationService::kirim(
            $recipient,
            $type,
            [
                'judul' => $judul,
                'pesan' => $pesan,
                'url' => $url,
                'jenis' => $jenis,
                'entity_id' => $entityId,
                'approval_id' => $approval->id,
                'tahap' => $approval->tahap,
            ],
            $dedupKey
        );
    }

    /**
     * Konversi berkas gambar terunggah ke storage privat lokal.
     */
    public function storeProfileImage(User $user, string $folder, string $tempPath, string $extension, ?string $oldPath): string
    {
        $filename = $user->id.'-'.bin2hex(random_bytes(8)).'.'.$extension;
        $relativePath = "profile/{$folder}/{$filename}";

        $contents = file_get_contents($tempPath);
        if ($contents === false || ! Storage::disk('local')->put($relativePath, $contents)) {
            throw new RuntimeException('Gagal menyimpan gambar profil.');
        }

        if (! empty($oldPath) && $oldPath !== $relativePath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $relativePath;
    }
}
