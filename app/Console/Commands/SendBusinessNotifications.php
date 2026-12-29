<?php

namespace App\Console\Commands;

use App\Services\BusinessNotifications;
use App\Services\WhatsAppGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendBusinessNotifications extends Command
{
    protected $signature = 'notifications:send {--limit=20}';

    protected $description = 'Kirim antrean email dan WhatsApp serta buat pengingat trial';

    public function handle(BusinessNotifications $notifications, WhatsAppGateway $gateway): int
    {
        Cache::put('notifications.last_run', now()->timestamp, now()->addDays(7));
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
                        $email = json_decode($item->body, true);
                        $address = fn ($message) => $message->to($item->recipient)->subject($item->subject);
                        if (($email['tokaku_email'] ?? null) === 1) {
                            Mail::send(['html' => 'emails.business', 'raw' => $email['plain']], $email['details'], $address);
                        } else {
                            // Messages queued before the template rollout are plain text.
                            Mail::raw($item->body, $address);
                        }
                    } else {
                        $gateway->send($item->dedup_key, $item->recipient, $item->subject."\n\n".$item->body);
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
