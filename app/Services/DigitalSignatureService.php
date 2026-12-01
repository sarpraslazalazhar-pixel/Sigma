<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\Permohonan;
use App\Models\Ump;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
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
     * Tentukan aktor perwakilan yang mencatat persetujuan/pengajuan atas nama pejabat.
     */
    public function resolveProxyActor(Approval $approval): ?User
    {
        $approval->loadMissing(['recordedBy.leveling', 'approver.leveling']);

        return $approval->recordedBy ?? $approval->approver;
    }

    /**
     * Label ringkas peran perwakilan (TU, Admin, Keuangan, atau jabatan user).
     */
    public function resolveProxyRoleLabel(?User $actor): string
    {
        if ($actor === null) {
            return 'Perwakilan';
        }

        if ((bool) $actor->is_petugas_input) {
            return 'TU';
        }

        if ($actor->isAdmin()) {
            return 'Admin';
        }

        if ($actor->isKeuangan()) {
            return 'Keuangan';
        }

        $actor->loadMissing('leveling');

        return $actor->jabatan ?: ($actor->leveling?->nama ?? 'Perwakilan');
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
            $approval->loadMissing(['recordedBy.leveling', 'approver.leveling', 'expectedSigner.leveling']);

            if ($approval->signature_status === 'pending_confirmation') {
                $expected = $approval->expectedSigner ?? $fallbackUser;
                $proxyActor = $this->resolveProxyActor($approval);
                $proxyRole = $this->resolveProxyRoleLabel($proxyActor);
                $proxyName = $proxyActor?->name ?? $approval->signer_name;

                return [
                    'status' => 'pending_confirmation',
                    'image_uri' => null,
                    'badge_text' => 'Menunggu TTD Pejabat',
                    'sub_text' => "Via {$proxyRole}: {$proxyName}",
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
     * Cek apakah pejabat penanda tangan boleh menolak atau meminta perbaikan dari panel konfirmasi TTD.
     */
    public function canUserRejectOrReviseSignature(User $user, Approval $approval): bool
    {
        if (! $this->canUserConfirmSignature($user, $approval)) {
            return false;
        }

        $approvable = $approval->approvable;
        if ($approvable instanceof Permohonan) {
            return in_array($approvable->status, ['menunggu_tu', 'diajukan', 'menunggu_kadiv', 'diketahui_kadiv', 'disetujui_keuangan'], true)
                && ! $approvable->pencairan()->where('status', '!=', 'dibatalkan')->exists();
        }

        if ($approvable instanceof Ump) {
            return in_array($approvable->status, ['ttd_pj', 'ttd_manager_keuangan', 'ttd_kepala_keuangan'], true);
        }

        return false;
    }

    /**
     * Penjelasan jika penolakan/perbaikan dari panel konfirmasi TTD tidak diizinkan pada status saat ini.
     */
    public function getSignatureRejectionBlockedReason(Approval $approval): ?string
    {
        $approvable = $approval->approvable;
        if ($approvable instanceof Permohonan) {
            if ($approvable->status === 'dicairkan' || $approvable->pencairan()->where('status', '!=', 'dibatalkan')->exists()) {
                return 'Dana sudah dicairkan (PPD aktif). Pembatalan hanya dapat dilakukan setelah pencairan dibatalkan.';
            }

            if ($approvable->status === 'selesai') {
                return 'Permohonan sudah selesai dan realisasi tercatat, sehingga tidak dapat ditolak atau diminta perbaikan.';
            }
        }

        if ($approvable instanceof Ump && $approvable->status === 'selesai') {
            return 'Laporan UMP sudah selesai dan realisasi tercatat, sehingga tidak dapat diminta perbaikan atau dibatalkan.';
        }

        return null;
    }

    /**
     * Pejabat menolak atau meminta perbaikan dokumen melalui panel konfirmasi TTD digital.
     */
    public function rejectOrReviseFromSignature(Approval $approval, User $signer, string $decision, string $catatan): Model
    {
        $cleanNote = trim($catatan);
        if (mb_strlen($cleanNote) < 5) {
            throw new InvalidArgumentException('Catatan alasan minimal 5 karakter.');
        }

        return DB::transaction(function () use ($approval, $signer, $decision, $cleanNote): Model {
            $lockedApproval = Approval::with(['approvable', 'recordedBy', 'approver'])
                ->lockForUpdate()
                ->findOrFail($approval->id);

            if (! $this->canUserConfirmSignature($signer, $lockedApproval)) {
                throw new AuthorizationException('Anda tidak berwenang memproses konfirmasi tanda tangan pada tahap ini.');
            }

            $approvable = $lockedApproval->approvable;
            if (! $approvable) {
                throw new RuntimeException('Dokumen terkait tidak ditemukan.');
            }

            if ($approvable instanceof Permohonan) {
                $lockedDoc = Permohonan::with(['items', 'user', 'pengusul'])->lockForUpdate()->findOrFail($approvable->id);
                $lockedApproval->setRelation('approvable', $lockedDoc);

                if (! $this->canUserRejectOrReviseSignature($signer, $lockedApproval)) {
                    throw new RuntimeException($this->getSignatureRejectionBlockedReason($lockedApproval) ?? 'Dokumen tidak dapat ditolak atau diminta perbaikan pada status saat ini.');
                }

                if (! in_array($decision, ['perlu_perbaikan', 'tolak'], true)) {
                    throw new InvalidArgumentException('Keputusan konfirmasi tidak valid untuk Permohonan.');
                }

                $oldStatus = $lockedDoc->status;
                $siklus = (new PermohonanWorkflow)->getCurrentCycle($lockedDoc);
                $tahapAksi = $decision === 'tolak' ? 'penolakan' : 'revisi';
                $newStatus = $decision === 'tolak' ? 'ditolak' : 'perlu_perbaikan';
                $tahapLabel = $this->labelTahap($lockedApproval);
                $recordedNote = "Penolakan konfirmasi TTD tahap {$tahapLabel}: {$cleanNote}";

                $lockedDoc->status = $newStatus;
                $lockedDoc->persetujuan_sementara = null;
                $lockedDoc->atasan_id = null;
                if ($oldStatus === 'disetujui_keuangan') {
                    $lockedDoc->total_disetujui = null;
                    $lockedDoc->items()->update(['jumlah_disetujui' => null]);
                }
                $lockedDoc->save();

                $this->supersedePendingForDocument($lockedDoc, $siklus);

                $signer->loadMissing('leveling');
                Approval::updateOrCreate(
                    [
                        'approvable_type' => Permohonan::class,
                        'approvable_id' => $lockedDoc->id,
                        'siklus' => $siklus,
                        'tahap' => $tahapAksi,
                    ],
                    [
                        'keputusan' => $decision,
                        'approver_id' => $signer->id,
                        'signer_name' => $signer->name,
                        'signer_jabatan' => $signer->jabatan ?: ($signer->leveling?->nama ?? ucfirst($signer->role)),
                        'signed_at' => now(),
                        'recorded_by' => $signer->id,
                        'catatan' => $recordedNote,
                        'signature_status' => 'signed',
                        'expected_signer_id' => $signer->id,
                        'signature_confirmed_at' => now(),
                    ]
                );

                (new AuditLogger)->log(
                    "permohonan.signature_{$tahapAksi}",
                    $lockedDoc,
                    ['status' => $oldStatus],
                    [
                        'status' => $newStatus,
                        'approval_id' => $lockedApproval->id,
                        'tahap' => $lockedApproval->tahap,
                        'catatan' => $cleanNote,
                    ]
                );

                $recipients = collect([$lockedDoc->user, $lockedApproval->recordedBy, $lockedDoc->pengusul])
                    ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $u->id !== $signer->id)
                    ->unique('id')
                    ->values();

                $judul = $decision === 'tolak' ? 'Permohonan Dana Ditolak Pejabat' : 'Permohonan Dana Perlu Perbaikan';
                $statusText = $decision === 'tolak' ? 'ditolak' : 'diminta perbaikan';
                $docNo = $lockedDoc->no_pengajuan ?: "#{$lockedDoc->id}";

                foreach ($recipients as $recipient) {
                    NotificationService::kirim(
                        $recipient,
                        'dokumen_diputuskan',
                        [
                            'judul' => $judul,
                            'pesan' => "Permohonan dana {$docNo} {$statusText} oleh {$signer->name} saat konfirmasi TTD tahap {$tahapLabel}: {$cleanNote}",
                            'url' => route('permohonan.detail', $lockedDoc->id),
                            'jenis' => 'permohonan',
                            'entity_id' => $lockedDoc->id,
                            'keputusan' => $decision,
                        ],
                        "putusan_sig_{$lockedApproval->id}_{$tahapAksi}_{$recipient->id}"
                    );
                }

                return $lockedDoc->fresh();
            }

            if ($approvable instanceof Ump) {
                $lockedDoc = Ump::with(['pencairan', 'pj'])->lockForUpdate()->findOrFail($approvable->id);
                $lockedApproval->setRelation('approvable', $lockedDoc);

                if (! $this->canUserRejectOrReviseSignature($signer, $lockedApproval)) {
                    throw new RuntimeException($this->getSignatureRejectionBlockedReason($lockedApproval) ?? 'Laporan UMP tidak dapat diminta perbaikan atau dibatalkan pada status saat ini.');
                }

                if (! in_array($decision, ['perlu_perbaikan', 'batal'], true)) {
                    throw new InvalidArgumentException('Keputusan konfirmasi tidak valid untuk Laporan UMP.');
                }

                $oldStatus = $lockedDoc->status;
                $siklus = max(1, (int) $lockedDoc->approvals()->max('siklus'));
                $tahapAksi = $decision === 'batal' ? 'pembatalan' : 'revisi';
                $newStatus = $decision === 'batal' ? 'dibatalkan' : 'perlu_perbaikan';
                $tahapLabel = $this->labelTahap($lockedApproval);
                $recordedNote = "Penolakan konfirmasi TTD tahap {$tahapLabel}: {$cleanNote}";

                $lockedDoc->status = $newStatus;
                if ($decision === 'perlu_perbaikan') {
                    $lockedDoc->verifikasi_keuangan_at = null;
                    $lockedDoc->verifikasi_keuangan_oleh = null;
                    $lockedDoc->verifikasi_keuangan_catatan = null;
                }
                $lockedDoc->save();

                $this->supersedePendingForDocument($lockedDoc, $siklus);

                $signer->loadMissing('leveling');
                Approval::updateOrCreate(
                    [
                        'approvable_type' => Ump::class,
                        'approvable_id' => $lockedDoc->id,
                        'siklus' => $siklus,
                        'tahap' => $tahapAksi,
                    ],
                    [
                        'keputusan' => $decision,
                        'approver_id' => $signer->id,
                        'signer_name' => $signer->name,
                        'signer_jabatan' => $signer->jabatan ?: ($signer->leveling?->nama ?? ucfirst($signer->role)),
                        'signed_at' => now(),
                        'recorded_by' => $signer->id,
                        'catatan' => $recordedNote,
                        'signature_status' => 'signed',
                        'expected_signer_id' => $signer->id,
                        'signature_confirmed_at' => now(),
                    ]
                );

                (new AuditLogger)->log(
                    "ump.signature_{$tahapAksi}",
                    $lockedDoc,
                    ['status' => $oldStatus],
                    [
                        'status' => $newStatus,
                        'approval_id' => $lockedApproval->id,
                        'tahap' => $lockedApproval->tahap,
                        'catatan' => $cleanNote,
                    ]
                );

                $recipients = collect([$lockedDoc->pj, $lockedApproval->recordedBy])
                    ->filter(fn (?User $u): bool => $u !== null && $u->is_active && $u->id !== $signer->id)
                    ->unique('id')
                    ->values();

                $docNo = $lockedDoc->pencairan?->no_ppd ?? "Laporan #{$lockedDoc->id}";
                $judul = $decision === 'batal' ? 'Laporan UMP Dibatalkan Pejabat' : 'Laporan UMP Perlu Perbaikan';
                $statusText = $decision === 'batal' ? 'dibatalkan (void)' : 'diminta perbaikan';

                foreach ($recipients as $recipient) {
                    NotificationService::kirim(
                        $recipient,
                        'dokumen_diputuskan',
                        [
                            'judul' => $judul,
                            'no_ppd' => $lockedDoc->pencairan?->no_ppd,
                            'pesan' => "Laporan No. PPD {$docNo} {$statusText} oleh {$signer->name} saat konfirmasi TTD tahap {$tahapLabel}: {$cleanNote}",
                            'url' => route('ump.detail', $lockedDoc->id),
                            'jenis' => 'ump',
                            'entity_id' => $lockedDoc->id,
                            'keputusan' => $decision,
                        ],
                        "putusan_sig_{$lockedApproval->id}_{$tahapAksi}_{$recipient->id}"
                    );
                }

                return $lockedDoc->fresh();
            }

            throw new RuntimeException('Jenis dokumen tidak didukung.');
        });
    }

    /**
     * Pejabat menandatangani dan mengonfirmasi approval yang sebelumnya disetujui / diajukan oleh perwakilan.
     */
    public function confirmSignature(Approval $approval, User $signer): Approval
    {
        return DB::transaction(function () use ($approval, $signer): Approval {
            $locked = Approval::with(['approvable', 'expectedSigner', 'recordedBy'])
                ->lockForUpdate()
                ->findOrFail($approval->id);

            if (! $this->canUserConfirmSignature($signer, $locked)) {
                throw new RuntimeException('Anda tidak berwenang menandatangani konfirmasi pada tahap ini.');
            }

            if (! $signer->hasDigitalSignature()) {
                throw new RuntimeException('Anda wajib mengunggah gambar tanda tangan digital (354 x 236 px) di halaman Profil sebelum menandatangani dokumen.');
            }

            $recipientsBeforeSave = $this->resolveNotificationRecipients($locked);

            $signer->loadMissing('leveling');
            $before = $locked->toArray();

            $locked->approver_id = $signer->id;
            $locked->signer_name = $signer->name;
            $locked->signer_jabatan = $signer->jabatan ?: ($signer->leveling?->nama ?? ucfirst($signer->role));
            $locked->signature_status = 'signed';
            $locked->expected_signer_id = $signer->id;
            $locked->signature_confirmed_at = now();
            $locked->save();

            $confirmedTahaps = [$locked->tahap];
            $confirmedApprovalIds = [(int) $locked->id];

            // Jika pengajuan perwakilan untuk Kadiv menimbulkan 2 kotak milik pejabat yang sama (pemohon + kadiv), konfirmasi keduanya sekaligus.
            if ($locked->approvable_type === Permohonan::class && in_array($locked->tahap, ['pemohon', 'kadiv'], true)) {
                $pairedQuery = Approval::where('approvable_type', Permohonan::class)
                    ->where('approvable_id', $locked->approvable_id)
                    ->where('siklus', $locked->siklus)
                    ->where('id', '!=', $locked->id)
                    ->whereIn('tahap', ['pemohon', 'kadiv'])
                    ->where('signature_status', 'pending_confirmation')
                    ->where('expected_signer_id', $signer->id);

                $pairedRows = $pairedQuery->get();
                if ($pairedRows->isNotEmpty()) {
                    $confirmedTahaps = array_values(array_unique(array_merge($confirmedTahaps, $pairedRows->pluck('tahap')->all())));
                    $confirmedApprovalIds = array_values(array_unique(array_merge($confirmedApprovalIds, $pairedRows->pluck('id')->map(fn ($id): int => (int) $id)->all())));

                    $pairedQuery->update([
                        'approver_id' => $signer->id,
                        'signer_name' => $signer->name,
                        'signer_jabatan' => $locked->signer_jabatan,
                        'signature_status' => 'signed',
                        'signature_confirmed_at' => now(),
                    ]);
                }
            }

            $auditPrefix = $locked->approvable_type === Ump::class ? 'ump' : 'permohonan';
            (new AuditLogger)->log(
                "{$auditPrefix}.signature_confirmed",
                $locked->approvable ?? $locked,
                $before,
                $locked->fresh()->toArray()
            );

            $usersToClear = $recipientsBeforeSave->push($signer)->unique('id')->values();
            $this->markSignatureNotificationsRead($locked, $usersToClear, $confirmedTahaps, $confirmedApprovalIds);

            return $locked->fresh(['approver', 'expectedSigner', 'recordedBy']);
        });
    }

    /**
     * Tandai notifikasi konfirmasi TTD terkait sebagai terbaca setelah pejabat menandatangani.
     *
     * @param  Collection<int, User>|User  $users
     * @param  array<int, string>  $confirmedTahaps
     * @param  array<int, int>  $confirmedApprovalIds
     */
    protected function markSignatureNotificationsRead(
        Approval $approval,
        Collection|User $users,
        array $confirmedTahaps = [],
        array $confirmedApprovalIds = [],
    ): void {
        $userList = $users instanceof User ? collect([$users]) : $users;
        $userIds = $userList->pluck('id')->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();
        if ($userIds === []) {
            return;
        }

        $entityId = (int) $approval->approvable_id;
        $jenis = $approval->approvable_type === Ump::class ? 'ump' : 'permohonan';
        $tahapList = $confirmedTahaps !== [] ? $confirmedTahaps : [$approval->tahap];
        $approvalIdList = $confirmedApprovalIds !== [] ? $confirmedApprovalIds : [(int) $approval->id];

        $matchingIds = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $userIds)
            ->whereNull('read_at')
            ->whereIn('type', ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'])
            ->get()
            ->filter(function (object $notif) use ($entityId, $jenis, $tahapList, $approvalIdList): bool {
                $data = json_decode((string) $notif->data, true);
                if (! is_array($data)) {
                    return false;
                }

                if (in_array((int) ($data['approval_id'] ?? 0), $approvalIdList, true)) {
                    return true;
                }

                return (int) ($data['entity_id'] ?? 0) === $entityId
                    && ($data['jenis'] ?? '') === $jenis
                    && in_array((string) ($data['tahap'] ?? ''), $tahapList, true);
            })
            ->pluck('id')
            ->all();

        if ($matchingIds !== []) {
            DB::table('notifications')
                ->whereIn('id', $matchingIds)
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Tandai seluruh notifikasi konfirmasi TTD pada dokumen tertentu sebagai terbaca (mis. saat superseded).
     */
    protected function markSignatureNotificationsReadForDocument(Model $approvable): void
    {
        $entityId = (int) $approvable->getKey();
        $jenis = $approvable instanceof Ump ? 'ump' : 'permohonan';

        $matchingIds = DB::table('notifications')
            ->whereNull('read_at')
            ->whereIn('type', ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'])
            ->get()
            ->filter(function (object $notif) use ($entityId, $jenis): bool {
                $data = json_decode((string) $notif->data, true);

                return is_array($data)
                    && (int) ($data['entity_id'] ?? 0) === $entityId
                    && ($data['jenis'] ?? '') === $jenis;
            })
            ->pluck('id')
            ->all();

        if ($matchingIds !== []) {
            DB::table('notifications')
                ->whereIn('id', $matchingIds)
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Tandai approval tertunda di siklus tersebut sebagai superseded saat dokumen direvisi/ditolak/void.
     */
    public function supersedePendingForDocument(Model $approvable, int $siklus): void
    {
        $updated = Approval::where('approvable_type', get_class($approvable))
            ->where('approvable_id', $approvable->getKey())
            ->where('siklus', $siklus)
            ->where('signature_status', 'pending_confirmation')
            ->update(['signature_status' => 'superseded']);

        if ($updated > 0) {
            $this->markSignatureNotificationsReadForDocument($approvable);
        }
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
            'recordedBy.leveling',
            'approver.leveling',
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
            'recordedBy.leveling',
            'approver.leveling',
        ])
            ->where('signature_status', 'pending_confirmation')
            ->whereNotNull('expected_signer_id')
            ->get()
            ->filter(fn (Approval $approval): bool => $this->isApprovalActiveForSignature($approval))
            ->values();
    }

    /**
     * Kumpulkan seluruh pejabat aktif yang berwenang mengonfirmasi & menerima notifikasi TTD tahap ini.
     *
     * @return Collection<int, User>
     */
    public function resolveNotificationRecipients(Approval $approval): Collection
    {
        $approval->loadMissing(['expectedSigner.leveling', 'approvable']);

        $candidates = collect();
        if ($approval->expectedSigner !== null) {
            $candidates->push($approval->expectedSigner);
        }

        if ($approval->approvable_type === Permohonan::class && $approval->tahap === 'keuangan') {
            $candidates = $candidates->merge(
                User::with('leveling')
                    ->where('is_active', true)
                    ->where('role', 'keuangan')
                    ->whereHas('leveling', fn ($q) => $q->where('urutan', '>=', 3))
                    ->orderBy('id')
                    ->get()
            );
        } elseif ($approval->approvable_type === Ump::class && $approval->tahap === 'ttd_manager_keuangan') {
            $candidates = $candidates->merge(
                User::with('leveling')
                    ->where('is_active', true)
                    ->where('role', 'keuangan')
                    ->whereHas('leveling', fn ($q) => $q->where('urutan', 2))
                    ->orderBy('id')
                    ->get()
            );
        } elseif ($approval->approvable_type === Ump::class && $approval->tahap === 'ttd_kepala_keuangan') {
            $candidates = $candidates->merge(
                User::with('leveling')
                    ->where('is_active', true)
                    ->where('role', 'keuangan')
                    ->whereHas('leveling', fn ($q) => $q->where('urutan', '>=', 3))
                    ->orderBy('id')
                    ->get()
            );
        }

        return $candidates
            ->filter(fn (?User $u): bool => $u !== null && $u->is_active)
            ->unique('id')
            ->filter(fn (User $u): bool => $this->canUserConfirmSignature($u, $approval))
            ->values();
    }

    /**
     * Kirim notifikasi langsung atau pengingat harian kepada pejabat untuk konfirmasi TTD digital.
     */
    public function notifyExpectedSigner(Approval $approval, bool $isReminder = false): void
    {
        $approval->loadMissing(['expectedSigner', 'recordedBy.leveling', 'approver.leveling', 'approvable']);
        $recipients = $this->resolveNotificationRecipients($approval);
        if ($recipients->isEmpty()) {
            return;
        }

        $approvable = $approval->approvable;
        if (! $approvable) {
            return;
        }

        $tahapLabel = $this->labelTahap($approval);
        $proxyActor = $this->resolveProxyActor($approval);
        $proxyRole = $this->resolveProxyRoleLabel($proxyActor);
        $proxyName = $proxyActor?->name ?? $approval->signer_name ?? $proxyRole;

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
            ? "Permohonan {$docNo} ({$docTitle}) diajukan oleh {$proxyName} ({$proxyRole}) atas nama Anda. Buka dokumen untuk menyetujui dan membubuhkan tanda tangan digital, atau ajukan perbaikan jika belum sesuai."
            : "Dokumen {$docNo} ({$docTitle}) disetujui sementara oleh {$proxyName} ({$proxyRole}) pada tahap {$tahapLabel}. Buka dokumen untuk menyetujui dan membubuhkan tanda tangan digital, atau ajukan perbaikan atau penolakan jika belum sesuai.";

        foreach ($recipients as $recipient) {
            $dedupKey = $isReminder
                ? "remind_ttd_{$approval->id}_{$recipient->id}_".now()->toDateString()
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
