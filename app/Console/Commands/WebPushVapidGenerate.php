<?php

namespace App\Console\Commands;

use App\Services\WebPushService;
use Illuminate\Console\Command;

class WebPushVapidGenerate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webpush:vapid {--force : Buat ulang pasangan kunci VAPID baru di tabel settings}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lihat atau buat pasangan kunci VAPID (ES256 P-256) untuk Web Push Notification.';

    public function handle(WebPushService $webPushService): int
    {
        $force = (bool) $this->option('force');
        $keys = $webPushService->getVapidKeys($force);

        $this->info($force
            ? 'Pasangan kunci VAPID baru berhasil dibuat dan disimpan ke tabel settings.'
            : 'Kunci VAPID aktif berhasil dimuat:');

        $this->line('');
        $this->line('WEBPUSH_VAPID_PUBLIC_KEY='.$keys['public_key']);
        $this->line('WEBPUSH_VAPID_PRIVATE_KEY='.$keys['private_key']);
        $this->line('WEBPUSH_VAPID_SUBJECT='.$keys['subject']);
        $this->line('');

        return Command::SUCCESS;
    }
}
