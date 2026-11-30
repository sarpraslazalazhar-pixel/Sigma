<?php

namespace App\Console\Commands;

use App\Models\Permohonan;
use App\Models\Setting;
use App\Models\User;
use App\Services\DigitalSignatureService;
use App\Services\NotificationService;
use App\Services\PermohonanWorkflow;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PermohonanRemind extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permohonan:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi pengingat untuk permohonan dana tertunda dan konfirmasi tanda tangan digital.';

    public function handle(): int
    {
        $pengingatHariRaw = Setting::get('permohonan.pengingat_hari');
        $count = 0;

        if ($pengingatHariRaw === null || (int) $pengingatHariRaw === 0) {
            $this->info('Fitur pengingat permohonan tertunda nonaktif (permohonan.pengingat_hari kosong atau 0).');
        } else {
            $pengingatHari = (int) $pengingatHariRaw;
            $today = Carbon::today();
            $workflow = new PermohonanWorkflow;

            $permohonans = Permohonan::with(['user.leveling', 'atasan', 'unit.parent'])
                ->whereIn('status', ['menunggu_tu', 'diajukan', 'menunggu_kadiv', 'diketahui_kadiv', 'disetujui_keuangan'])
                ->get();
            foreach ($permohonans as $permohonan) {
                $updatedAt = $permohonan->updated_at ?? $permohonan->created_at ?? $today;
                $startOfDay = $updatedAt->copy()->startOfDay();

                $hariIdle = $today->isBefore($startOfDay) ? 0 : (int) $startOfDay->diffInDays($today);

                if ($hariIdle < $pengingatHari) {
                    continue;
                }

                $chain = $workflow->resolveApprovalChainForPermohonan($permohonan);
                $labelTahap = match ($permohonan->status) {
                    'menunggu_tu' => 'Penetapan Pos Anggaran TU',
                    'diajukan' => 'Pemeriksaan '.($chain['step1']['label'] ?? 'Atasan'),
                    'menunggu_kadiv' => 'Pemeriksaan '.($chain['step2']['label'] ?? 'Kepala Divisi'),
                    'diketahui_kadiv' => 'Persetujuan '.($chain['final_step']['label'] ?? 'Keuangan'),
                    'disetujui_keuangan' => 'Pencairan Dana',
                    default => $permohonan->status,
                };

                $recipients = collect();
                if ($permohonan->status === 'menunggu_tu') {
                    $recipients = User::where('is_active', true)
                        ->where(function ($q) {
                            $q->where('is_petugas_input', true)
                                ->orWhere('role', 'admin');
                        })
                        ->get();
                } elseif ($permohonan->status === 'diajukan') {
                    $approver = $permohonan->atasan ?? ($chain['step1']['approver'] ?? null);

                    if ($approver && $approver->is_active) {
                        $recipients->push($approver);
                    }
                } elseif ($permohonan->status === 'menunggu_kadiv') {
                    $approver = $chain['step2']['approver'] ?? $workflow->getKadivDivisi($permohonan);

                    if ($approver && $approver->is_active) {
                        $recipients->push($approver);
                    }
                } elseif ($permohonan->status === 'diketahui_kadiv') {
                    $keuanganUsers = User::where('is_active', true)
                        ->where(function ($q) {
                            $q->where('role', 'keuangan')
                                ->orWhere('role', 'admin');
                        })
                        ->get()
                        ->reject(fn (User $keuUser) => $workflow->isSelfOrPengusul($keuUser, $permohonan));

                    foreach ($keuanganUsers as $keuUser) {
                        $recipients->push($keuUser);
                    }
                } else {
                    $keuanganUsers = User::where('is_active', true)
                        ->where(function ($q) {
                            $q->where('role', 'keuangan')
                                ->orWhere('role', 'admin');
                        })
                        ->get();

                    $recipients = $keuanganUsers;
                }

                if ($recipients->isEmpty()) {
                    continue;
                }

                $dedupKey = "pengingat_permohonan_{$permohonan->id}_{$permohonan->status}";
                $payload = [
                    'judul' => "Permohonan Dana Tertunda {$hariIdle} Hari",
                    'pesan' => "Permohonan {$permohonan->no_pengajuan} dari {$permohonan->user?->name} sudah {$hariIdle} hari menunggu tindakan di tahap {$labelTahap}.",
                    'url' => route('permohonan.detail', $permohonan->id),
                    'jenis' => 'permohonan',
                    'entity_id' => $permohonan->id,
                ];

                foreach ($recipients as $recipient) {
                    NotificationService::kirim(
                        $recipient,
                        'permohonan_tertunda',
                        $payload,
                        $dedupKey
                    );
                    $count++;
                }
            }
        }

        $signatureService = new DigitalSignatureService;
        $sigReminderCount = 0;
        foreach ($signatureService->getAllActivePendingConfirmations() as $pendingApproval) {
            $signatureService->notifyExpectedSigner($pendingApproval, isReminder: true);
            $sigReminderCount++;
        }

        $this->info("Pengingat permohonan selesai diproses. Notifikasi terkirim/terverifikasi: {$count}. Pengingat TTD digital: {$sigReminderCount}.");

        return Command::SUCCESS;
    }
}
