<?php

namespace App\Console\Commands;

use App\Services\BusinessNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class SendBusinessNotifications extends Command
{
    protected $signature = 'notifications:send {--limit=20}';

    protected $description = 'Kirim antrean email dan WhatsApp serta buat pengingat trial';

    public function handle(BusinessNotifications $notifications): int
    {
        if (! config('notifications.enabled')) {
            $this->info('Notifikasi dinonaktifkan.');

            return self::SUCCESS;
        }
        $lock = Cache::lock('business-notifications', 600);
        if (! $lock->get()) {
            return self::SUCCESS;
        }
        try {
            $notifications->reminders();
            $channels = config('notifications.whatsapp_enabled') ? ['email', 'whatsapp'] : ['email'];
            $items = DB::table('notification_outbox')->whereNull('sent_at')
                ->whereNull('cancelled_at')->whereIn('channel', $channels)
                ->where('attempts', '<', 10)->where('available_at', '<=', now())
                ->orderBy('id')->limit(min(20, max(1, (int) $this->option('limit'))))->get();
            foreach ($items as $item) {
                try {
                    if ($item->reminder_days !== null && ! $notifications->reminderIsCurrent($item)) {
                        DB::table('notification_outbox')->where('id', $item->id)->update([
                            'cancelled_at' => now(), 'updated_at' => now(),
                        ]);

                        continue;
                    }
                    if ($item->channel === 'email') {
                        if (in_array(config('mail.default'), ['log', 'array'])) {
                            throw new \RuntimeException('Configure a delivery mailer');
                        }
                        config(['mail.mailers.smtp.timeout' => 15]);
                        Mail::raw($item->body, fn ($message) => $message->to($item->recipient)->subject($item->subject));
                    } else {
                        $url = config('notifications.gateway_url');
                        $token = config('notifications.gateway_token');
                        if (! $url || ! $token) {
                            throw new \RuntimeException('Gateway not configured');
                        }
                        $response = Http::withToken($token)->acceptJson()->withoutRedirecting()
                            ->connectTimeout(5)->timeout(15)
                            ->post(rtrim($url, '/').'/send', [
                                'id' => $item->dedup_key, 'phone' => $item->recipient,
                                'text' => $item->subject."\n\n".$item->body,
                            ])->throw();
                        if (! $response->successful() || ! in_array($response->json('status'), ['sent', 'already_processed'], true)) {
                            throw new \UnexpectedValueException('Gateway did not confirm delivery');
                        }
                    }
                    DB::table('notification_outbox')->where('id', $item->id)->update([
                        'sent_at' => now(), 'last_error' => null, 'updated_at' => now(),
                    ]);
                } catch (\Throwable $e) {
                    DB::table('notification_outbox')->where('id', $item->id)->update([
                        'attempts' => $item->attempts + 1,
                        'available_at' => now()->addMinutes(min(360, 2 ** ($item->attempts + 1))),
                        'last_error' => class_basename($e), 'updated_at' => now(),
                    ]);
                    $this->warn("Pengiriman #$item->id gagal; lihat attempts/last_error pada notification_outbox.");
                }
            }
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }
}
