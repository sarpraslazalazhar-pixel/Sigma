<?php

namespace Tests\Feature;

use App\Livewire\Components\NotificationBell;
use App\Livewire\Master\PengaturanIndex;
use App\Models\KodeAnggaran;
use App\Models\Permohonan;
use App\Models\PermohonanItem;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Ump;
use App\Models\Unit;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PendingActionCounter;
use App\Services\PermohonanWorkflow;
use App\Services\UmpWorkflow;
use App\Services\WebPushService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WebPushNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $tuUser;

    protected User $staffUser;

    protected User $supervisorUser;

    protected User $managerUser;

    protected User $kadivUser;

    protected User $financeManagerUser;

    protected User $financeKadivUser;

    protected User $adminUser;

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

        $this->tuUser = User::where('username', 'subakti')->firstOrFail();
        $this->staffUser = User::where('username', 'jihan.sahra')->firstOrFail();
        $this->supervisorUser = User::where('username', 'anas.priyogi')->firstOrFail();
        $this->managerUser = User::where('username', 'deden.salim')->firstOrFail();
        $this->kadivUser = User::where('username', 'rahmatullah.sidik')->firstOrFail();
        $this->financeManagerUser = User::where('username', 'rochadi.kohar')->firstOrFail();
        $this->financeKadivUser = User::where('username', 'direktur.keuangan')->firstOrFail();
        $this->adminUser = User::where('username', 'admin')->firstOrFail();

        $this->ta = TahunAnggaran::where('status', 'aktif')->firstOrFail();
        $this->unitKlm = Unit::where('kode', 'UNT-SEK-KLM')->firstOrFail();
        $this->sumberDana = SumberDana::firstOrFail();

        $root = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'kode' => '8',
            'nama' => 'Operasional Push Test',
            'depth' => 1,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);

        $this->leafNode = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id,
            'parent_id' => $root->id,
            'kode' => '8.1',
            'nama' => 'Operasional Umum',
            'depth' => 2,
            'plafon' => 50000000,
            'budget_status' => 'disahkan',
            'is_active' => true,
        ]);
    }

    public function test_auto_generates_and_persists_vapid_prime256v1_keypair(): void
    {
        config([
            'services.webpush.public_key' => null,
            'services.webpush.private_key' => null,
        ]);

        $service = app(WebPushService::class);
        $keys = $service->getVapidKeys();

        $rawPublic = $service->base64UrlDecode($keys['public_key']);
        $rawPrivate = $service->base64UrlDecode($keys['private_key']);

        $this->assertSame(65, strlen($rawPublic));
        $this->assertSame("\x04", $rawPublic[0]);
        $this->assertSame(32, strlen($rawPrivate));

        $storedPublic = Setting::get('webpush.vapid_public_key');
        $storedEncryptedPrivate = Setting::get('webpush.vapid_private_key');

        $this->assertSame($keys['public_key'], $storedPublic);
        $this->assertNotSame($keys['private_key'], $storedEncryptedPrivate);
        $this->assertSame($keys['private_key'], Crypt::decryptString($storedEncryptedPrivate));

        // Memanggil ulang harus mengembalikan kunci yang sama (idempoten)
        $keysSecondCall = $service->getVapidKeys();
        $this->assertSame($keys['public_key'], $keysSecondCall['public_key']);
        $this->assertSame($keys['private_key'], $keysSecondCall['private_key']);

        $this->artisan('webpush:vapid')->assertSuccessful();
    }

    public function test_rfc8291_aes128gcm_payload_encryption_and_subscriber_decryption(): void
    {
        $service = app(WebPushService::class);
        $subscriber = $this->generateSubscriberMaterial($service);
        $authSecret = random_bytes(16);
        $authBase64Url = $service->base64UrlEncode($authSecret);

        $originalPayload = [
            'title' => 'Permohonan Menunggu Verifikasi',
            'body' => 'Permohonan KLM-PMH-2026-0001 menunggu tindakan Keuangan.',
            'url' => 'https://sigma.local/keuangan/verifikasi',
            'unread_count' => 3,
        ];
        $payloadJson = json_encode($originalPayload, JSON_THROW_ON_ERROR);

        $encrypted = $service->encryptPayload(
            $payloadJson,
            $subscriber['public_key_b64'],
            $authBase64Url
        );

        // Parse header RFC 8291: salt(16) || rs(4) || idlen(1) || keyid(65) || ciphertext || tag(16)
        $this->assertGreaterThan(86 + 16, strlen($encrypted));

        $salt = substr($encrypted, 0, 16);
        $rs = unpack('N', substr($encrypted, 16, 4))[1];
        $idlen = ord($encrypted[20]);
        $serverPub65 = substr($encrypted, 21, 65);
        $ciphertextWithTag = substr($encrypted, 86);
        $ciphertext = substr($ciphertextWithTag, 0, -16);
        $tag = substr($ciphertextWithTag, -16);

        $this->assertSame(4096, $rs);
        $this->assertSame(65, $idlen);
        $this->assertSame("\x04", $serverPub65[0]);

        $serverPubResource = openssl_pkey_get_public($service->rawP256PublicKeyToPem($serverPub65));
        $this->assertNotFalse($serverPubResource);

        $sharedSecret = openssl_pkey_derive($serverPubResource, $subscriber['private_resource'], 32);
        $this->assertSame(32, strlen($sharedSecret));

        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00".$subscriber['public_raw'].$serverPub65."\x01";
        $ikm = hash_hmac('sha256', $keyInfo, $prkKey, true);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        $decryptedPadded = openssl_decrypt(
            $ciphertext,
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        $this->assertNotFalse($decryptedPadded);
        $trimmed = rtrim($decryptedPadded, "\x00");
        $this->assertStringEndsWith("\x02", $trimmed);

        $decryptedJson = substr($trimmed, 0, -1);
        $this->assertSame($originalPayload, json_decode($decryptedJson, true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_vapid_es256_jwt_structure_claims_and_openssl_verify(): void
    {
        $service = app(WebPushService::class);
        $keys = $service->getVapidKeys();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc-123-endpoint';

        $jwt = $service->createVapidJwt(
            $endpoint,
            $keys['public_key'],
            $keys['private_key'],
            'mailto:admin@sigma.local',
            3600
        );

        $parts = explode('.', $jwt);
        $this->assertCount(3, $parts);

        $header = json_decode($service->base64UrlDecode($parts[0]), true, 512, JSON_THROW_ON_ERROR);
        $claims = json_decode($service->base64UrlDecode($parts[1]), true, 512, JSON_THROW_ON_ERROR);
        $rawSignature = $service->base64UrlDecode($parts[2]);

        $this->assertSame(['typ' => 'JWT', 'alg' => 'ES256'], $header);
        $this->assertSame('https://fcm.googleapis.com', $claims['aud']);
        $this->assertSame('mailto:admin@sigma.local', $claims['sub']);
        $this->assertGreaterThan(time(), $claims['exp']);
        $this->assertSame(64, strlen($rawSignature));

        $derSignature = $this->rawEcdsaSignatureToDer($rawSignature);
        $publicPem = $service->rawP256PublicKeyToPem($service->base64UrlDecode($keys['public_key']));
        $publicResource = openssl_pkey_get_public($publicPem);

        $this->assertNotFalse($publicResource);
        $verified = openssl_verify($parts[0].'.'.$parts[1], $derSignature, $publicResource, OPENSSL_ALGO_SHA256);
        $this->assertSame(1, $verified);
    }

    public function test_push_subscription_endpoints_ownership_transfer_and_test_endpoint(): void
    {
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);

        $service = app(WebPushService::class);
        $subscriber = $this->generateSubscriberMaterial($service);
        $authB64 = $service->base64UrlEncode(random_bytes(16));
        $endpoint = 'https://push.example.test/sub/device-1';

        $configRes = $this->actingAs($this->tuUser)->getJson(route('push.config'));
        $configRes->assertOk()
            ->assertJsonStructure([
                'enabled',
                'public_key',
                'subscribed',
                'subscription_count',
                'unread_count',
                'pending_action_count',
            ])
            ->assertJson([
                'enabled' => true,
                'subscribed' => false,
                'subscription_count' => 0,
            ]);

        $subRes = $this->actingAs($this->tuUser)->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => $subscriber['public_key_b64'],
                'auth' => $authB64,
            ],
            'content_encoding' => 'aes128gcm',
        ]);
        $subRes->assertOk()->assertJson([
            'ok' => true,
            'subscription_count' => 1,
        ]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $this->tuUser->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        // Pindah akun pada browser/endpoint yang sama -> kepemilikan berpindah ke user baru
        $transferRes = $this->actingAs($this->financeKadivUser)->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => $subscriber['public_key_b64'],
                'auth' => $authB64,
            ],
        ]);
        $transferRes->assertOk()->assertJson([
            'ok' => true,
            'subscription_count' => 1,
        ]);

        $this->assertSame(0, $this->tuUser->pushSubscriptions()->count());
        $this->assertSame(1, $this->financeKadivUser->pushSubscriptions()->count());

        // Kirim tes push notification ke device terdaftar
        $testRes = $this->actingAs($this->financeKadivUser)->postJson(route('push.test'));
        $testRes->assertOk()->assertJson([
            'ok' => true,
            'sent' => 1,
            'failed' => 0,
            'expired' => 0,
        ]);

        Http::assertSent(function ($request) use ($endpoint) {
            return $request->url() === $endpoint
                && $request->hasHeader('Content-Encoding', 'aes128gcm')
                && str_starts_with((string) $request->header('Authorization')[0], 'vapid t=');
        });

        // Unsubscribe
        $unsubRes = $this->actingAs($this->financeKadivUser)->deleteJson(route('push.unsubscribe'), [
            'endpoint' => $endpoint,
        ]);
        $unsubRes->assertOk()->assertJson([
            'ok' => true,
            'deleted' => 1,
            'subscription_count' => 0,
        ]);
    }

    public function test_push_subscribe_rejects_ssrf_and_non_https_endpoints_with_422(): void
    {
        $service = app(WebPushService::class);
        $subscriber = $this->generateSubscriberMaterial($service);
        $authB64 = $service->base64UrlEncode(random_bytes(16));

        $disallowedEndpoints = [
            'http://push.example.test/sub/insecure',
            'ftp://push.example.test/sub/ftp',
            'https://localhost/sub/local',
            'https://service.localhost/sub/local',
            'https://printer.local/sub/local',
            'https://metadata.internal/sub/internal',
            'https://127.0.0.1/sub/loopback',
            'https://[::1]/sub/ipv6-loopback',
            'https://169.254.169.254/latest/meta-data',
            'https://10.0.0.5/sub/private',
            'https://172.16.0.10/sub/private',
            'https://192.168.1.50/sub/private',
        ];

        foreach ($disallowedEndpoints as $badEndpoint) {
            $response = $this->actingAs($this->tuUser)->postJson(route('push.subscribe'), [
                'endpoint' => $badEndpoint,
                'keys' => [
                    'p256dh' => $subscriber['public_key_b64'],
                    'auth' => $authB64,
                ],
                'content_encoding' => 'aes128gcm',
            ]);

            $response->assertUnprocessable()
                ->assertJsonValidationErrors('endpoint');
        }

        $this->assertSame(0, $this->tuUser->pushSubscriptions()->count());

        // Uji juga pertahanan lapis kedua di WebPushService bila row terlarang sudah ada di DB
        $blockedEndpoint = 'https://169.254.169.254/latest/meta-data';
        PushSubscription::create([
            'user_id' => $this->tuUser->id,
            'endpoint' => $blockedEndpoint,
            'endpoint_hash' => hash('sha256', $blockedEndpoint),
            'public_key' => $subscriber['public_key_b64'],
            'auth_token' => $authB64,
        ]);

        Http::fake();
        $result = $service->sendToUser($this->tuUser, [
            'title' => 'SSRF Test',
            'body' => 'Tidak boleh terkirim',
            'url' => '/dashboard',
        ], ignoreSetting: true);

        $this->assertSame(['sent' => 0, 'failed' => 1, 'expired' => 0], $result);
        Http::assertNothingSent();
    }

    public function test_notification_service_push_delivery_expiry_setting_and_zero_http_when_unsubscribed(): void
    {
        $service = app(WebPushService::class);
        $subMaterial = $this->generateSubscriberMaterial($service);
        $authB64 = $service->base64UrlEncode(random_bytes(16));

        // 1. Jika user belum subscribe -> 0 HTTP request
        Http::fake();
        NotificationService::kirim(
            $this->tuUser,
            'dokumen_menunggu_tindakan',
            ['judul' => 'Tes Tanpa Sub', 'pesan' => 'Tidak ada device', 'url' => '/permohonan'],
            'push_no_sub_1'
        );
        Http::assertNothingSent();

        // 2. Subscribe untuk Keuangan & Petugas TU
        $keuEndpoint = 'https://push.example.test/keuangan-1';
        $tuEndpoint = 'https://push.example.test/tu-expired';

        PushSubscription::create([
            'user_id' => $this->financeKadivUser->id,
            'endpoint' => $keuEndpoint,
            'endpoint_hash' => hash('sha256', $keuEndpoint),
            'public_key' => $subMaterial['public_key_b64'],
            'auth_token' => $authB64,
        ]);
        PushSubscription::create([
            'user_id' => $this->tuUser->id,
            'endpoint' => $tuEndpoint,
            'endpoint_hash' => hash('sha256', $tuEndpoint),
            'public_key' => $subMaterial['public_key_b64'],
            'auth_token' => $authB64,
        ]);

        Http::swap(new HttpFactory);
        Http::fake([
            $keuEndpoint => Http::response('', 201),
            $tuEndpoint => Http::response('Gone', 410),
        ]);

        NotificationService::kirim(
            $this->financeKadivUser,
            'dokumen_menunggu_tindakan',
            ['judul' => 'Antrean Keuangan', 'pesan' => 'Ada pengajuan menunggu verifikasi.', 'url' => route('keuangan.verifikasi')],
            'push_keu_1'
        );

        Http::assertSent(function ($request) use ($keuEndpoint) {
            return $request->url() === $keuEndpoint
                && $request->hasHeader('Content-Encoding', 'aes128gcm')
                && str_starts_with((string) $request->header('Authorization')[0], 'vapid t=');
        });

        $this->assertNotNull(PushSubscription::where('endpoint_hash', hash('sha256', $keuEndpoint))->first()?->last_used_at);

        // HTTP 410 harus menghapus subscription TU otomatis
        NotificationService::kirim(
            $this->tuUser,
            'dokumen_menunggu_tindakan',
            ['judul' => 'Antrean TU', 'pesan' => 'Permohonan menunggu pos anggaran.', 'url' => route('permohonan.index')],
            'push_tu_1'
        );
        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint_hash' => hash('sha256', $tuEndpoint),
        ]);

        // 3. Jika setting notifikasi.browser_push_aktif = nonaktif -> tidak mengirim HTTP push
        Setting::set('notifikasi.browser_push_aktif', 'nonaktif');
        Http::swap(new HttpFactory);
        Http::fake();

        NotificationService::kirim(
            $this->financeKadivUser,
            'dokumen_menunggu_tindakan',
            ['judul' => 'Harus Skip', 'pesan' => 'Setting nonaktif', 'url' => route('dashboard')],
            'push_disabled_1'
        );

        Http::assertNothingSent();
    }

    public function test_pending_action_counter_calculates_deduplicated_counts_across_roles(): void
    {
        $counter = app(PendingActionCounter::class);
        $counter->clearCache();

        // 1. Permohonan menunggu_tu -> dihitung untuk TU di permohonan & verifikasi_keuangan, total = 1 (terdeduplikasi)
        $pmhTu = Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-9001',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->staffUser->id,
            'pengusul_id' => $this->staffUser->id,
            'kode_anggaran_id' => null,
            'program' => 'Program Test',
            'nama_kegiatan' => 'Menunggu Pos Anggaran TU',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'menunggu_tu',
            'total_diminta' => 1500000,
        ]);

        // 2. Permohonan menunggu_kadiv -> dihitung untuk Kadiv di permohonan
        $pmhKadiv = Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-9002',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Test',
            'nama_kegiatan' => 'Menunggu Kadiv',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'menunggu_kadiv',
            'total_diminta' => 1000000,
        ]);

        // 3. Permohonan diketahui_kadiv -> dihitung untuk Keuangan di permohonan & verifikasi_keuangan (terdeduplikasi)
        $pmhKeuangan = Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-9003',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->managerUser->id,
            'pengusul_id' => $this->managerUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Test',
            'nama_kegiatan' => 'Menunggu Keuangan',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'diketahui_kadiv',
            'total_diminta' => 3000000,
        ]);

        // 4. UMP masuk antrean Verifikasi Keuangan
        $pmhCair = $this->createApprovedPermohonanAndUmp();
        $ump = $pmhCair->pencairan->ump;
        $umpWorkflow = new UmpWorkflow;
        $umpWorkflow->saveItems($ump, [
            [
                'tgl' => now()->toDateString(),
                'rincian' => 'Belanja Kegiatan',
                'no_bukti' => 'NB-01',
                'jumlah' => 2000000,
            ],
        ]);
        $umpWorkflow->submitByPj($ump, $this->supervisorUser);
        $umpWorkflow->approve($ump, $this->kadivUser); // status -> ttd_manager_keuangan, verifikasi_keuangan_at = null

        // 5. Pending TTD digital untuk Manager Unit pada permohonan yang disetujui via TU proxy
        $pmhProxy = $this->createPermohonanApprovedViaTuProxy();

        // Verifikasi hitungan Petugas TU
        $tuCounts = $counter->forUser($this->tuUser);
        $this->assertSame(3, $tuCounts['permohonan']); // pmhTu + pmhKadiv + pmhKeuangan
        $this->assertSame(3, $tuCounts['verifikasi_keuangan']); // pmhTu + pmhKeuangan + ump (pending verifikasi)
        $this->assertSame(0, $tuCounts['ump']); // UMP di ttd_manager_keuangan tanpa verifikasi_keuangan_at tidak bisa di-approve TU
        $this->assertSame(0, $tuCounts['pending_signatures']);
        $this->assertSame(4, $tuCounts['total']); // pmhTu, pmhKadiv, pmhKeuangan, ump (terdeduplikasi!)

        // Verifikasi hitungan Keuangan (Kadiv Keuangan)
        $counter->clearCache();
        $keuCounts = $counter->forUser($this->financeKadivUser);
        $this->assertSame(1, $keuCounts['permohonan']); // pmhKeuangan
        $this->assertSame(2, $keuCounts['verifikasi_keuangan']); // pmhKeuangan + ump
        $this->assertSame(0, $keuCounts['ump']); // ump masih menunggu verifikasi keuangan sebelum ttd_manager_keuangan
        $this->assertSame(0, $keuCounts['pending_signatures']);
        $this->assertSame(2, $keuCounts['total']); // pmhKeuangan + ump (terdeduplikasi)

        // Verifikasi hitungan Kadiv Sekretariat (pmhKadiv)
        $counter->clearCache();
        $kadivCounts = $counter->forUser($this->kadivUser);
        $this->assertSame(1, $kadivCounts['permohonan']); // pmhKadiv
        $this->assertSame(0, $kadivCounts['verifikasi_keuangan']);
        $this->assertSame(0, $kadivCounts['ump']);
        $this->assertSame(0, $kadivCounts['pending_signatures']);
        $this->assertSame(1, $kadivCounts['total']);

        // Verifikasi hitungan Manager Unit (pending signature pada pmhProxy)
        $counter->clearCache();
        $managerCounts = $counter->forUser($this->managerUser);
        $this->assertSame(1, $managerCounts['permohonan']);
        $this->assertSame(0, $managerCounts['verifikasi_keuangan']);
        $this->assertSame(0, $managerCounts['ump']);
        $this->assertSame(1, $managerCounts['pending_signatures']);
        $this->assertSame(1, $managerCounts['total']);
        $this->assertNotNull($pmhProxy->id);
    }

    public function test_pending_action_counter_and_ui_badges_for_keuangan_kadiv_and_manager_with_signature(): void
    {
        $counter = app(PendingActionCounter::class);
        $counter->clearCache();

        Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-9101',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->staffUser->id,
            'pengusul_id' => $this->staffUser->id,
            'kode_anggaran_id' => null,
            'program' => 'Program Test',
            'nama_kegiatan' => 'Menunggu TU',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'menunggu_tu',
            'total_diminta' => 1500000,
        ]);

        Permohonan::create([
            'no_pengajuan' => 'KLM-PMH-2026-9102',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->managerUser->id,
            'pengusul_id' => $this->managerUser->id,
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Test',
            'nama_kegiatan' => 'Menunggu Keuangan',
            'tgl_mulai' => now()->toDateString(),
            'sumber_dana_id' => $this->sumberDana->id,
            'status' => 'diketahui_kadiv',
            'total_diminta' => 3000000,
        ]);

        $pmhCair = $this->createApprovedPermohonanAndUmp();
        $ump = $pmhCair->pencairan->ump;
        $umpWorkflow = new UmpWorkflow;
        $umpWorkflow->saveItems($ump, [
            [
                'tgl' => now()->toDateString(),
                'rincian' => 'Belanja Kegiatan',
                'no_bukti' => 'NB-02',
                'jumlah' => 2000000,
            ],
        ]);
        $umpWorkflow->submitByPj($ump, $this->supervisorUser);
        $umpWorkflow->approve($ump, $this->kadivUser);

        $this->createPermohonanApprovedViaTuProxy();

        // Cek Kadiv Keuangan: 1 permohonan + 1 verifikasi UMP => total 2 (pmhKeuangan terdeduplikasi)
        $keuCounts = $counter->forUser($this->financeKadivUser);
        $this->assertSame(1, $keuCounts['permohonan']);
        $this->assertSame(2, $keuCounts['verifikasi_keuangan']);
        $this->assertSame(0, $keuCounts['ump']);
        $this->assertSame(0, $keuCounts['pending_signatures']);
        $this->assertSame(2, $keuCounts['total']);

        // Cek Manager Unit: 1 pending signature pada pmhProxy
        $managerCounts = $counter->forUser($this->managerUser);
        $this->assertSame(1, $managerCounts['permohonan']);
        $this->assertSame(0, $managerCounts['verifikasi_keuangan']);
        $this->assertSame(0, $managerCounts['ump']);
        $this->assertSame(1, $managerCounts['pending_signatures']);
        $this->assertSame(1, $managerCounts['total']);

        // Cek tampilan Topbar & Sidebar & Manifest untuk Keuangan
        $counter->clearCache();
        $response = $this->actingAs($this->financeKadivUser)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('manifest.webmanifest')
            ->assertSee('2', false)
            ->assertSee('Perlu Tindak Lanjut');

        // Cek Pengaturan Browser Push & NotificationBell polling
        Livewire::actingAs($this->adminUser)
            ->test(PengaturanIndex::class)
            ->set('values.notifikasi.browser_push_aktif', 'nonaktif')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('nonaktif', Setting::get('notifikasi.browser_push_aktif'));

        Livewire::actingAs($this->financeKadivUser)
            ->test(NotificationBell::class)
            ->assertSet('pendingActionCount', 2)
            ->assertSeeHtml('wire:poll.45s')
            ->assertDispatched('sigma-badge-updated')
            ->call('toggleDropdown')
            ->assertSee('Notifikasi Browser');
    }

    private function createPermohonanApprovedViaTuProxy(): Permohonan
    {
        $permohonan = Permohonan::create([
            'no_pengajuan' => '',
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Proxy TU',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'sumber_dana_id' => $this->sumberDana->id,
            'nama_kegiatan' => 'Kegiatan Proxy TTD '.uniqid(),
            'latar_belakang' => 'Pengujian TTD Digital',
            'total_diminta' => 1200000,
            'status' => 'draft',
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDay()->toDateString(),
        ]);

        PermohonanItem::create([
            'permohonan_id' => $permohonan->id,
            'uraian' => 'Item Proxy',
            'volume' => 1,
            'satuan' => 'Paket',
            'harga_satuan' => 1200000,
            'jumlah_diminta' => 1200000,
        ]);

        $workflow = new PermohonanWorkflow;
        $workflow->submit($permohonan);
        // TU approve tahap atasan -> expected_signer_id = managerUser (pending_confirmation)
        $workflow->approve($permohonan, $this->tuUser);
        $workflow->approve($permohonan, $this->kadivUser);
        $workflow->approve($permohonan, $this->financeKadivUser);

        return $permohonan->fresh();
    }

    private function createApprovedPermohonanAndUmp(): Permohonan
    {
        $permohonan = Permohonan::create([
            'no_pengajuan' => '',
            'kode_anggaran_id' => $this->leafNode->id,
            'program' => 'Program Operasional',
            'unit_id' => $this->unitKlm->id,
            'user_id' => $this->supervisorUser->id,
            'pengusul_id' => $this->supervisorUser->id,
            'sumber_dana_id' => $this->sumberDana->id,
            'nama_kegiatan' => 'Kegiatan Ump Test '.uniqid(),
            'latar_belakang' => 'Pengujian UMP',
            'total_diminta' => 2000000,
            'status' => 'draft',
            'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addDay()->toDateString(),
        ]);

        PermohonanItem::create([
            'permohonan_id' => $permohonan->id,
            'uraian' => 'Item Belanja',
            'volume' => 1,
            'satuan' => 'Paket',
            'harga_satuan' => 2000000,
            'jumlah_diminta' => 2000000,
        ]);

        $workflow = new PermohonanWorkflow;
        $workflow->submit($permohonan);
        $workflow->approve($permohonan, $this->managerUser);
        $workflow->approve($permohonan, $this->kadivUser);
        $workflow->approve($permohonan, $this->financeKadivUser);
        Storage::fake('local');
        $workflow->cairkan($permohonan, $this->financeKadivUser, [
            'no_ppd' => 'PPD-TEST-'.random_int(1000, 9999),
            'tgl_cair' => now()->toDateString(),
            'bukti_transfer' => UploadedFile::fake()->create('bukti-tf.pdf', 100, 'application/pdf'),
        ]);

        return $permohonan->fresh(['pencairan.ump']);
    }

    /**
     * @return array{private_resource: \OpenSSLAsymmetricKey, public_raw: string, public_key_b64: string}
     */
    private function generateSubscriberMaterial(WebPushService $service): array
    {
        $cfg = $service->resolveOpenSslConfig();
        try {
            $key = openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $cfg['config'],
            ]);
            $this->assertNotFalse($key);

            $details = openssl_pkey_get_details($key);
            $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            $rawPub = "\x04".$x.$y;

            return [
                'private_resource' => $key,
                'public_raw' => $rawPub,
                'public_key_b64' => $service->base64UrlEncode($rawPub),
            ];
        } finally {
            if (($cfg['is_temp'] ?? false) && is_file($cfg['config'])) {
                @unlink($cfg['config']);
            }
        }
    }

    private function rawEcdsaSignatureToDer(string $raw): string
    {
        $r = $this->encodeDerInteger(substr($raw, 0, 32));
        $s = $this->encodeDerInteger(substr($raw, 32, 32));
        $seq = $r.$s;

        return "\x30".chr(strlen($seq)).$seq;
    }

    private function encodeDerInteger(string $unsignedBytes): string
    {
        $trimmed = ltrim($unsignedBytes, "\x00");
        if ($trimmed === '') {
            $trimmed = "\x00";
        }
        if ((ord($trimmed[0]) & 0x80) !== 0) {
            $trimmed = "\x00".$trimmed;
        }

        return "\x02".chr(strlen($trimmed)).$trimmed;
    }
}
