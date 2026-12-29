<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestNotificationEmail extends Command
{
    protected $signature = 'notifications:test-email';

    protected $description = 'Kirim satu email uji SMTP ke alamat admin yang dikonfigurasi';

    public function handle(): int
    {
        $recipient = config('notifications.admin_email');
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Isi TOKAKU_NOTIFY_ADMIN_EMAIL dengan alamat email yang valid.');
            return self::FAILURE;
        }
        if (config('mail.default') !== 'smtp') {
            $this->error('Set MAIL_MAILER=smtp untuk menguji pengiriman nyata.');
            return self::FAILURE;
        }
        config(['mail.mailers.smtp.timeout' => 20]);
        $subject = 'Tes email Tokaku - '.now()->format('Y-m-d H:i:s');
        try {
            Mail::raw("Ini adalah email uji konfigurasi SMTP Tokaku.\n\nJika email ini diterima, pengiriman SMTP berhasil.\nTes ini tidak membuat pendaftaran atau mengirim WhatsApp.",
                fn ($message) => $message->to($recipient)->subject($subject));
        } catch (\Throwable $exception) {
            $this->error('Tes gagal: '.class_basename($exception).'. Periksa koneksi, TLS, dan kredensial SMTP.');
            return self::FAILURE;
        }
        $this->info("Server SMTP menerima email uji untuk $recipient.");
        $this->line("Subjek: $subject");
        $this->line('Periksa Inbox dan Spam untuk memastikan email sudah diterima.');
        return self::SUCCESS;
    }
}
