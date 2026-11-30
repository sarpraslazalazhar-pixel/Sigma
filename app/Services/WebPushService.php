<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class WebPushService
{
    private const SPKI_P256_PREFIX_HEX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /**
     * Selesaikan path openssl.cnf yang valid di Windows/Linux agar openssl_pkey_new tidak gagal.
     *
     * @return array{config: string, is_temp: bool}
     */
    public function resolveOpenSslConfig(): array
    {
        $envConf = getenv('OPENSSL_CONF');
        if (is_string($envConf) && $envConf !== '' && is_file($envConf)) {
            return [
                'config' => $envConf,
                'is_temp' => false,
            ];
        }

        $phpSslConf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($phpSslConf)) {
            return [
                'config' => $phpSslConf,
                'is_temp' => false,
            ];
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'sigma_openssl_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat file konfigurasi OpenSSL sementara.');
        }

        $content = "HOME = .\n[req]\ndefault_bits = 2048\ndistinguished_name = req_dn\n[req_dn]\n";
        if (file_put_contents($tempFile, $content) === false) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal menulis file konfigurasi OpenSSL sementara.');
        }

        return [
            'config' => $tempFile,
            'is_temp' => true,
        ];
    }

    /**
     * Hapus file konfigurasi OpenSSL sementara apabila dibuat oleh resolveOpenSslConfig().
     *
     * @param  array{config: string, is_temp: bool}  $openSslConfig
     */
    protected function cleanupOpenSslConfig(array $openSslConfig): void
    {
        if (($openSslConfig['is_temp'] ?? false) && ! empty($openSslConfig['config']) && is_file($openSslConfig['config'])) {
            @unlink($openSslConfig['config']);
        }
    }

    /**
     * Periksa apakah fitur notifikasi browser push diaktifkan secara global di pengaturan sistem.
     */
    public function isEnabled(): bool
    {
        $setting = Setting::get('notifikasi.browser_push_aktif', 'aktif');

        return $setting === 'aktif' || $setting === true || $setting === 1 || $setting === '1';
    }

    /**
     * Ambil pasangan kunci VAPID dari config atau tabel settings (auto-generate sekali bila belum ada).
     *
     * @return array{public_key: string, private_key: string, subject: string}
     */
    public function getVapidKeys(bool $forceRegenerate = false): array
    {
        $subject = (string) (config('services.webpush.subject') ?: 'mailto:admin@sigma.local');

        if (! $forceRegenerate) {
            $configPublic = trim((string) config('services.webpush.public_key', ''));
            $configPrivate = trim((string) config('services.webpush.private_key', ''));

            if ($configPublic !== '' && $configPrivate !== '') {
                return [
                    'public_key' => $configPublic,
                    'private_key' => $configPrivate,
                    'subject' => $subject,
                ];
            }

            $storedPublic = trim((string) Setting::get('webpush.vapid_public_key', ''));
            $storedPrivateRaw = (string) Setting::get('webpush.vapid_private_key', '');
            $storedPrivate = $this->decryptStoredPrivateKey($storedPrivateRaw);

            if ($storedPublic !== '' && $storedPrivate !== '') {
                return [
                    'public_key' => $storedPublic,
                    'private_key' => $storedPrivate,
                    'subject' => $subject,
                ];
            }
        }

        $pair = $this->generateVapidKeyPair();
        Setting::set('webpush.vapid_public_key', $pair['public_key']);
        Setting::set('webpush.vapid_private_key', Crypt::encryptString($pair['private_key']));

        return [
            'public_key' => $pair['public_key'],
            'private_key' => $pair['private_key'],
            'subject' => $subject,
        ];
    }

    /**
     * Generate pasangan kunci EC prime256v1 (P-256) untuk VAPID dalam format base64url.
     *
     * @return array{public_key: string, private_key: string}
     */
    public function generateVapidKeyPair(): array
    {
        $openSslConfig = $this->resolveOpenSslConfig();

        try {
            $key = openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $openSslConfig['config'],
            ]);

            if ($key === false) {
                throw new RuntimeException('Gagal menghasilkan kunci EC prime256v1 untuk VAPID.');
            }

            $details = openssl_pkey_get_details($key);
            if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
                throw new RuntimeException('Detail kunci EC prime256v1 tidak lengkap.');
            }

            $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            $d = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

            $rawPublic = "\x04".$x.$y;

            return [
                'public_key' => $this->base64UrlEncode($rawPublic),
                'private_key' => $this->base64UrlEncode($d),
            ];
        } finally {
            $this->cleanupOpenSslConfig($openSslConfig);
        }
    }

    /**
     * Buat JWT VAPID (RFC 8292) bertanda tangan ES256 untuk endpoint push tertentu.
     */
    public function createVapidJwt(
        string $endpoint,
        string $publicKey,
        string $privateKey,
        string $subject,
        int $ttl = 43200,
    ): string {
        $parsed = parse_url($endpoint);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new RuntimeException('Endpoint push subscription tidak valid.');
        }

        $aud = $parsed['scheme'].'://'.$parsed['host'];
        if (! empty($parsed['port'])) {
            $aud .= ':'.$parsed['port'];
        }

        $header = $this->base64UrlEncode((string) json_encode([
            'typ' => 'JWT',
            'alg' => 'ES256',
        ], JSON_UNESCAPED_SLASHES));

        $claims = $this->base64UrlEncode((string) json_encode([
            'aud' => $aud,
            'exp' => time() + $ttl,
            'sub' => $subject,
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header.'.'.$claims;
        $pem = $this->convertVapidPrivateKeyToPem($privateKey, $publicKey);
        $privateKeyResource = openssl_pkey_get_private($pem);

        if ($privateKeyResource === false) {
            throw new RuntimeException('Kunci privat VAPID tidak dapat dimuat oleh OpenSSL.');
        }

        $derSignature = '';
        if (! openssl_sign($signingInput, $derSignature, $privateKeyResource, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani token VAPID ES256.');
        }

        $rawSignature = $this->derSignatureToRaw($derSignature);

        return $signingInput.'.'.$this->base64UrlEncode($rawSignature);
    }

    /**
     * Enkripsi payload JSON menggunakan standar RFC 8291 (aes128gcm) untuk Web Push.
     */
    public function encryptPayload(
        string $payloadJson,
        string $userPublicKeyBase64Url,
        string $userAuthBase64Url,
    ): string {
        $userPublicKey = $this->base64UrlDecode($userPublicKeyBase64Url);
        if (strlen($userPublicKey) !== 65 || $userPublicKey[0] !== "\x04") {
            throw new RuntimeException('Public key P-256 subscriber harus 65 byte uncompressed.');
        }

        $authSecret = $this->base64UrlDecode($userAuthBase64Url);
        if (strlen($authSecret) !== 16) {
            throw new RuntimeException('Auth token subscriber harus 16 byte.');
        }

        $openSslConfig = $this->resolveOpenSslConfig();

        try {
            $ephemeralPrivateKey = openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $openSslConfig['config'],
            ]);

            if ($ephemeralPrivateKey === false) {
                throw new RuntimeException('Gagal membuat kunci ephemeral ECDH P-256.');
            }

            $ephemeralDetails = openssl_pkey_get_details($ephemeralPrivateKey);
            if (! is_array($ephemeralDetails) || ! isset($ephemeralDetails['ec']['x'], $ephemeralDetails['ec']['y'])) {
                throw new RuntimeException('Detail kunci ephemeral ECDH tidak valid.');
            }

            $localPublicKey = "\x04"
                .str_pad($ephemeralDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                .str_pad($ephemeralDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

            $subscriberPublicKeyPem = $this->rawP256PublicKeyToPem($userPublicKey);
            $subscriberPublicKey = openssl_pkey_get_public($subscriberPublicKeyPem);
            if ($subscriberPublicKey === false) {
                throw new RuntimeException('Gagal memuat public key subscriber ke OpenSSL.');
            }

            $sharedSecret = openssl_pkey_derive($subscriberPublicKey, $ephemeralPrivateKey, 32);
            if ($sharedSecret === false || strlen($sharedSecret) !== 32) {
                throw new RuntimeException('Gagal menurunkan shared secret ECDH.');
            }
        } finally {
            $this->cleanupOpenSslConfig($openSslConfig);
        }

        $salt = random_bytes(16);

        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00".$userPublicKey.$localPublicKey."\x01";
        $ikm = hash_hmac('sha256', $keyInfo, $prkKey, true);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        $tag = '';
        $ciphertext = openssl_encrypt(
            $payloadJson."\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Gagal mengenkripsi payload Web Push dengan AES-128-GCM.');
        }

        $recordSize = pack('N', 4096);
        $keyIdLength = chr(65);

        return $salt.$recordSize.$keyIdLength.$localPublicKey.$ciphertext.$tag;
    }

    /**
     * Kirim notifikasi Web Push ke seluruh perangkat terdaftar milik pengguna.
     *
     * @param  array<string, mixed>  $payload
     * @return array{sent: int, failed: int, expired: int}
     */
    public function sendToUser(User $user, array $payload, bool $ignoreSetting = false): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'expired' => 0];

        if (! $ignoreSetting && ! $this->isEnabled()) {
            return $result;
        }

        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return $result;
        }

        $keys = $this->getVapidKeys();
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        foreach ($subscriptions as $subscription) {
            $outcome = $this->sendToSubscription($subscription, $payloadJson, $keys);
            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * Bangun payload notifikasi standar untuk dikirim ke Service Worker.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     title: string,
     *     body: string,
     *     url: string,
     *     tag: string,
     *     type: string,
     *     unread_count: int,
     *     require_interaction: bool,
     * }
     */
    public function buildPayloadFromNotification(User $recipient, string $type, array $data): array
    {
        $title = trim((string) ($data['judul'] ?? ''));
        if ($title === '') {
            $title = match ($type) {
                'ump_tenggat' => ($data['status_tenggat'] ?? '') === 'lewat'
                    ? 'Laporan Melewati Jatuh Tempo'
                    : 'Pengingat Jatuh Tempo Laporan',
                'permohonan_tertunda' => 'Permohonan Dana Menunggu Tindakan',
                'dokumen_menunggu_tindakan' => 'Dokumen Menunggu Tindakan',
                'dokumen_diputuskan' => 'Pembaruan Status Pengajuan',
                'konfirmasi_tanda_tangan' => 'Konfirmasi Tanda Tangan Digital',
                'reminder_tanda_tangan' => 'Pengingat Tanda Tangan Digital',
                'anggaran_berubah_status' => 'Peringatan Status Anggaran',
                default => 'Notifikasi SIGMA',
            };
        }

        $body = trim((string) ($data['pesan'] ?? ''));
        if ($body === '') {
            $body = 'Anda memiliki pembaruan baru di sistem SIGMA.';
        }

        $url = trim((string) ($data['url'] ?? ''));
        if ($url === '') {
            $url = route('dashboard');
        }

        $jenis = (string) ($data['jenis'] ?? $type);
        $entityId = (string) ($data['entity_id'] ?? $data['ump_id'] ?? 'general');
        $tag = "sigma-{$jenis}-{$entityId}";

        return [
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'tag' => $tag,
            'type' => $type,
            'unread_count' => $recipient->unreadNotifications()->count(),
            'require_interaction' => in_array($type, [
                'dokumen_menunggu_tindakan',
                'permohonan_tertunda',
                'ump_tenggat',
                'konfirmasi_tanda_tangan',
                'reminder_tanda_tangan',
            ], true),
        ];
    }

    /**
     * Konversi kunci privat VAPID (32-byte base64url atau PEM) menjadi format PEM SEC1.
     */
    public function convertVapidPrivateKeyToPem(string $privateKey, string $publicKey): string
    {
        if (str_contains($privateKey, 'BEGIN ') && str_contains($privateKey, 'PRIVATE KEY')) {
            return $privateKey;
        }

        $d = $this->base64UrlDecode($privateKey);
        $pub = $this->base64UrlDecode($publicKey);

        if (strlen($d) !== 32) {
            throw new RuntimeException('Kunci privat VAPID harus 32 byte.');
        }

        if (strlen($pub) !== 65 || $pub[0] !== "\x04") {
            throw new RuntimeException('Kunci publik VAPID harus 65 byte uncompressed.');
        }

        $sec1Der = hex2bin('30770201010420')
            .$d
            .hex2bin('a00a06082a8648ce3d030107a144034200')
            .$pub;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            .chunk_split(base64_encode($sec1Der), 64, "\n")
            ."-----END EC PRIVATE KEY-----\n";
    }

    /**
     * Konversi public key P-256 raw (65-byte uncompressed) menjadi format SPKI PEM.
     */
    public function rawP256PublicKeyToPem(string $rawPublic65): string
    {
        if (strlen($rawPublic65) !== 65 || $rawPublic65[0] !== "\x04") {
            throw new RuntimeException('Kunci publik P-256 harus 65 byte uncompressed.');
        }

        $spkiDer = hex2bin(self::SPKI_P256_PREFIX_HEX).$rawPublic65;

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($spkiDer), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Data base64url tidak valid.');
        }

        return $decoded;
    }

    /**
     * Periksa apakah URL endpoint push subscription aman dan diizinkan (HTTPS & bukan host internal/loopback).
     */
    public static function isAllowedPushEndpoint(string $endpoint): bool
    {
        $parsed = parse_url(trim($endpoint));
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if ($scheme !== 'https') {
            return false;
        }

        $host = strtolower(trim((string) ($parsed['host'] ?? '')));
        if ($host === '') {
            return false;
        }

        $unbracketedHost = trim($host, '[]');
        $normalizedHost = rtrim($unbracketedHost, '.');

        if (
            $normalizedHost === ''
            || $normalizedHost === 'localhost'
            || str_ends_with($normalizedHost, '.localhost')
            || str_ends_with($normalizedHost, '.local')
            || str_ends_with($normalizedHost, '.internal')
        ) {
            return false;
        }

        if (filter_var($unbracketedHost, FILTER_VALIDATE_IP) !== false) {
            return filter_var(
                $unbracketedHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;
        }

        return true;
    }

    /**
     * @param  array{public_key: string, private_key: string, subject: string}  $keys
     * @return 'sent'|'failed'|'expired'
     */
    protected function sendToSubscription(PushSubscription $subscription, string $payloadJson, array $keys): string
    {
        if (! self::isAllowedPushEndpoint($subscription->endpoint)) {
            Log::warning("Melewati pengiriman browser push ke endpoint tidak diizinkan pada subscription #{$subscription->id}.");

            return 'failed';
        }

        try {
            $encryptedBody = $this->encryptPayload(
                $payloadJson,
                $subscription->public_key,
                $subscription->auth_token
            );

            $jwt = $this->createVapidJwt(
                $subscription->endpoint,
                $keys['public_key'],
                $keys['private_key'],
                $keys['subject']
            );

            $response = Http::timeout(5)
                ->connectTimeout(3)
                ->withHeaders([
                    'Authorization' => "vapid t={$jwt}, k={$keys['public_key']}",
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => '86400',
                    'Urgency' => 'high',
                ])
                ->withBody($encryptedBody, 'application/octet-stream')
                ->post($subscription->endpoint);

            if (in_array($response->status(), [404, 410], true)) {
                $subscription->delete();

                return 'expired';
            }

            if ($response->successful()) {
                $subscription->forceFill(['last_used_at' => now()])->save();

                return 'sent';
            }

            Log::warning("Gagal mengirim browser push (HTTP {$response->status()}) ke subscription #{$subscription->id}.");

            return 'failed';
        } catch (Throwable $e) {
            Log::warning("Exception pengiriman browser push ke subscription #{$subscription->id}: {$e->getMessage()}");

            return 'failed';
        }
    }

    protected function decryptStoredPrivateKey(string $stored): string
    {
        $trimmed = trim($stored);
        if ($trimmed === '') {
            return '';
        }

        try {
            return trim(Crypt::decryptString($trimmed));
        } catch (DecryptException) {
            // Fallback aman apabila tersimpan plain base64url / PEM secara manual
            if (str_contains($trimmed, 'BEGIN ') || preg_match('/^[A-Za-z0-9\-_]{40,}$/', $trimmed) === 1) {
                return $trimmed;
            }

            return '';
        }
    }

    protected function derSignatureToRaw(string $der): string
    {
        $len = strlen($der);
        if ($len < 8 || ord($der[0]) !== 0x30) {
            throw new RuntimeException('Format tanda tangan DER ECDSA tidak valid.');
        }

        $offset = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $lenBytes = ord($der[1]) & 0x7F;
            $offset = 2 + $lenBytes;
        }

        if ($offset >= $len || ord($der[$offset]) !== 0x02) {
            throw new RuntimeException('Komponen R tanda tangan DER tidak ditemukan.');
        }

        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;

        if ($offset >= $len || ord($der[$offset]) !== 0x02) {
            throw new RuntimeException('Komponen S tanda tangan DER tidak ditemukan.');
        }

        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);

        $r32 = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s32 = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        if (strlen($r32) > 32) {
            $r32 = substr($r32, -32);
        }
        if (strlen($s32) > 32) {
            $s32 = substr($s32, -32);
        }

        return $r32.$s32;
    }
}
