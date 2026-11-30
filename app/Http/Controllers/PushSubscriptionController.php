<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\PendingActionCounter;
use App\Services\WebPushService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function config(
        Request $request,
        WebPushService $webPushService,
        PendingActionCounter $pendingActionCounter,
    ): JsonResponse {
        $user = $request->user();
        $keys = $webPushService->getVapidKeys();
        $subscriptionCount = $user->pushSubscriptions()->count();
        $pending = $pendingActionCounter->forUser($user);

        return response()->json([
            'enabled' => $webPushService->isEnabled(),
            'public_key' => $keys['public_key'],
            'subscribed' => $subscriptionCount > 0,
            'subscription_count' => $subscriptionCount,
            'unread_count' => $user->unreadNotifications()->count(),
            'pending_action_count' => $pending['total'],
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => [
                'required',
                'url',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! WebPushService::isAllowedPushEndpoint($value)) {
                        $fail('Endpoint push subscription harus menggunakan HTTPS dan bukan alamat jaringan internal.');
                    }
                },
            ],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);

        $user = $request->user();
        $endpoint = $validated['endpoint'];
        $endpointHash = hash('sha256', $endpoint);

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 255) ?: null,
            ]
        );

        return response()->json([
            'ok' => true,
            'id' => $subscription->id,
            'subscription_count' => $user->pushSubscriptions()->count(),
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['nullable', 'url', 'max:2048'],
        ]);

        $user = $request->user();
        $query = $user->pushSubscriptions();

        if (! empty($validated['endpoint'])) {
            $query->where('endpoint_hash', hash('sha256', $validated['endpoint']));
        }

        $deleted = $query->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
            'subscription_count' => $user->pushSubscriptions()->count(),
        ]);
    }

    public function test(Request $request, WebPushService $webPushService): JsonResponse
    {
        $user = $request->user();
        $subscriptionCount = $user->pushSubscriptions()->count();

        if ($subscriptionCount === 0) {
            return response()->json([
                'ok' => false,
                'sent' => 0,
                'failed' => 0,
                'expired' => 0,
                'message' => 'Perangkat ini belum terdaftar untuk notifikasi browser. Klik "Aktifkan Notifikasi" terlebih dahulu.',
            ], 422);
        }

        $payload = [
            'title' => 'Tes Notifikasi SIGMA',
            'body' => "Halo {$user->name}, notifikasi background browser Anda sudah aktif dan siap menerima pengingat pengajuan.",
            'url' => route('profile'),
            'tag' => 'sigma-test-notification',
            'type' => 'test',
            'unread_count' => $user->unreadNotifications()->count(),
            'require_interaction' => false,
        ];

        $result = $webPushService->sendToUser($user, $payload, ignoreSetting: true);
        $ok = $result['sent'] > 0;

        $message = $ok
            ? "Tes notifikasi berhasil dikirim ke {$result['sent']} perangkat."
            : ($result['expired'] > 0
                ? 'Langganan push perangkat sudah kedaluwarsa dan dihapus. Silakan aktifkan ulang notifikasi.'
                : 'Gagal mengirim tes notifikasi ke push service browser.');

        return response()->json([
            'ok' => $ok,
            'sent' => $result['sent'],
            'failed' => $result['failed'],
            'expired' => $result['expired'],
            'message' => $message,
        ], $ok ? 200 : 502);
    }
}
