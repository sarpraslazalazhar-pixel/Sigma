<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Permohonan\PermohonanDetail;
use App\Livewire\Permohonan\PermohonanEdit;
use App\Livewire\Profile\ProfileIndex;
use App\Livewire\Ump\UmpDetail;
use App\Models\Approval;
use App\Models\Asnaf;
use App\Models\KodeAnggaran;
use App\Models\Pencairan;
use App\Models\Permohonan;
use App\Models\PermohonanItem;
use App\Models\Setting;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Ump;
use App\Models\Unit;
use App\Models\User;
use App\Services\DigitalSignatureService;
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use App\Services\VerifikasiKeuangan;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ProfileAndDigitalSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAnggaran $ta;

    protected KodeAnggaran $leafNode;

    protected SumberDana $sumberDana;

    protected Unit $unitKlm;

    protected User $staffTu;

    protected User $supervisorUser;

    protected User $managerUser;

    protected User $kadivUser;

    protected User $financeUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed([MasterDataSeeder::class, UserSeeder::class]);

        $this->ta = TahunAnggaran::where('status', 'aktif')->firstOrFail();

        $root = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'kode' => '8',
            'nama' => 'Root Dakwah & Operasional',
            'depth' => 1,
            'plafon' => 100000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->leafNode = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'parent_id' => $root->id,
            'kode' => '8.1',
            'nama' => 'Bantuan Dakwah & Operasional',
            'depth' => 2,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->sumberDana = SumberDana::firstOrFail();
        $this->staffTu = User::where('username', 'subakti')->firstOrFail();
        $this->supervisorUser = User::where('username', 'anas.priyogi')->firstOrFail();
        $this->managerUser = User::where('username', 'deden.salim')->firstOrFail();
        $this->kadivUser = User::where('username', 'rahmatullah.sidik')->firstOrFail();
        $this->financeUser = User::where('username', 'direktur.keuangan')->firstOrFail();
        $this->unitKlm = Unit::where('kode', 'UNT-SEK-KLM')->firstOrFail();
    }

    private function uploadSignatureFor(User $user): void
    {
        Livewire::actingAs($user)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image("sig-{$user->id}.png", 354, 236))
            ->assertHasNoErrors();

        $user->refresh();
    }

    public function test_authenticated_user_can_access_profile_update_avatar_password_and_enforce_signature_dimensions(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));

        $this->actingAs($this->supervisorUser)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Profil Saya');

        // 1. Foto profil non-1:1 ditolak server jika tidak dipangkas terlebih dahulu
        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('avatarUpload', UploadedFile::fake()->image('rect-avatar.png', 320, 200))
            ->assertHasErrors('avatarUpload');

        // 2. Foto profil 1:1 berhasil disimpan dan diakses melalui route privat berautentikasi
        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('avatarUpload', UploadedFile::fake()->image('square-avatar.png', 256, 256))
            ->assertHasNoErrors('avatarUpload')
            ->call('saveAvatar')
            ->assertHasNoErrors();

        $this->supervisorUser->refresh();
        $this->assertNotNull($this->supervisorUser->avatar_path);
        Storage::disk('local')->assertExists($this->supervisorUser->avatar_path);

        $this->actingAs($this->supervisorUser)
            ->get(route('profile.media', ['user' => $this->supervisorUser->id, 'type' => 'avatar']))
            ->assertOk();

        // 3. Tanda tangan digital bukan 354x236 px (baik persegi maupun lebar lain) ditolak validasi server
        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image('square-sig.png', 300, 300))
            ->assertHasErrors('signatureUpload');

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image('wide-sig.png', 400, 200))
            ->assertHasErrors('signatureUpload');

        // 4. Tanda tangan digital tepat 354x236 px berhasil disimpan
        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image('valid-sig.png', 354, 236))
            ->assertSet('signatureUpload', null)
            ->assertHasNoErrors();

        $this->supervisorUser->refresh();
        $this->assertTrue($this->supervisorUser->hasDigitalSignature());
        Storage::disk('local')->assertExists($this->supervisorUser->signature_path);
        $savedPath = $this->supervisorUser->signature_path;

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image('invalid-replacement.png', 355, 236))
            ->assertHasErrors('signatureUpload');

        $this->assertSame($savedPath, $this->supervisorUser->fresh()->signature_path);
        Storage::disk('local')->assertExists($savedPath);

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('signatureUpload', UploadedFile::fake()->image('valid-replacement.png', 354, 236))
            ->assertHasNoErrors();

        $replacementPath = $this->supervisorUser->fresh()->signature_path;
        $this->assertNotSame($savedPath, $replacementPath);
        Storage::disk('local')->assertExists($replacementPath);
        Storage::disk('local')->assertMissing($savedPath);

        // 5. Edit password memverifikasi sandi lama & menyimpan sandi baru
        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('currentPassword', 'salah-password')
            ->set('newPassword', 'rahasiaBaru123')
            ->set('newPassword_confirmation', 'rahasiaBaru123')
            ->call('updatePassword')
            ->assertHasErrors('currentPassword');

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('currentPassword', 'password')
            ->set('newPassword', 'rahasiaBaru123')
            ->set('newPassword_confirmation', 'rahasiaBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('rahasiaBaru123', $this->supervisorUser->fresh()->password));
    }

    public function test_user_can_change_only_their_own_email_with_the_current_password(): void
    {
        $originalEmail = $this->supervisorUser->email;
        $newEmail = 'alamat-baru@example.test';

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->assertSet('email', $originalEmail)
            ->set('email', $newEmail)
            ->set('emailPassword', 'kata-sandi-salah')
            ->call('updateEmail')
            ->assertHasErrors('emailPassword')
            ->assertSet('emailPassword', '');

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('email', $this->staffTu->email)
            ->set('emailPassword', 'password')
            ->call('updateEmail')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertSame($originalEmail, $this->supervisorUser->fresh()->email);

        Livewire::actingAs($this->supervisorUser)
            ->test(ProfileIndex::class)
            ->set('email', $newEmail)
            ->set('emailPassword', 'password')
            ->call('updateEmail')
            ->assertHasNoErrors()
            ->assertSet('emailPassword', '');

        $this->assertSame($newEmail, $this->supervisorUser->fresh()->email);
        $this->assertSame($this->staffTu->email, $this->staffTu->fresh()->email);

        auth()->logout();

        Livewire::test(Login::class)
            ->set('login_id', $newEmail)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($this->supervisorUser);
    }

    public function test_tu_proxy_approvals_advance_workflow_notify_and_confirm_signature_on_pdfs(): void
    {
        $workflow = new PermohonanWorkflow;

        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Distribusi Paket Pangan',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);

        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Paket Sembako',
            'jumlah_diminta' => 1500000,
        ]);

        // Pemohon mengunggah TTD 354x236 sebelum mengajukan
        $this->uploadSignatureFor($this->supervisorUser);

        $this->actingAs($this->supervisorUser);
        $submitted = $workflow->submit($pmh);
        $this->assertEquals('diajukan', $submitted->status);

        // Petugas TU menyetujui seluruh jenjang atas nama akun lain -> alur TETAP LANJUT tanpa terblokir
        $this->actingAs($this->staffTu);
        $afterStep1 = $workflow->approve($submitted, $this->staffTu, ['catatan' => 'Disetujui via TU tahap 1']);
        $this->assertEquals('menunggu_kadiv', $afterStep1->status);

        $afterStep2 = $workflow->approve($afterStep1, $this->staffTu, ['catatan' => 'Disetujui via TU tahap kadiv']);
        $this->assertEquals('diketahui_kadiv', $afterStep2->status);

        $approved = $workflow->approve($afterStep2, $this->staffTu, [
            'items' => [$item->id => 1400000],
            'catatan' => 'Disetujui via TU tahap keuangan',
        ]);
        $this->assertEquals('disetujui_keuangan', $approved->status);
        $this->assertEquals(1400000, $approved->total_disetujui);

        // Approval tetap tercatat dibuat sementara oleh TU namun berstatus pending_confirmation untuk pejabat terkait
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $approved->id,
            'tahap' => 'atasan',
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->managerUser->id,
        ]);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $approved->id,
            'tahap' => 'kadiv',
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->kadivUser->id,
        ]);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $approved->id,
            'tahap' => 'keuangan',
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->financeUser->id,
        ]);

        // Notifikasi langsung terkirim ke Manajer, Kadiv, dan Kadiv Keuangan
        foreach ([$this->managerUser, $this->kadivUser, $this->financeUser] as $official) {
            $this->assertDatabaseHas('notifications', [
                'notifiable_id' => $official->id,
                'type' => 'konfirmasi_tanda_tangan',
            ]);
        }

        // Pengingat di Dashboard dan command permohonan:remind berjalan meski permohonan.pengingat_hari = 0
        Setting::set('permohonan.pengingat_hari', 0);
        Livewire::actingAs($this->managerUser)
            ->test(Dashboard::class)
            ->assertSee('Menunggu Tanda Tangan Digital Anda')
            ->assertSee($approved->no_pengajuan);

        $this->artisan('permohonan:remind')->assertSuccessful();
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->managerUser->id,
            'type' => 'reminder_tanda_tangan',
        ]);

        // PDF Permohonan menampilkan status Menunggu TTD Pejabat (belum gambar TTD pejabat) sebelum dikonfirmasi
        $pdfPendingHtml = view('pdf.permohonan', [
            'permohonan' => $approved->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver', 'approvals.expectedSigner.leveling', 'approvals.recordedBy']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($approved),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfPendingHtml);
        $this->assertStringContainsString('Via TU: '.$this->staffTu->name, $pdfPendingHtml);
        // Gambar TTD Pemohon yang sudah mengajukan langsung tetap tampil
        $this->assertStringContainsString($this->supervisorUser->signatureBase64(), $pdfPendingHtml);

        // TU dilarang mengonfirmasi TTD atas nama pejabat
        $atasanApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approved->id)
            ->where('tahap', 'atasan')
            ->firstOrFail();

        Livewire::actingAs($this->staffTu)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $atasanApproval->id)
            ->assertStatus(403);

        // Jika pejabat belum mengunggah TTD 1:1, UI memperlihatkan tombol Unggah TTD di Profil
        Livewire::actingAs($this->managerUser)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->assertSee('Unggah TTD di Profil');

        // Pejabat mengunggah TTD 354x236 di Profil lalu mengonfirmasi tanda tangan
        $this->uploadSignatureFor($this->managerUser);
        $this->uploadSignatureFor($this->kadivUser);
        $this->uploadSignatureFor($this->financeUser);

        $kadivApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approved->id)
            ->where('tahap', 'kadiv')
            ->firstOrFail();
        $keuApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approved->id)
            ->where('tahap', 'keuangan')
            ->firstOrFail();

        Livewire::actingAs($this->managerUser)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $atasanApproval->id)
            ->assertHasNoErrors();

        Livewire::actingAs($this->kadivUser)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $kadivApproval->id)
            ->assertHasNoErrors();

        Livewire::actingAs($this->financeUser)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $keuApproval->id)
            ->assertHasNoErrors();

        // Pastikan status TTD berubah menjadi signed dengan approver_id resmi dan notifikasi ditandai terbaca
        $this->assertDatabaseHas('approvals', [
            'id' => $atasanApproval->id,
            'approver_id' => $this->managerUser->id,
            'signer_name' => $this->managerUser->name,
            'recorded_by' => $this->staffTu->id,
            'signature_status' => 'signed',
        ]);
        $this->assertSame(0, $this->managerUser->fresh()->unreadNotifications()->whereIn('type', ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'])->count());

        // PDF Permohonan sekarang menampilkan gambar TTD 1:1 milik Manajer, Kadiv, dan Pemohon
        $pdfConfirmedHtml = view('pdf.permohonan', [
            'permohonan' => $approved->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver', 'approvals.expectedSigner.leveling', 'approvals.recordedBy']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($approved),
            'logoBase64' => null,
        ])->render();
        $this->assertStringNotContainsString('Menunggu TTD Pejabat', $pdfConfirmedHtml);
        $this->assertStringContainsString($this->managerUser->signatureBase64(), $pdfConfirmedHtml);
        $this->assertStringContainsString($this->kadivUser->signatureBase64(), $pdfConfirmedHtml);
        $this->assertStringContainsString($this->supervisorUser->signatureBase64(), $pdfConfirmedHtml);

        // Terbitkan Pencairan PPD dan UMP lalu verifikasi TTD digital tampil di PDF PPD dan PDF UMP
        $this->actingAs($this->financeUser);
        $pencairan = $workflow->cairkan($approved->fresh(), $this->financeUser, [
            'no_ppd' => 'PPD/2026/11/0099',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('bukti-tf.pdf', 100, 'application/pdf'),
        ]);

        $pdfPpdHtml = view('pdf.pencairan', [
            'pencairan' => $pencairan->fresh(['permohonan.unit', 'permohonan.user', 'permohonan.kodeAnggaran', 'permohonan.sumberDana', 'permohonan.items', 'permohonan.approvals.approver', 'permohonan.approvals.expectedSigner', 'permohonan.approvals.recordedBy', 'ump.pj.leveling', 'ump.approvals']),
            'permohonan' => $pencairan->permohonan->fresh(['approvals.approver', 'approvals.expectedSigner', 'approvals.recordedBy', 'user', 'unit', 'kodeAnggaran', 'sumberDana', 'items']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString($this->financeUser->signatureBase64(), $pdfPpdHtml);

        $ump = Ump::where('pencairan_id', $pencairan->id)->firstOrFail();
        $umpWorkflow = new UmpWorkflow;
        $umpWorkflow->saveItems($ump, [[
            'tgl' => now()->toDateString(),
            'rincian' => 'Pembelian Sembako',
            'no_bukti' => 'NOTA-01',
            'jumlah' => 1400000,
        ]]);

        // TU mengajukan UMP atas nama PJ dan memeriksa Diperiksa Oleh atas nama Kadiv
        $this->actingAs($this->staffTu);
        $umpWorkflow->submitByPj($ump->fresh(), $this->staffTu);
        $umpWorkflow->approve($ump->fresh(), $this->staffTu);

        $ump->refresh();
        $umpPjApproval = $ump->approvals()->where('tahap', 'ttd_pj')->firstOrFail();
        $umpKadivApproval = $ump->approvals()->where('tahap', 'ttd_kadiv')->firstOrFail();
        $this->assertSame('pending_confirmation', $umpPjApproval->signature_status);
        $this->assertSame('pending_confirmation', $umpKadivApproval->signature_status);

        // PJ & Kadiv konfirmasi TTD via UmpDetail
        Livewire::actingAs($this->managerUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $umpPjApproval->id)
            ->assertHasNoErrors();

        Livewire::actingAs($this->kadivUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $umpKadivApproval->id)
            ->assertHasNoErrors();

        $pdfUmpHtml = view('pdf.ump', [
            'ump' => $ump->fresh(['pencairan.permohonan.unit', 'pj', 'items', 'penerima.user', 'approvals.approver', 'approvals.expectedSigner', 'approvals.recordedBy']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString($this->managerUser->signatureBase64(), $pdfUmpHtml);
        $this->assertStringContainsString($this->kadivUser->signatureBase64(), $pdfUmpHtml);
    }

    public function test_tu_submission_on_behalf_of_pejabat_pemohon_prompts_pemohon_signature_and_void_supersedes_pending(): void
    {
        $workflow = new PermohonanWorkflow;
        $this->uploadSignatureFor($this->supervisorUser);

        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->staffTu->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Diajukan TU Atas Nama Supervisor',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Spanduk Kegiatan',
            'jumlah_diminta' => 500000,
        ]);

        $this->actingAs($this->staffTu);
        $submitted = $workflow->submit($pmh);
        $this->assertEquals('diajukan', $submitted->status);

        $pemohonApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $submitted->id)
            ->where('tahap', 'pemohon')
            ->firstOrFail();
        $this->assertSame('pending_confirmation', $pemohonApproval->signature_status);
        $this->assertSame($this->supervisorUser->id, $pemohonApproval->expected_signer_id);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->supervisorUser->id,
            'type' => 'konfirmasi_tanda_tangan',
        ]);

        // Supervisor menandatangani TTD Pemohon -> PDF langsung menampilkan TTD Pemohon
        Livewire::actingAs($this->supervisorUser)
            ->test(PermohonanDetail::class, ['id' => $submitted->id])
            ->call('confirmPendingSignature', $pemohonApproval->id)
            ->assertHasNoErrors();

        $pdfHtml = view('pdf.permohonan', [
            'permohonan' => $submitted->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver', 'approvals.expectedSigner.leveling', 'approvals.recordedBy']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($submitted),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString($this->supervisorUser->signatureBase64(), $pdfHtml);
        $this->assertStringNotContainsString('Diusulkan oleh', $pdfHtml);

        // Jika pengajuan dibatalkan sebelum disetujui pejabat, pending signature lain menjadi superseded
        $pmhVoid = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->staffTu->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Diajukan TU Lalu Di-Void',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        PermohonanItem::create([
            'permohonan_id' => $pmhVoid->id,
            'uraian' => 'Item',
            'jumlah_diminta' => 500000,
        ]);

        $this->actingAs($this->staffTu);
        $submittedVoid = $workflow->submit($pmhVoid);
        $workflow->cancel($submittedVoid, $this->staffTu, 'Batal dilaksanakan karena revisi agenda.');

        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $submittedVoid->id,
            'tahap' => 'pemohon',
            'signature_status' => 'superseded',
        ]);
    }

    public function test_approval_panels_and_modals_display_read_carefully_warning(): void
    {
        $workflow = new PermohonanWorkflow;
        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Cek Peringatan Baca Teliti',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'ATK',
            'jumlah_diminta' => 500000,
        ]);

        $this->actingAs($this->supervisorUser);
        $submitted = $workflow->submit($pmh);

        Livewire::actingAs($this->managerUser)
            ->test(PermohonanDetail::class, ['id' => $submitted->id])
            ->assertSee('Peringatan: Harap Baca Dengan Teliti Sebelum Menyetujui')
            ->call('openAction', 'setuju')
            ->assertSee('Peringatan: Harap Baca Dengan Teliti Sebelum Menyetujui')
            ->assertDontSee('Saya sudah membaca dan memeriksa seluruh rincian permohonan ini dengan teliti.');

        $workflow->approve($submitted, $this->managerUser);
        $kadivApproved = $workflow->approve($submitted->fresh(), $this->kadivUser);
        $this->assertEquals('diketahui_kadiv', $kadivApproved->status);

        Livewire::actingAs($this->financeUser)
            ->test(PermohonanDetail::class, ['id' => $kadivApproved->id])
            ->assertSee('Peringatan: Harap Baca Dengan Teliti Sebelum Menyetujui');
    }

    public function test_admin_proxy_submissions_and_approvals_require_official_signature_confirmation_on_permohonan(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $workflow = new PermohonanWorkflow;

        $this->uploadSignatureFor($admin);
        $this->uploadSignatureFor($this->supervisorUser);
        $this->uploadSignatureFor($this->managerUser);
        $this->uploadSignatureFor($this->kadivUser);
        $this->uploadSignatureFor($this->financeUser);

        // 1. Admin mengajukan permohonan atas nama Supervisor -> pemohon pending_confirmation
        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $admin->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Diajukan Admin Atas Nama Supervisor',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Logistik Acara',
            'jumlah_diminta' => 1500000,
        ]);

        $this->actingAs($admin);
        $submitted = $workflow->submit($pmh, $admin);
        $this->assertSame('diajukan', $submitted->status);

        $pemohonApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $submitted->id)
            ->where('tahap', 'pemohon')
            ->firstOrFail();
        $this->assertSame('pending_confirmation', $pemohonApproval->signature_status);
        $this->assertSame($this->supervisorUser->id, $pemohonApproval->expected_signer_id);

        // PDF sebelum konfirmasi menampilkan Menunggu TTD Pejabat + Via Admin, dan tidak membocorkan TTD Supervisor/Admin
        $pdfSubmitPending = view('pdf.permohonan', [
            'permohonan' => $submitted->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($submitted),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfSubmitPending);
        $this->assertStringContainsString('Via Admin: '.$admin->name, $pdfSubmitPending);
        $this->assertStringNotContainsString($admin->signatureBase64(), $pdfSubmitPending);
        $this->assertStringNotContainsString($this->supervisorUser->signatureBase64(), $pdfSubmitPending);

        Livewire::actingAs($this->supervisorUser)
            ->test(PermohonanDetail::class, ['id' => $submitted->id])
            ->call('confirmPendingSignature', $pemohonApproval->id)
            ->assertHasNoErrors();

        // 1b. Admin menyetujui tahap atasan, kadiv, dan keuangan pada permohonan Supervisor -> seluruhnya pending_confirmation
        $pmhApprove = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Disetujui Admin di Semua Jenjang',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $itemApprove = PermohonanItem::create([
            'permohonan_id' => $pmhApprove->id,
            'uraian' => 'Logistik Acara',
            'jumlah_diminta' => 1500000,
        ]);

        $this->actingAs($this->supervisorUser);
        $submittedForAdmin = $workflow->submit($pmhApprove, $this->supervisorUser);

        $this->actingAs($admin);
        $step1 = $workflow->approve($submittedForAdmin, $admin, ['catatan' => 'Admin proses atasan']);
        $step2 = $workflow->approve($step1, $admin, ['catatan' => 'Admin proses kadiv']);
        $approved = $workflow->approve($step2, $admin, [
            'items' => [$itemApprove->id => 1500000],
            'catatan' => 'Admin proses keuangan',
        ]);
        $this->assertSame('disetujui_keuangan', $approved->status);

        foreach (['atasan' => $this->managerUser->id, 'kadiv' => $this->kadivUser->id, 'keuangan' => $this->financeUser->id] as $tahap => $expectedId) {
            $this->assertDatabaseHas('approvals', [
                'approvable_type' => Permohonan::class,
                'approvable_id' => $approved->id,
                'tahap' => $tahap,
                'signature_status' => 'pending_confirmation',
                'expected_signer_id' => $expectedId,
            ]);
        }

        // PDF sebelum konfirmasi menampilkan Menunggu TTD Pejabat + Via Admin, dan tidak membocorkan TTD Admin
        $pdfPending = view('pdf.permohonan', [
            'permohonan' => $approved->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($approved),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfPending);
        $this->assertStringContainsString('Via Admin: '.$admin->name, $pdfPending);
        $this->assertSame(1, substr_count($pdfPending, '<img'));
        $this->assertStringNotContainsString('Tanda tangan digital '.$admin->name, $pdfPending);

        // Admin dilarang mengonfirmasi TTD pejabat
        $atasanApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approved->id)
            ->where('tahap', 'atasan')
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $atasanApproval->id)
            ->assertStatus(403);

        // Pejabat masing-masing mengonfirmasi
        foreach ([
            [$this->managerUser, $atasanApproval->id],
            [$this->kadivUser, Approval::where('approvable_type', Permohonan::class)->where('approvable_id', $approved->id)->where('tahap', 'kadiv')->value('id')],
            [$this->financeUser, Approval::where('approvable_type', Permohonan::class)->where('approvable_id', $approved->id)->where('tahap', 'keuangan')->value('id')],
        ] as [$signer, $approvalId]) {
            Livewire::actingAs($signer)
                ->test(PermohonanDetail::class, ['id' => $approved->id])
                ->call('confirmPendingSignature', (int) $approvalId)
                ->assertHasNoErrors();
        }

        $pdfSigned = view('pdf.permohonan', [
            'permohonan' => $approved->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($approved),
            'logoBase64' => null,
        ])->render();
        $this->assertStringNotContainsString('Menunggu TTD Pejabat', $pdfSigned);
        $this->assertStringContainsString($this->supervisorUser->signatureBase64(), $pdfSigned);
        $this->assertStringContainsString($this->managerUser->signatureBase64(), $pdfSigned);
        $this->assertStringContainsString($this->kadivUser->signatureBase64(), $pdfSigned);

        // 2. Admin mengajukan atas nama Kadiv -> pemohon + kadiv keduanya pending_confirmation, konfirmasi 1x menandatangani keduanya
        $pmhKadiv = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->kadivUser->id,
            'pengusul_id' => $admin->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Diajukan Admin Atas Nama Kadiv',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        PermohonanItem::create([
            'permohonan_id' => $pmhKadiv->id,
            'uraian' => 'Operasional Divisi',
            'jumlah_diminta' => 2000000,
        ]);

        $this->actingAs($admin);
        $submittedKadiv = $workflow->submit($pmhKadiv, $admin);
        $this->assertSame('diketahui_kadiv', $submittedKadiv->status);

        $kadivPemohonApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $submittedKadiv->id)
            ->where('tahap', 'pemohon')
            ->firstOrFail();
        $kadivStampApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $submittedKadiv->id)
            ->where('tahap', 'kadiv')
            ->firstOrFail();

        $this->assertSame('pending_confirmation', $kadivPemohonApproval->signature_status);
        $this->assertSame('pending_confirmation', $kadivStampApproval->signature_status);
        $this->assertSame($this->kadivUser->id, $kadivStampApproval->expected_signer_id);

        Livewire::actingAs($this->kadivUser)
            ->test(PermohonanDetail::class, ['id' => $submittedKadiv->id])
            ->call('confirmPendingSignature', $kadivPemohonApproval->id)
            ->assertHasNoErrors();

        $this->assertSame('signed', $kadivPemohonApproval->fresh()->signature_status);
        $this->assertSame('signed', $kadivStampApproval->fresh()->signature_status);
    }

    public function test_tu_or_admin_submitting_existing_user_draft_via_detail_or_edit_requires_pemohon_signature(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $workflow = new PermohonanWorkflow;
        $this->uploadSignatureFor($this->supervisorUser);

        // Draft dibuat sendiri oleh Supervisor, lalu Admin klik Ajukan dari PermohonanDetail
        $pmhDetail = Permohonan::create([
            'no_pengajuan' => 'DRAFT-DET-001',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Draft Supervisor Disubmit Admin Detail',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
            'total_diminta' => 500000,
        ]);
        PermohonanItem::create([
            'permohonan_id' => $pmhDetail->id,
            'uraian' => 'Spanduk',
            'jumlah_diminta' => 500000,
        ]);

        Livewire::actingAs($admin)
            ->test(PermohonanDetail::class, ['id' => $pmhDetail->id])
            ->call('submitPermohonan')
            ->assertHasNoErrors();

        $this->assertSame('diajukan', $pmhDetail->fresh()->status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $pmhDetail->id,
            'tahap' => 'pemohon',
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->supervisorUser->id,
            'recorded_by' => $admin->id,
        ]);

        $pdfDetail = view('pdf.permohonan', [
            'permohonan' => $pmhDetail->fresh(['unit.parent', 'user.leveling', 'pengusul', 'kodeAnggaran', 'sumberDana', 'items.asnaf', 'items.programUtama', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'approvalChain' => $workflow->resolveApprovalChainForPermohonan($pmhDetail->fresh()),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfDetail);
        $this->assertStringNotContainsString($this->supervisorUser->signatureBase64(), $pdfDetail);

        // Draft dibuat sendiri oleh Supervisor, lalu TU klik Ajukan dari PermohonanEdit
        $pmhEdit = Permohonan::create([
            'no_pengajuan' => 'DRAFT-EDT-001',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Draft Supervisor Disubmit TU Edit',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
            'total_diminta' => 600000,
        ]);
        $asnaf = Asnaf::firstOrFail();
        PermohonanItem::create([
            'permohonan_id' => $pmhEdit->id,
            'uraian' => 'Konsumsi',
            'asnaf_id' => $asnaf->id,
            'jumlah_diminta' => 600000,
        ]);

        Livewire::actingAs($this->staffTu)
            ->test(PermohonanEdit::class, ['id' => $pmhEdit->id])
            ->call('submitNow')
            ->assertHasNoErrors();

        $this->assertSame('diajukan', $pmhEdit->fresh()->status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $pmhEdit->id,
            'tahap' => 'pemohon',
            'signature_status' => 'pending_confirmation',
            'expected_signer_id' => $this->supervisorUser->id,
            'recorded_by' => $this->staffTu->id,
        ]);
    }

    public function test_manager_keuangan_approving_permohonan_requires_kadiv_keuangan_signature_confirmation(): void
    {
        $managerKeuangan = User::where('username', 'rochadi.kohar')->firstOrFail();
        $workflow = new PermohonanWorkflow;
        $this->uploadSignatureFor($managerKeuangan);
        $this->uploadSignatureFor($this->financeUser);

        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Keuangan Disetujui Manager Keuangan',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Sewa Tenda',
            'jumlah_diminta' => 1200000,
        ]);

        $this->actingAs($this->supervisorUser);
        $submitted = $workflow->submit($pmh, $this->supervisorUser);
        $step1 = $workflow->approve($submitted, $this->managerUser);
        $step2 = $workflow->approve($step1, $this->kadivUser);

        $this->actingAs($managerKeuangan);
        $approved = $workflow->approve($step2, $managerKeuangan, [
            'items' => [$item->id => 1200000],
            'catatan' => 'Diproses Manager Keuangan',
        ]);
        $this->assertSame('disetujui_keuangan', $approved->status);

        $keuApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approved->id)
            ->where('tahap', 'keuangan')
            ->firstOrFail();
        $this->assertSame('pending_confirmation', $keuApproval->signature_status);
        $this->assertSame($this->financeUser->id, $keuApproval->expected_signer_id);
        $this->assertSame($managerKeuangan->id, $keuApproval->recorded_by);

        // Manager Keuangan tidak boleh mengonfirmasi TTD tahap keuangan atas nama Kadiv Keuangan
        Livewire::actingAs($managerKeuangan)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $keuApproval->id)
            ->assertStatus(403);

        // Cairkan PPD -> sebelum konfirmasi Kadiv Keuangan, PDF PPD menampilkan Via Keuangan
        $pencairan = $workflow->cairkan($approved->fresh(), $managerKeuangan, [
            'no_ppd' => 'PPD/2026/12/0101',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('bukti-tf.pdf', 100, 'application/pdf'),
        ]);

        $pdfPpdPending = view('pdf.pencairan', [
            'pencairan' => $pencairan->fresh(['permohonan.unit', 'permohonan.user', 'permohonan.kodeAnggaran', 'permohonan.sumberDana', 'permohonan.items', 'permohonan.approvals.approver.leveling', 'permohonan.approvals.expectedSigner.leveling', 'permohonan.approvals.recordedBy.leveling', 'ump.pj.leveling', 'ump.approvals']),
            'permohonan' => $pencairan->permohonan->fresh(['approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling', 'user', 'unit', 'kodeAnggaran', 'sumberDana', 'items']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfPpdPending);
        $this->assertStringContainsString('Via Keuangan: '.$managerKeuangan->name, $pdfPpdPending);
        $this->assertStringNotContainsString($managerKeuangan->signatureBase64(), $pdfPpdPending);

        // Kadiv Keuangan konfirmasi -> TTD Kadiv Keuangan tampil di PDF PPD
        Livewire::actingAs($this->financeUser)
            ->test(PermohonanDetail::class, ['id' => $approved->id])
            ->call('confirmPendingSignature', $keuApproval->id)
            ->assertHasNoErrors();

        $pdfPpdSigned = view('pdf.pencairan', [
            'pencairan' => $pencairan->fresh(['permohonan.unit', 'permohonan.user', 'permohonan.kodeAnggaran', 'permohonan.sumberDana', 'permohonan.items', 'permohonan.approvals.approver.leveling', 'permohonan.approvals.expectedSigner.leveling', 'permohonan.approvals.recordedBy.leveling', 'ump.pj.leveling', 'ump.approvals']),
            'permohonan' => $pencairan->permohonan->fresh(['approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling', 'user', 'unit', 'kodeAnggaran', 'sumberDana', 'items']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString($this->financeUser->signatureBase64(), $pdfPpdSigned);
    }

    public function test_admin_and_non_pj_ump_submissions_and_admin_approvals_require_signature_confirmation(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $nonPjStaff = User::where('username', 'jihan.sahra')->firstOrFail();
        $managerKeu1 = User::where('username', 'rochadi.kohar')->firstOrFail();
        $managerKeu2 = User::where('username', 'manager.keuangan.keluar')->firstOrFail();
        $managerKeu3 = User::where('username', 'manager.keuangan.terima')->firstOrFail();

        $this->uploadSignatureFor($admin);
        $this->uploadSignatureFor($this->managerUser);
        $this->uploadSignatureFor($this->kadivUser);
        $this->uploadSignatureFor($managerKeu2);
        $this->uploadSignatureFor($this->financeUser);

        $workflow = new PermohonanWorkflow;
        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'UMP Proxy Admin dan Non PJ',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Belanja UMP',
            'jumlah_diminta' => 1000000,
        ]);

        $this->actingAs($this->supervisorUser);
        $submitted = $workflow->submit($pmh, $this->supervisorUser);
        $step1 = $workflow->approve($submitted, $this->managerUser);
        $step2 = $workflow->approve($step1, $this->kadivUser);
        $approved = $workflow->approve($step2, $this->financeUser, ['items' => [$item->id => 1000000]]);
        $pencairan = $workflow->cairkan($approved, $this->financeUser, [
            'no_ppd' => 'PPD/2026/12/0202',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $ump = Ump::where('pencairan_id', $pencairan->id)->firstOrFail();
        $umpWorkflow = new UmpWorkflow;
        $umpWorkflow->saveItems($ump, [[
            'tgl' => now()->toDateString(),
            'rincian' => 'Pembelian Perlengkapan',
            'no_bukti' => 'KW-01',
            'jumlah' => 1000000,
        ]]);

        // 1. User non-PJ selain TU submit UMP -> ttd_pj pending_confirmation ke PJ
        $this->actingAs($nonPjStaff);
        $umpWorkflow->submitByPj($ump->fresh(), $nonPjStaff);
        $pjApprovalNonPj = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('tahap', 'ttd_pj')
            ->firstOrFail();
        $this->assertSame('pending_confirmation', $pjApprovalNonPj->signature_status);
        $this->assertSame($this->managerUser->id, $pjApprovalNonPj->expected_signer_id);

        // Kembalikan ke perlu_perbaikan untuk menguji submitByPj oleh Admin pada siklus 2
        $umpWorkflow->requestRevision($ump->fresh(), $this->kadivUser, 'Uji submit ulang via Admin.');
        $this->actingAs($admin);
        $umpWorkflow->submitByPj($ump->fresh(), $admin);

        $pjApprovalAdmin = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 2)
            ->where('tahap', 'ttd_pj')
            ->firstOrFail();
        $this->assertSame('pending_confirmation', $pjApprovalAdmin->signature_status);
        $this->assertSame($this->managerUser->id, $pjApprovalAdmin->expected_signer_id);

        // 2. Admin menyetujui ttd_kadiv, verifikasi keuangan, ttd_manager_keuangan, dan ttd_kepala_keuangan
        $umpWorkflow->approve($ump->fresh(), $admin);
        (new VerifikasiKeuangan)->decide($ump->id, $admin, 'verified', 'Lengkap.');
        $umpWorkflow->approve($ump->fresh(), $admin);
        $umpWorkflow->approve($ump->fresh(), $admin);
        $this->assertSame('selesai', $ump->fresh()->status);

        foreach (['ttd_kadiv', 'ttd_manager_keuangan', 'ttd_kepala_keuangan'] as $tahapUmp) {
            $this->assertDatabaseHas('approvals', [
                'approvable_type' => Ump::class,
                'approvable_id' => $ump->id,
                'siklus' => 2,
                'tahap' => $tahapUmp,
                'signature_status' => 'pending_confirmation',
            ]);
        }

        // Notifikasi konfirmasi TTD tahap ttd_manager_keuangan terkirim ke seluruh Manager Keuangan aktif
        foreach ([$managerKeu1, $managerKeu2, $managerKeu3] as $mk) {
            $this->assertTrue(
                $mk->notifications()->where('type', 'konfirmasi_tanda_tangan')->get()->contains(function ($notif) use ($ump): bool {
                    $data = is_array($notif->data) ? $notif->data : json_decode((string) $notif->data, true);

                    return (int) ($data['entity_id'] ?? 0) === $ump->id && ($data['tahap'] ?? '') === 'ttd_manager_keuangan';
                }),
                "Manager Keuangan {$mk->username} harus menerima notifikasi konfirmasi TTD."
            );
        }

        $mgrApproval = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 2)
            ->where('tahap', 'ttd_manager_keuangan')
            ->firstOrFail();

        // Admin dilarang mengonfirmasi TTD pejabat
        Livewire::actingAs($admin)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $mgrApproval->id)
            ->assertStatus(403);

        // PDF UMP sebelum konfirmasi menampilkan Via Admin
        $pdfUmpPending = view('pdf.ump', [
            'ump' => $ump->fresh(['pencairan.permohonan.unit', 'pj', 'items', 'penerima.user', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringContainsString('Menunggu TTD Pejabat', $pdfUmpPending);
        $this->assertStringContainsString('Via Admin: '.$admin->name, $pdfUmpPending);
        $this->assertStringNotContainsString($admin->signatureBase64(), $pdfUmpPending);

        // Manager Keuangan kedua (bukan expected_signer_id awal) mengonfirmasi -> berhasil & notifikasi Manager Keuangan lain ikut terbaca
        Livewire::actingAs($managerKeu2)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $mgrApproval->id)
            ->assertHasNoErrors();

        $this->assertSame('signed', $mgrApproval->fresh()->signature_status);
        $this->assertSame($managerKeu2->id, $mgrApproval->fresh()->approver_id);
        $this->assertSame(
            0,
            $managerKeu1->fresh()->unreadNotifications()->where('type', 'konfirmasi_tanda_tangan')->get()->filter(function ($notif) use ($ump): bool {
                $data = is_array($notif->data) ? $notif->data : json_decode((string) $notif->data, true);

                return (int) ($data['entity_id'] ?? 0) === $ump->id && ($data['tahap'] ?? '') === 'ttd_manager_keuangan';
            })->count()
        );

        // Konfirmasi sisa pejabat (PJ, Kadiv, Kepala Keuangan)
        Livewire::actingAs($this->managerUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $pjApprovalAdmin->id)
            ->assertHasNoErrors();

        $kadivUmpApproval = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 2)
            ->where('tahap', 'ttd_kadiv')
            ->firstOrFail();
        Livewire::actingAs($this->kadivUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $kadivUmpApproval->id)
            ->assertHasNoErrors();

        $kepalaUmpApproval = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 2)
            ->where('tahap', 'ttd_kepala_keuangan')
            ->firstOrFail();
        Livewire::actingAs($this->financeUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('confirmPendingSignature', $kepalaUmpApproval->id)
            ->assertHasNoErrors();

        $pdfUmpSigned = view('pdf.ump', [
            'ump' => $ump->fresh(['pencairan.permohonan.unit', 'pj', 'items', 'penerima.user', 'approvals.approver.leveling', 'approvals.expectedSigner.leveling', 'approvals.recordedBy.leveling']),
            'logoBase64' => null,
        ])->render();
        $this->assertStringNotContainsString('Menunggu TTD Pejabat', $pdfUmpSigned);
        $this->assertStringContainsString($this->managerUser->signatureBase64(), $pdfUmpSigned);
        $this->assertStringContainsString($this->kadivUser->signatureBase64(), $pdfUmpSigned);
        $this->assertStringContainsString($managerKeu2->signatureBase64(), $pdfUmpSigned);
        $this->assertStringContainsString($this->financeUser->signatureBase64(), $pdfUmpSigned);
    }

    public function test_official_can_revise_or_reject_pending_signature_on_permohonan_and_blocked_when_disbursed(): void
    {
        $workflow = new PermohonanWorkflow;
        $sigService = new DigitalSignatureService;

        // Kasus A: Pemohon TANPA TTD terunggah meminta perbaikan via panel konfirmasi TTD
        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->staffTu->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Uji Penolakan Konfirmasi TTD Permohonan',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Paket Kegiatan',
            'jumlah_diminta' => 1000000,
        ]);

        $this->actingAs($this->staffTu);
        $submitted = $workflow->submit($pmh, $this->staffTu);
        $pemohonApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $submitted->id)
            ->where('tahap', 'pemohon')
            ->firstOrFail();

        Livewire::actingAs($this->supervisorUser)
            ->test(PermohonanDetail::class, ['id' => $submitted->id])
            ->assertSee('Minta Perbaikan')
            ->assertSee('Tolak')
            ->call('openPendingSigActionModal', $pemohonApproval->id, 'perlu_perbaikan')
            ->assertSet('showPendingSigActionModal', true)
            ->set('pendingSigActionNotes', 'abc')
            ->call('submitPendingSigAction')
            ->assertHasErrors(['pendingSigActionNotes' => 'min'])
            ->set('pendingSigActionNotes', 'Rincian anggaran belum sesuai kebutuhan unit.')
            ->call('submitPendingSigAction')
            ->assertHasNoErrors()
            ->assertSet('showPendingSigActionModal', false);

        $this->assertSame('perlu_perbaikan', $submitted->fresh()->status);
        $this->assertSame('superseded', $pemohonApproval->fresh()->signature_status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $submitted->id,
            'siklus' => 1,
            'tahap' => 'revisi',
            'keputusan' => 'perlu_perbaikan',
            'approver_id' => $this->supervisorUser->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->staffTu->id,
            'type' => 'dokumen_diputuskan',
        ]);

        // Kasus B: Permohonan Supervisor disetujui sampai tahap keuangan via TU -> Kadiv Keuangan menolak via panel TTD -> nominal ter-reset
        $pmhB = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Uji Penolakan Keuangan Via TU',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $itemB = PermohonanItem::create([
            'permohonan_id' => $pmhB->id,
            'uraian' => 'Paket Kegiatan B',
            'jumlah_diminta' => 1000000,
        ]);

        $this->actingAs($this->supervisorUser);
        $resubmitted = $workflow->submit($pmhB, $this->supervisorUser);
        $step1 = $workflow->approve($resubmitted, $this->managerUser);
        $step2 = $workflow->approve($step1, $this->kadivUser);
        $this->actingAs($this->staffTu);
        $approvedViaTu = $workflow->approve($step2, $this->staffTu, ['items' => [$itemB->id => 900000]]);
        $this->assertSame('disetujui_keuangan', $approvedViaTu->status);
        $this->assertSame(900000, $approvedViaTu->total_disetujui);

        $keuApproval = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $approvedViaTu->id)
            ->where('siklus', 1)
            ->where('tahap', 'keuangan')
            ->firstOrFail();

        Livewire::actingAs($this->financeUser)
            ->test(PermohonanDetail::class, ['id' => $approvedViaTu->id])
            ->call('openPendingSigActionModal', $keuApproval->id, 'tolak')
            ->set('pendingSigActionNotes', 'Pengajuan tidak disetujui oleh Divisi Keuangan.')
            ->call('submitPendingSigAction')
            ->assertHasNoErrors();

        $rejected = $approvedViaTu->fresh();
        $this->assertSame('ditolak', $rejected->status);
        $this->assertNull($rejected->total_disetujui);
        $this->assertNull($itemB->fresh()->jumlah_disetujui);
        $this->assertSame('superseded', $keuApproval->fresh()->signature_status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Permohonan::class,
            'approvable_id' => $rejected->id,
            'siklus' => 1,
            'tahap' => 'penolakan',
            'keputusan' => 'tolak',
            'approver_id' => $this->financeUser->id,
        ]);

        // Kasus C: Jika sudah dicairkan (PPD aktif), penolakan/perbaikan dari panel TTD diblokir
        $pmhCair = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Sudah Dicairkan Blokir Penolakan TTD',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $itemCair = PermohonanItem::create([
            'permohonan_id' => $pmhCair->id,
            'uraian' => 'Item Cair',
            'jumlah_diminta' => 800000,
        ]);

        $this->actingAs($this->supervisorUser);
        $subCair = $workflow->submit($pmhCair, $this->supervisorUser);
        $s1 = $workflow->approve($subCair, $this->staffTu);
        $s2 = $workflow->approve($s1, $this->kadivUser);
        $appCair = $workflow->approve($s2, $this->financeUser, ['items' => [$itemCair->id => 800000]]);
        $workflow->cairkan($appCair, $this->financeUser, [
            'no_ppd' => 'PPD/2026/12/0303',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('tf.pdf', 100, 'application/pdf'),
        ]);

        $pendingAtasanCair = Approval::where('approvable_type', Permohonan::class)
            ->where('approvable_id', $appCair->id)
            ->where('tahap', 'atasan')
            ->firstOrFail();

        $this->assertFalse($sigService->canUserRejectOrReviseSignature($this->managerUser, $pendingAtasanCair));
        Livewire::actingAs($this->managerUser)
            ->test(PermohonanDetail::class, ['id' => $appCair->id])
            ->assertSee('Unggah TTD di Profil')
            ->assertSee('Dana sudah dicairkan (PPD aktif)')
            ->assertDontSee('Minta Perbaikan')
            ->call('openPendingSigActionModal', $pendingAtasanCair->id, 'tolak')
            ->assertSet('showPendingSigActionModal', false);

        $this->expectException(RuntimeException::class);
        $sigService->rejectOrReviseFromSignature($pendingAtasanCair, $this->managerUser, 'tolak', 'Alasan terlambat');
    }

    public function test_official_can_revise_or_void_pending_signature_on_ump_and_verifikasi_returned_supersedes_pending(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $managerKeu = User::where('username', 'rochadi.kohar')->firstOrFail();
        $workflow = new PermohonanWorkflow;
        $umpWorkflow = new UmpWorkflow;
        $sigService = new DigitalSignatureService;

        $pmh = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'Uji Penolakan TTD UMP',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item = PermohonanItem::create([
            'permohonan_id' => $pmh->id,
            'uraian' => 'Belanja UMP',
            'jumlah_diminta' => 1000000,
        ]);

        $this->actingAs($this->supervisorUser);
        $sub = $workflow->submit($pmh, $this->supervisorUser);
        $s1 = $workflow->approve($sub, $this->managerUser);
        $s2 = $workflow->approve($s1, $this->kadivUser);
        $app = $workflow->approve($s2, $this->financeUser, ['items' => [$item->id => 1000000]]);
        $pencairan = $workflow->cairkan($app, $this->financeUser, [
            'no_ppd' => 'PPD/2026/12/0404',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('tf.pdf', 100, 'application/pdf'),
        ]);
        $ump = Ump::where('pencairan_id', $pencairan->id)->firstOrFail();
        $umpWorkflow->saveItems($ump, [[
            'tgl' => now()->toDateString(),
            'rincian' => 'Belanja Awal',
            'no_bukti' => 'KW-10',
            'jumlah' => 1000000,
        ]]);

        // Siklus 1: TU submit & approve ttd_kadiv -> VerifikasiKeuangan returned harus men-superseded pending confirmation
        $this->actingAs($this->staffTu);
        $umpWorkflow->submitByPj($ump->fresh(), $this->staffTu);
        $umpWorkflow->approve($ump->fresh(), $this->staffTu);

        (new VerifikasiKeuangan)->decide($ump->id, $managerKeu, 'returned', 'Nota transaksi kurang jelas.');
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Ump::class,
            'approvable_id' => $ump->id,
            'siklus' => 1,
            'tahap' => 'ttd_pj',
            'signature_status' => 'superseded',
        ]);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Ump::class,
            'approvable_id' => $ump->id,
            'siklus' => 1,
            'tahap' => 'ttd_kadiv',
            'signature_status' => 'superseded',
        ]);
        $this->assertSame(
            0,
            $this->managerUser->fresh()->unreadNotifications()->whereIn('type', ['konfirmasi_tanda_tangan', 'reminder_tanda_tangan'])->count()
        );

        // Siklus 2: PJ submit sendiri, Admin approve ttd_kadiv & ttd_manager_keuangan -> Manager Keuangan minta perbaikan via UmpDetail
        $this->actingAs($this->managerUser);
        $umpWorkflow->submitByPj($ump->fresh(), $this->managerUser);
        $this->actingAs($admin);
        $umpWorkflow->approve($ump->fresh(), $admin);
        (new VerifikasiKeuangan)->decide($ump->id, $admin, 'verified', 'Terverifikasi.');
        $umpWorkflow->approve($ump->fresh(), $admin);

        $mgrPending = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 2)
            ->where('tahap', 'ttd_manager_keuangan')
            ->firstOrFail();

        Livewire::actingAs($managerKeu)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->assertSee('Batalkan (Void)')
            ->call('openPendingSigActionModal', $mgrPending->id, 'perlu_perbaikan')
            ->set('pendingSigActionNotes', 'Nominal kuitansi perlu diperbaiki ulang.')
            ->call('submitPendingSigAction')
            ->assertHasNoErrors();

        $umpAfterRevise = $ump->fresh();
        $this->assertSame('perlu_perbaikan', $umpAfterRevise->status);
        $this->assertNull($umpAfterRevise->verifikasi_keuangan_at);
        $this->assertSame('superseded', $mgrPending->fresh()->signature_status);
        $this->assertDatabaseHas('approvals', [
            'approvable_type' => Ump::class,
            'approvable_id' => $ump->id,
            'siklus' => 2,
            'tahap' => 'revisi',
            'keputusan' => 'perlu_perbaikan',
            'approver_id' => $managerKeu->id,
        ]);

        // Siklus 3: PJ submit sendiri, Admin approve ttd_kadiv -> Kadiv membatalkan (Void) via UmpDetail
        $this->actingAs($this->managerUser);
        $umpWorkflow->submitByPj($ump->fresh(), $this->managerUser);
        $this->actingAs($admin);
        $umpWorkflow->approve($ump->fresh(), $admin);

        $kadivPending3 = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump->id)
            ->where('siklus', 3)
            ->where('tahap', 'ttd_kadiv')
            ->firstOrFail();

        Livewire::actingAs($this->kadivUser)
            ->test(UmpDetail::class, ['id' => $ump->id])
            ->call('openPendingSigActionModal', $kadivPending3->id, 'batal')
            ->set('pendingSigActionNotes', 'Laporan dibatalkan karena duplikasi pertanggungjawaban.')
            ->call('submitPendingSigAction')
            ->assertHasNoErrors();

        $this->assertSame('dibatalkan', $ump->fresh()->status);
        $this->assertSame('superseded', $kadivPending3->fresh()->signature_status);

        // Kasus status UMP sudah selesai: tidak boleh ditolak/diminta perbaikan dari panel TTD
        $pmh2 = Permohonan::create([
            'no_pengajuan' => '',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Dakwah',
            'nama_kegiatan' => 'UMP Selesai Blokir Penolakan TTD',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'draft',
        ]);
        $item2 = PermohonanItem::create([
            'permohonan_id' => $pmh2->id,
            'uraian' => 'Belanja 2',
            'jumlah_diminta' => 500000,
        ]);
        $this->actingAs($this->supervisorUser);
        $sub2 = $workflow->submit($pmh2, $this->supervisorUser);
        $st1 = $workflow->approve($sub2, $this->managerUser);
        $st2 = $workflow->approve($st1, $this->kadivUser);
        $ap2 = $workflow->approve($st2, $this->financeUser, ['items' => [$item2->id => 500000]]);
        $cair2 = $workflow->cairkan($ap2, $this->financeUser, [
            'no_ppd' => 'PPD/2026/12/0505',
            'tgl_cair' => now()->toDateString(),
            'pj_id' => $this->managerUser->id,
            'bukti_transfer' => UploadedFile::fake()->create('tf2.pdf', 100, 'application/pdf'),
        ]);
        $ump2 = Ump::where('pencairan_id', $cair2->id)->firstOrFail();
        $umpWorkflow->saveItems($ump2, [[
            'tgl' => now()->toDateString(),
            'rincian' => 'Belanja Selesai',
            'no_bukti' => 'KW-20',
            'jumlah' => 500000,
        ]]);
        $this->actingAs($this->managerUser);
        $umpWorkflow->submitByPj($ump2->fresh(), $this->managerUser);
        $this->actingAs($admin);
        $umpWorkflow->approve($ump2->fresh(), $admin);
        (new VerifikasiKeuangan)->decide($ump2->id, $admin, 'verified', 'OK');
        $umpWorkflow->approve($ump2->fresh(), $managerKeu);
        $umpWorkflow->approve($ump2->fresh(), $this->financeUser);
        $this->assertSame('selesai', $ump2->fresh()->status);

        $kadivPendingSelesai = Approval::where('approvable_type', Ump::class)
            ->where('approvable_id', $ump2->id)
            ->where('tahap', 'ttd_kadiv')
            ->firstOrFail();

        $this->assertFalse($sigService->canUserRejectOrReviseSignature($this->kadivUser, $kadivPendingSelesai));
        $this->expectException(RuntimeException::class);
        $sigService->rejectOrReviseFromSignature($kadivPendingSelesai, $this->kadivUser, 'perlu_perbaikan', 'Sudah selesai');
    }
}
