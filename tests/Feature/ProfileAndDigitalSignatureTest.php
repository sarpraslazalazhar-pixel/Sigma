<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Permohonan\PermohonanDetail;
use App\Livewire\Profile\ProfileIndex;
use App\Livewire\Ump\UmpDetail;
use App\Models\Approval;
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
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
}
