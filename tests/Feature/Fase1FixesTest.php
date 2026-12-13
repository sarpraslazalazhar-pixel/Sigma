<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Pencairan\PencairanIndex;
use App\Livewire\Ump\UmpDetail;
use App\Livewire\Ump\UmpIndex;
use App\Models\KodeAnggaran;
use App\Models\Permohonan;
use App\Models\PermohonanItem;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Ump;
use App\Models\Unit;
use App\Models\User;
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Fase1FixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $staffUser;

    protected User $supervisorUser;

    protected User $managerUser;

    protected User $kadivUser;

    protected User $financeUser;

    protected User $fundraisingUser;

    protected TahunAnggaran $ta;

    protected Unit $unitKlm;

    protected KodeAnggaran $leafNode;

    protected SumberDana $sumberDana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            MasterDataSeeder::class,
            UserSeeder::class,
        ]);

        $this->staffUser = User::where('username', 'subakti')->firstOrFail();
        $this->supervisorUser = User::where('username', 'anas.priyogi')->firstOrFail();
        $this->managerUser = User::where('username', 'deden.salim')->firstOrFail();
        $this->kadivUser = User::where('username', 'rahmatullah.sidik')->firstOrFail();
        $this->financeUser = User::where('username', 'direktur.keuangan')->firstOrFail();
        $this->fundraisingUser = User::where('username', 'manager.fundraising.int')->firstOrFail();

        $this->ta = TahunAnggaran::where('status', 'aktif')->firstOrFail();
        $this->unitKlm = Unit::where('kode', 'UNT-SEK-KLM')->firstOrFail();
        $this->sumberDana = SumberDana::firstOrFail();

        $root = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'kode' => '9',
            'nama' => 'Operasional Pengujian',
            'depth' => 1,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->leafNode = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'parent_id' => $root->id,
            'kode' => '9.1',
            'nama' => 'Sub Operasional',
            'depth' => 2,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);
    }

    private function createSubmittedPermohonan(
        ?User $pemohon = null,
        ?User $pengusul = null,
        int $amount = 2000000,
        string $noSuffix = '001'
    ): Permohonan {
        $pemohon ??= $this->supervisorUser;
        $pengusul ??= $pemohon;

        $permohonan = Permohonan::create([
            'no_pengajuan' => "KLM-PMH-2026-9{$noSuffix}",
            'unit_id' => $this->unitKlm->id,
            'user_id' => $pemohon->id,
            'pengusul_id' => $pengusul->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => $this->leafNode->nama,
            'nama_kegiatan' => "Kegiatan Uji {$noSuffix}",
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
            'total_diminta' => $amount,
        ]);

        PermohonanItem::create([
            'permohonan_id' => $permohonan->id,
            'uraian' => 'Item Operasional',
            'jumlah_diminta' => $amount,
        ]);

        return (new PermohonanWorkflow)->submit($permohonan);
    }

    private function createDisbursedUmp(string $noPpd = 'PPD-FIX-001', ?int $pjId = null, int $amount = 2000000): Ump
    {
        Storage::fake('local');

        $permohonan = $this->createSubmittedPermohonan(
            pemohon: $this->supervisorUser,
            pengusul: $this->staffUser,
            amount: $amount,
            noSuffix: substr($noPpd, -3)
        );

        $workflow = new PermohonanWorkflow;
        $workflow->approve($permohonan, $this->managerUser);
        $workflow->approve($permohonan, $this->kadivUser);
        $workflow->approve($permohonan, $this->financeUser);

        $payload = [
            'no_ppd' => $noPpd,
            'tgl_cair' => now()->toDateString(),
            'bukti_transfer' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ];
        if ($pjId !== null) {
            $payload['pj_id'] = $pjId;
        }

        $pencairan = $workflow->cairkan($permohonan, $this->financeUser, $payload);

        return $pencairan->ump->fresh();
    }

    public function test_artisan_runner_is_disabled_by_default(): void
    {
        $this->actingAs($this->financeUser)
            ->get('/artisan-runner?key=sigma123&cmd=migrate')
            ->assertNotFound();
    }

    public function test_ump_detail_denies_cross_division_user_and_allows_authorized_users(): void
    {
        $ump = $this->createDisbursedUmp('PPD-SEC-101');

        $this->actingAs($this->fundraisingUser)
            ->get(route('ump.detail', $ump->id))
            ->assertForbidden();

        Livewire::actingAs($this->fundraisingUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->assertForbidden();

        $this->actingAs($this->supervisorUser)
            ->get(route('ump.detail', $ump->id))
            ->assertOk();

        $this->actingAs($this->staffUser)
            ->get(route('ump.detail', $ump->id))
            ->assertOk();

        $this->actingAs($this->financeUser)
            ->get(route('ump.detail', $ump->id))
            ->assertOk();
    }

    public function test_ump_index_allows_petugas_input_and_excludes_void_from_metrics(): void
    {
        $activeUmp = $this->createDisbursedUmp('PPD-MET-201', amount: 1200000);
        $voidUmp = $this->createDisbursedUmp('PPD-MET-202', amount: 1800000);

        $voidUmp->update(['status' => 'dibatalkan']);

        Livewire::actingAs($this->staffUser)
            ->test(UmpIndex::class)
            ->assertSee('PPD-MET-201')
            ->assertSee('Akumulasi realisasi penggunaan')
            ->assertViewHas('metrics', function (array $metrics) use ($activeUmp): bool {
                return $metrics['berjalan'] === 1
                    && $metrics['diterima'] === (int) $activeUmp->jumlah_total
                    && $metrics['realisasi'] === 0
                    && $metrics['saldo'] === (int) $activeUmp->saldo;
            });
    }

    public function test_permohonan_revision_and_rejection_notify_requester_and_pengusul(): void
    {
        $workflow = new PermohonanWorkflow;

        $pmhRev = $this->createSubmittedPermohonan($this->supervisorUser, $this->staffUser, 1500000, '301');
        $workflow->requestRevision($pmhRev, $this->managerUser, 'Lengkapi rincian volume.');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->supervisorUser->id,
            'type' => 'dokumen_diputuskan',
            'dedup_key' => "putusan_permohonan_{$pmhRev->id}_perlu_perbaikan_1",
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->staffUser->id,
            'type' => 'dokumen_diputuskan',
            'dedup_key' => "putusan_permohonan_{$pmhRev->id}_perlu_perbaikan_1",
        ]);

        $pmhRej = $this->createSubmittedPermohonan($this->supervisorUser, $this->staffUser, 1500000, '302');
        $workflow->reject($pmhRej, $this->managerUser, 'Tidak sesuai program divisi.');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->supervisorUser->id,
            'type' => 'dokumen_diputuskan',
            'dedup_key' => "putusan_permohonan_{$pmhRej->id}_ditolak_1",
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->staffUser->id,
            'type' => 'dokumen_diputuskan',
            'dedup_key' => "putusan_permohonan_{$pmhRej->id}_ditolak_1",
        ]);
    }

    public function test_cairkan_notifies_assigned_pj_when_different_from_requester(): void
    {
        $ump = $this->createDisbursedUmp('PPD-PJ-401', pjId: $this->managerUser->id);

        $this->assertSame($this->managerUser->id, $ump->pj_id);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->managerUser->id,
            'type' => 'dokumen_menunggu_tindakan',
            'dedup_key' => "ump_pj_{$ump->id}_{$this->managerUser->id}",
        ]);
    }

    public function test_ump_submit_skips_inactive_kadiv_and_approve_uses_human_readable_stage_label(): void
    {
        $ump = $this->createDisbursedUmp('PPD-UMP-501', pjId: $this->managerUser->id);
        $umpWorkflow = new UmpWorkflow;

        $umpWorkflow->saveItems($ump, [
            [
                'tgl' => now()->toDateString(),
                'rincian' => 'Pembelian ATK',
                'no_bukti' => 'NOTA-501',
                'jumlah' => 1000000,
            ],
        ]);

        // Nonaktifkan Kadiv divisi untuk memastikan fallback hanya ke Kadiv aktif
        $this->kadivUser->update(['is_active' => false]);

        $ump = $umpWorkflow->submitByPj($ump->fresh(), $this->managerUser);

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $this->kadivUser->id,
            'dedup_key' => "tunggu_ump_{$ump->id}_ttd_kadiv_1",
        ]);

        $activeKadivNotif = DB::table('notifications')
            ->where('dedup_key', "tunggu_ump_{$ump->id}_ttd_kadiv_1")
            ->first();
        $this->assertNotNull($activeKadivNotif);

        // Aktifkan kembali Kadiv agar bisa menyetujui tahap 1
        $this->kadivUser->update(['is_active' => true]);
        $umpWorkflow->approve($ump->fresh(), $this->kadivUser->fresh());

        $notif = DB::table('notifications')
            ->where('notifiable_id', $this->managerUser->id)
            ->where('dedup_key', "putusan_ump_{$ump->id}_ttd_manager_keuangan_1")
            ->first();

        $this->assertNotNull($notif);
        $payload = json_decode($notif->data, true);
        $this->assertStringContainsString('Diperiksa Oleh (Kadiv/Manager)', $payload['pesan']);
        $this->assertStringNotContainsString('ttd_kadiv', $payload['pesan']);
    }

    public function test_pencairan_index_filters_real_ump_statuses_and_shows_readable_labels(): void
    {
        $ump = $this->createDisbursedUmp('PPD-FLT-601', pjId: $this->supervisorUser->id);
        $ump->update(['status' => 'ttd_pj']);

        Livewire::actingAs($this->financeUser)
            ->test(PencairanIndex::class)
            ->set('umpStatusFilter', 'ttd_pj')
            ->assertSee('PPD-FLT-601')
            ->assertSee('Menunggu Diperiksa')
            ->assertDontSee('Ttd pj');
    }

    public function test_ump_remind_includes_judul_and_formatted_date(): void
    {
        $ump = $this->createDisbursedUmp('PPD-REM-701', pjId: $this->supervisorUser->id);
        $jatuhTempo = Carbon::today()->addDays(2);
        $ump->update(['jatuh_tempo' => $jatuhTempo->toDateString()]);

        $this->artisan('ump:remind')->assertSuccessful();

        $notif = DB::table('notifications')
            ->where('notifiable_id', $this->supervisorUser->id)
            ->where('dedup_key', "ump_tenggat_{$ump->id}_mendekati")
            ->first();

        $this->assertNotNull($notif);
        $payload = json_decode($notif->data, true);
        $this->assertSame('Laporan Mendekati Jatuh Tempo', $payload['judul']);
        $this->assertStringContainsString($jatuhTempo->format('d/m/Y'), $payload['pesan']);
    }

    public function test_dashboard_renders_corrected_greeting_and_dana_terikat_label(): void
    {
        Livewire::actingAs($this->staffUser)
            ->test(Dashboard::class)
            ->assertSee("Assalamu'alaikum", false)
            ->assertDontSee("Assalamua'alaikum", false)
            ->assertSee('Dana Terikat');
    }
}
