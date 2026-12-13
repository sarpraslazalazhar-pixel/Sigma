<?php

namespace Tests\Feature;

use App\Livewire\Components\NotificationBell;
use App\Livewire\Dashboard;
use App\Livewire\Keuangan\VerifikasiKeuanganIndex;
use App\Livewire\Permohonan\PermohonanCreate;
use App\Livewire\Permohonan\PermohonanDetail;
use App\Livewire\Profile\ProfileIndex;
use App\Livewire\Ump\UmpDetail;
use App\Models\KodeAnggaran;
use App\Models\Permohonan;
use App\Models\PermohonanItem;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class Fase2And3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $staffUser;

    protected User $supervisorUser;

    protected User $managerUser;

    protected User $kadivUser;

    protected User $financeUser;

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

        $this->ta = TahunAnggaran::where('status', 'aktif')->firstOrFail();
        $this->unitKlm = Unit::where('kode', 'UNT-SEK-KLM')->firstOrFail();
        $this->sumberDana = SumberDana::where('butuh_asnaf', false)->firstOrFail();

        $root = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'kode' => '7',
            'nama' => 'Program Operasional',
            'depth' => 1,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->leafNode = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'parent_id' => $root->id,
            'kode' => '7.1',
            'nama' => 'Sub Operasional Uji',
            'depth' => 2,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);
    }

    public function test_non_tu_can_submit_optional_program_suggestion_visible_to_tu(): void
    {
        Livewire::actingAs($this->supervisorUser)
            ->test(PermohonanCreate::class)
            ->set('program', 'Pos ATK & Operasional Sekretariat')
            ->set('nama_kegiatan', 'Pengadaan Kertas A4')
            ->set('tgl_mulai', now()->toDateString())
            ->set('sumber_dana_id', $this->sumberDana->id)
            ->set('items.0.uraian', 'Kertas A4 10 rim')
            ->set('items.0.jumlah_diminta', 650000)
            ->call('submitNow')
            ->assertHasNoErrors();

        $pmh = Permohonan::where('nama_kegiatan', 'Pengadaan Kertas A4')->firstOrFail();
        $this->assertSame('menunggu_tu', $pmh->status);
        $this->assertSame('Pos ATK & Operasional Sekretariat', $pmh->program);

        Livewire::actingAs($this->staffUser)
            ->test(PermohonanDetail::class, ['id' => $pmh->id])
            ->assertSee('Saran Pos / Program dari Pengaju:')
            ->assertSee('Pos ATK & Operasional Sekretariat');
    }

    public function test_pending_signature_soft_warning_appears_before_disbursement(): void
    {
        $pmh = Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-7701',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => $this->leafNode->nama,
            'nama_kegiatan' => 'Uji Peringatan TTD',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
            'total_diminta' => 1000000,
        ]);

        PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Perlengkapan Rapat',
            'jumlah_diminta' => 1000000,
        ]);

        $workflow = new PermohonanWorkflow;
        $pmh = $workflow->submit($pmh);
        $workflow->approve($pmh, $this->managerUser);
        $workflow->approve($pmh, $this->kadivUser);
        $pmh = $workflow->approve($pmh, $this->financeUser);

        $approval = $pmh->approvals()->firstOrFail();
        $approval->update([
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->managerUser->id,
        ]);

        Livewire::actingAs($this->financeUser)
            ->test(PermohonanDetail::class, ['id' => $pmh->id])
            ->assertSee('Peringatan TTD Digital Tertunda:')
            ->assertSee($this->managerUser->name)
            ->call('openCairkanModal')
            ->assertSee('Catatan TTD Digital Tertunda:');
    }

    public function test_dashboard_displays_action_first_quick_tasks_and_create_cta(): void
    {
        Livewire::actingAs($this->staffUser)
            ->test(Dashboard::class)
            ->assertSee('Ajukan Permohonan')
            ->assertSee('Antrean Permohonan')
            ->assertSee('Antrean Keuangan')
            ->assertSee('Laporan (UMP)')
            ->assertSee('Konfirmasi TTD')
            ->assertSee('Antrean Persetujuan Saya');
    }

    public function test_ump_detail_renders_top_pipeline_and_sticky_action_bar_while_editable(): void
    {
        Storage::fake('local');

        $pmh = Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-7702',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => $this->leafNode->nama,
            'nama_kegiatan' => 'Uji Stepper UMP',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
            'total_diminta' => 1000000,
        ]);

        PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Konsumsi',
            'jumlah_diminta' => 1000000,
        ]);

        $workflow = new PermohonanWorkflow;
        $pmh = $workflow->submit($pmh);
        $workflow->approve($pmh, $this->managerUser);
        $workflow->approve($pmh, $this->kadivUser);
        $workflow->approve($pmh, $this->financeUser);
        $pencairan = $workflow->cairkan($pmh, $this->financeUser, [
            'no_ppd' => 'PPD-UX-702',
            'tgl_cair' => now()->toDateString(),
            'bukti_transfer' => UploadedFile::fake()->create('tf.pdf', 40, 'application/pdf'),
        ]);

        $ump = $pencairan->ump;

        Livewire::actingAs($this->managerUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->assertSeeInOrder(['TTD PJ', 'Diperiksa Oleh', 'Verifikasi Keuangan', 'TTD Mgr Keuangan', 'TTD Kepala Keu', 'Selesai'])
            ->assertSee('Simpan Draft')
            ->assertSee('Ajukan / Tanda Tangan PJ');

        $umpWorkflow = new UmpWorkflow;
        $umpWorkflow->saveItems($ump, [
            [
                'tgl' => now()->toDateString(),
                'rincian' => 'Snack',
                'no_bukti' => 'NOTA-702',
                'jumlah' => 900000,
            ],
        ]);
        $ump = $umpWorkflow->submitByPj($ump->fresh(), $this->managerUser);
        $ump = $umpWorkflow->approve($ump->fresh(), $this->kadivUser);

        Livewire::actingAs($this->financeUser)
            ->test(VerifikasiKeuanganIndex::class, ['activeTab' => 'laporan', 'focusId' => $ump->id])
            ->assertSee('PPD-UX-702');
    }

    public function test_profile_save_drawn_signature_validates_and_persists_354x236_png(): void
    {
        Storage::fake('local');

        $invalidFile = UploadedFile::fake()->image('bad.png', 200, 100);
        $invalidDataUrl = 'data:image/png;base64,'.base64_encode((string) file_get_contents($invalidFile->getRealPath()));

        Livewire::actingAs($this->managerUser)
            ->test(ProfileIndex::class)
            ->call('saveDrawnSignature', $invalidDataUrl)
            ->assertHasErrors('signatureUpload');

        $this->assertNull($this->managerUser->fresh()->signature_path);

        $validFile = UploadedFile::fake()->image('sig.png', 354, 236);
        $validDataUrl = 'data:image/png;base64,'.base64_encode((string) file_get_contents($validFile->getRealPath()));

        Livewire::actingAs($this->managerUser)
            ->test(ProfileIndex::class)
            ->call('saveDrawnSignature', $validDataUrl)
            ->assertHasNoErrors()
            ->assertDispatched('notify')
            ->assertDispatched('profile-updated');

        $savedPath = $this->managerUser->fresh()->signature_path;
        $this->assertNotNull($savedPath);
        Storage::disk('local')->assertExists($savedPath);
    }

    public function test_notification_bell_can_filter_unread_notifications(): void
    {
        NotificationService::kirim(
            $this->staffUser,
            'dokumen_diputuskan',
            ['judul' => 'Notif Belum Dibaca', 'pesan' => 'Pesan 1', 'url' => '/'],
            'bell_unread_test_1'
        );

        NotificationService::kirim(
            $this->staffUser,
            'dokumen_diputuskan',
            ['judul' => 'Notif Sudah Dibaca', 'pesan' => 'Pesan 2', 'url' => '/'],
            'bell_read_test_2'
        );

        $this->staffUser->notifications()->where('dedup_key', 'bell_read_test_2')->update(['read_at' => now()]);

        Livewire::actingAs($this->staffUser)
            ->test(NotificationBell::class)
            ->call('toggleDropdown')
            ->assertSee('Notif Belum Dibaca')
            ->assertSee('Notif Sudah Dibaca')
            ->call('setOnlyUnread', true)
            ->assertSee('Notif Belum Dibaca')
            ->assertDontSee('Notif Sudah Dibaca');
    }
}
