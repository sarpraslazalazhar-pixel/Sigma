<?php

namespace Tests\Feature;

use App\Livewire\Keuangan\VerifikasiKeuanganIndex;
use App\Livewire\Permohonan\PermohonanDetail;
use App\Livewire\Permohonan\PermohonanEdit;
use App\Models\AuditLog;
use App\Models\KodeAnggaran;
use App\Models\Permohonan;
use App\Models\PermohonanItem;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\PermohonanHistoryService;
use App\Services\PermohonanWorkflow;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PermohonanHistoryAndVerifikasiHallmarkTest extends TestCase
{
    use RefreshDatabase;

    protected User $staffTu;

    protected User $managerUser;

    protected User $kadivUser;

    protected User $managerKeuanganUser;

    protected Unit $unitKlm;

    protected KodeAnggaran $leafNode;

    protected SumberDana $sumberDanaInfak;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            MasterDataSeeder::class,
            UserSeeder::class,
        ]);

        $this->staffTu = User::where('username', 'subakti')->firstOrFail();
        $this->managerUser = User::where('username', 'deden.salim')->firstOrFail();
        $this->kadivUser = User::where('username', 'rahmatullah.sidik')->firstOrFail();
        $this->managerKeuanganUser = User::where('username', 'rochadi.kohar')->firstOrFail();

        $ta = TahunAnggaran::where('status', 'aktif')->firstOrFail();
        $this->unitKlm = Unit::where('kode', 'UNT-SEK-KLM')->firstOrFail();
        $this->sumberDanaInfak = SumberDana::where('butuh_asnaf', false)->firstOrFail();

        $root = KodeAnggaran::create([
            'tahun_anggaran_id' => $ta->id,
            'kode' => '91',
            'nama' => 'Root Riwayat Transparan',
            'depth' => 1,
            'plafon' => 100000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->leafNode = KodeAnggaran::create([
            'tahun_anggaran_id' => $ta->id,
            'parent_id' => $root->id,
            'kode' => '91.1',
            'nama' => 'Pos Operasional Transparan',
            'depth' => 2,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);
    }

    private function createDraftPermohonan(string $noPengajuan, string $kegiatan, int $nominal): Permohonan
    {
        $pmh = Permohonan::create([
            'no_pengajuan' => $noPengajuan,
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->managerUser->id,
            'pengusul_id' => $this->staffTu->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => $this->leafNode->nama,
            'nama_kegiatan' => $kegiatan,
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDanaInfak->id,
            'status' => 'draft',
            'total_diminta' => $nominal,
        ]);

        PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Konsumsi Rapat Koordinasi',
            'jumlah_diminta' => $nominal,
        ]);

        return $pmh;
    }

    public function test_revising_and_resubmitting_via_permohonan_edit_logs_diff_and_builds_chronological_history(): void
    {
        $workflow = new PermohonanWorkflow;
        $pmh = $this->createDraftPermohonan('PMH-HIST-001', 'Rapat Koordinasi Awal', 1500000);

        $workflow->submit($pmh, $this->staffTu);
        $workflow->requestRevision(
            $pmh->fresh(),
            $this->kadivUser,
            'Kurangi nominal konsumsi menjadi Rp 1.200.000 dan perjelas nama kegiatan'
        );

        Livewire::actingAs($this->staffTu)
            ->test(PermohonanEdit::class, ['id' => $pmh->id])
            ->set('nama_kegiatan', 'Rapat Koordinasi Tahunan Final')
            ->set('items.0.uraian', 'Konsumsi Rapat (Revisi)')
            ->set('items.0.jumlah_diminta', '1200000')
            ->call('submitNow')
            ->assertHasNoErrors();

        $revisedLog = AuditLog::where('entity_type', Permohonan::class)
            ->where('entity_id', $pmh->id)
            ->where('action', 'permohonan.revised')
            ->first();

        $this->assertNotNull($revisedLog);
        $this->assertSame(1500000, (int) ($revisedLog->before['total_diminta'] ?? 0));
        $this->assertSame(1200000, (int) ($revisedLog->after['total_diminta'] ?? 0));
        $this->assertNotEmpty($revisedLog->before['items_summary'] ?? []);
        $this->assertNotEmpty($revisedLog->after['items_summary'] ?? []);

        $history = (new PermohonanHistoryService)->forPermohonan($pmh->fresh());

        $this->assertSame(1, $history['revision_count']);
        $this->assertGreaterThanOrEqual(1, $history['edit_count']);
        $this->assertSame(
            'Kurangi nominal konsumsi menjadi Rp 1.200.000 dan perjelas nama kegiatan',
            $history['latest_revision_note']
        );

        $categories = array_column($history['events'], 'category');
        $revisionIdx = array_search('revision', $categories, true);
        $editIdx = array_search('edit', $categories, true);
        $this->assertIsInt($revisionIdx);
        $this->assertIsInt($editIdx);
        $this->assertGreaterThan($revisionIdx, $editIdx);

        $editEvent = $history['events'][$editIdx];
        $this->assertSame('Dokumen Direvisi oleh Pengaju', $editEvent['title']);

        $changeLabels = array_column($editEvent['changes'], 'label');
        $this->assertContains('Nominal Diajukan', $changeLabels);
        $this->assertContains('Nama Kegiatan', $changeLabels);
        $this->assertContains('Rincian Item', $changeLabels);

        $nominalDiff = collect($editEvent['changes'])->firstWhere('label', 'Nominal Diajukan');
        $this->assertSame('Rp 1.500.000', $nominalDiff['from']);
        $this->assertSame('Rp 1.200.000', $nominalDiff['to']);
    }

    public function test_verifikasi_keuangan_displays_inline_revision_callout_and_expandable_history(): void
    {
        $workflow = new PermohonanWorkflow;
        $pmh = $this->createDraftPermohonan('PMH-HIST-VK-001', 'Pelatihan Relawan Awal', 1800000);

        $workflow->submit($pmh, $this->staffTu);
        $workflow->approve($pmh->fresh(), $this->kadivUser);
        $workflow->requestRevision(
            $pmh->fresh(),
            $this->managerKeuanganUser,
            'Lampirkan rincian peserta dan sesuaikan nominal menjadi Rp 1.400.000'
        );

        Livewire::actingAs($this->staffTu)
            ->test(PermohonanEdit::class, ['id' => $pmh->id])
            ->set('nama_kegiatan', 'Pelatihan Relawan Revisi')
            ->set('items.0.jumlah_diminta', '1400000')
            ->call('submitNow')
            ->assertHasNoErrors();

        $workflow->approve($pmh->fresh(), $this->kadivUser);
        $pmh->refresh();

        $this->assertSame('diketahui_kadiv', $pmh->status);

        Livewire::actingAs($this->managerKeuanganUser)
            ->test(VerifikasiKeuanganIndex::class)
            ->assertSet('activeTab', 'permohonan')
            ->assertSee($pmh->no_pengajuan)
            ->assertSee('Pernah Direvisi (1x)')
            ->assertSee('Catatan revisi terakhir')
            ->assertSee('Lampirkan rincian peserta dan sesuaikan nominal menjadi Rp 1.400.000')
            ->assertSee('Riwayat (')
            ->call('toggleHistory', $pmh->id)
            ->assertSet('expandedHistoryId', $pmh->id)
            ->assertSee('Riwayat Permohonan & Jejak Revisi')
            ->assertSee('1 kali revisi')
            ->assertSee('Dokumen Direvisi oleh Pengaju')
            ->assertSee('Rp 1.800.000')
            ->assertSee('Rp 1.400.000')
            ->assertSee('Siklus 1')
            ->assertSee('Siklus 2')
            ->call('toggleHistory', $pmh->id)
            ->assertSet('expandedHistoryId', null);
    }

    public function test_verifikasi_keuangan_reset_queue_filters_clears_search_and_restores_defaults(): void
    {
        Livewire::actingAs($this->managerKeuanganUser)
            ->test(VerifikasiKeuanganIndex::class)
            ->set('search', 'KATA-KUNCI-TIDAK-DITEMUKAN-999')
            ->set('permohonanFilter', 'menunggu_tu')
            ->assertSee('Tidak ada Permohonan Dana yang cocok dengan filter atau pencarian.')
            ->assertSee('Tampilkan semua antrean')
            ->call('resetQueueFilters')
            ->assertSet('search', '')
            ->assertSet('permohonanFilter', 'semua');
    }

    public function test_permohonan_detail_displays_transparent_history_and_revision_badge(): void
    {
        $workflow = new PermohonanWorkflow;
        $pmh = $this->createDraftPermohonan('PMH-HIST-DET-001', 'Workshop Pengurus Awal', 1600000);

        $workflow->submit($pmh, $this->staffTu);
        $workflow->requestRevision($pmh->fresh(), $this->kadivUser, 'Perbaiki nominal akomodasi menjadi Rp 1.100.000');

        Livewire::actingAs($this->staffTu)
            ->test(PermohonanEdit::class, ['id' => $pmh->id])
            ->set('items.0.jumlah_diminta', '1100000')
            ->call('submitNow')
            ->assertHasNoErrors();

        Livewire::actingAs($this->managerUser)
            ->test(PermohonanDetail::class, ['id' => $pmh->id])
            ->assertSee('Pernah Direvisi (1x)')
            ->assertSee('Riwayat Permohonan & Jejak Revisi')
            ->assertSee('Perbaiki nominal akomodasi menjadi Rp 1.100.000')
            ->assertSee('Rp 1.600.000')
            ->assertSee('Rp 1.100.000')
            ->assertDontSee('Siap Dicek Ulang')
            ->assertDontSee('Verifikasi kelengkapan');
    }

    public function test_full_lifecycle_history_includes_provisional_final_approval_and_disbursement(): void
    {
        $workflow = new PermohonanWorkflow;
        $pmh = $this->createDraftPermohonan('PMH-HIST-LIFE-001', 'Bantuan Operasional Cabang', 2000000);

        $workflow->submit($pmh, $this->staffTu);
        $workflow->approve($pmh->fresh(), $this->kadivUser);

        $item = $pmh->items()->firstOrFail();

        $workflow->approve(
            $pmh->fresh(),
            $this->managerKeuanganUser,
            [
                'items' => [$item->id => 1800000],
                'catatan' => 'Nominal sementara disesuaikan ke Rp 1.800.000',
            ],
            false
        );

        $workflow->approve(
            $pmh->fresh(),
            $this->managerKeuanganUser,
            [
                'items' => [$item->id => 1750000],
                'catatan' => 'Disetujui final siap PPD',
            ],
            true
        );

        Storage::fake('local');

        $pencairan = $workflow->cairkan($pmh->fresh(), $this->managerKeuanganUser, [
            'no_ppd' => 'PPD-HIST-LIFE-001',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('bukti-tf.pdf', 100, 'application/pdf'),
        ]);

        $history = (new PermohonanHistoryService)->forPermohonan($pmh->fresh());
        $titles = array_column($history['events'], 'title');

        $provisionalIdx = array_search('Nominal Disetujui Sementara (Keuangan)', $titles, true);
        $finalIdx = array_search('Disetujui Final Keuangan', $titles, true);
        $cairIdx = array_search('Dana Dicairkan & PPD Diterbitkan', $titles, true);

        $this->assertIsInt($provisionalIdx);
        $this->assertIsInt($finalIdx);
        $this->assertIsInt($cairIdx);
        $this->assertLessThan($finalIdx, $provisionalIdx);
        $this->assertLessThan($cairIdx, $finalIdx);

        $cairChanges = collect($history['events'][$cairIdx]['changes']);
        $this->assertSame($pencairan->no_ppd, $cairChanges->firstWhere('label', 'Nomor PPD')['to'] ?? null);
    }
}
