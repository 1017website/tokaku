<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MessageTemplates
{
    public const EVENTS = [
        'trial-request' => 'Pendaftaran baru · Admin',
        'trial-received' => 'Pendaftaran diterima · Pelanggan',
        'trial-approved' => 'Trial disetujui',
        'trial-rejected' => 'Trial ditolak',
        'trial-reminder-3' => 'Pengingat trial H-3',
        'trial-reminder-1' => 'Pengingat trial H-1',
        'payment-proof' => 'Bukti pembayaran · Admin',
        'payment-paid' => 'Pembayaran disetujui',
        'payment-rejected' => 'Pembayaran ditolak',
    ];

    public static function choices(): array
    {
        $choices = [];
        foreach (self::EVENTS as $event => $label) {
            $choices[$event.'.email'] = $label.' · Email';
            if ($event !== 'trial-received') {
                $choices[$event.'.whatsapp'] = $label.' · WhatsApp';
            }
        }

        return $choices;
    }

    public static function variables(string $key): array
    {
        $event = explode('.', $key)[0];
        $days = str_ends_with($event, '-3') ? 3 : 1;
        [$title, $intro, $message] = match ($event) {
            'trial-request' => ['Request trial baru', 'Periksa data usaha berikut sebelum menyetujui atau menolak pendaftaran.',
                "Nama: Rani\nUsaha: Kopi Pagi\nEmail: rani@example.com\nTelepon: 08xx xxxx xxxx\nTinjau: ".url('/superadmin/tenants')],
            'trial-received' => ['Request trial diterima', 'Terima kasih sudah mendaftar di Tokaku. Tim kami akan meninjau permintaan uji coba Anda.', ''],
            'trial-approved' => ['Trial disetujui', 'Masuk ke Tokaku untuk mulai menambahkan produk dan mencatat penjualan.',
                "Trial Kopi Pagi aktif sampai 20-01-2027 16:00.\nLogin: ".url('/login')],
            'trial-rejected' => ['Request trial ditolak', 'Tim kami belum dapat menyetujui permintaan uji coba untuk usaha Anda.',
                "Request trial Kopi Pagi ditolak.\nSilakan hubungi administrator untuk informasi lebih lanjut."],
            'payment-proof' => ['Bukti pembayaran masuk', 'Cocokkan bukti transfer dengan tagihan berikut sebelum mengonfirmasi pembayaran.',
                "Usaha: Kopi Pagi\nInvoice: INV-001\nTotal: Rp 125.000\nTinjau: ".url('/superadmin/pembayaran')],
            'payment-paid' => ['Pembayaran disetujui', 'Terima kasih. Kami telah mengonfirmasi pembayaran Anda.',
                "Pembayaran disetujui untuk invoice INV-001 (Kopi Pagi).\nLogin: ".url('/login')],
            'payment-rejected' => ['Pembayaran ditolak', 'Kami belum dapat menerima bukti pembayaran Anda. Silakan periksa kembali detail tagihan di Tokaku.',
                "Pembayaran ditolak untuk invoice INV-001 (Kopi Pagi).\nLogin: ".url('/login')],
            default => ["Trial berakhir dalam $days hari", 'Untuk tetap menggunakan Tokaku setelah masa uji coba berakhir, masuk dan pilih paket langganan.',
                "Trial Kopi Pagi berakhir pada 20-01-2027 16:00.\nSilakan lanjutkan langganan melalui ".url('/login')],
        };
        $vars = ['judul' => $title, 'pesan' => str_ends_with($key, '.email') ? $intro : $message, 'usaha' => 'Kopi Pagi'];
        if (str_starts_with($key, 'trial-request')) {
            $vars += ['email' => 'rani@example.com', 'telepon' => '08xx xxxx xxxx'];
        }
        if (str_starts_with($key, 'trial-')) {
            $vars['nama'] = 'Rani';
        }
        if (str_starts_with($key, 'payment-')) {
            $vars += ['invoice' => 'INV-001', 'total' => 'Rp 125.000'];
        }
        if (str_starts_with($key, 'trial-approved') || str_starts_with($key, 'trial-reminder')) {
            $vars['berakhir'] = '20 Januari 2027, 16:00';
        }

        return $vars;
    }

    public static function render(string $text, array $values): string
    {
        $tokens = [];
        foreach ($values as $key => $value) {
            $tokens['{'.$key.'}'] = (string) $value;
        }

        return strtr($text, $tokens);
    }

    public static function apply(string $event, string $channel, string $subject, string $body, array $details): array
    {
        $key = "$event.$channel";
        if (! Schema::hasTable('message_templates')) {
            return [$subject, $body, $details];
        }
        $template = DB::table('message_templates')->where('event_channel', $key)->first();
        if (! $template) {
            return [$subject, $body, $details];
        }

        $rows = $details['rows'];
        $email = $channel === 'email';
        $values = [
            'judul' => $subject, 'pesan' => $email ? $details['intro'] : $body,
            'usaha' => $rows['Usaha'], 'nama' => $details['owner'] ?? $rows['Pemilik'] ?? '',
            'email' => $rows['Email'] ?? '', 'telepon' => $rows['Telepon'] ?? '',
            'invoice' => $rows['No. tagihan'] ?? '', 'total' => $rows['Total'] ?? '',
            'berakhir' => $rows['Aktif hingga'] ?? '',
        ];
        $customSubject = mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', self::render($template->subject, $values))), 0, 220) ?: $subject;
        $content = self::render($template->body, $values);
        // The Node gateway counts UTF-16 code units, including the title and separator.
        if (trim($content) === '' || (! $email && strlen(mb_convert_encoding($customSubject."\n\n".$content, 'UTF-16LE', 'UTF-8')) > 16000)) {
            logger()->warning('Template kosong atau terlalu panjang. Memakai pesan bawaan.', ['template' => $key]);

            return [$subject, $body, $details];
        }
        $subject = $customSubject;
        if ($email) {
            if ($template->subject !== '{judul}') {
                $details['title'] = $subject;
            }
            $details['intro'] = $content;
            foreach ($rows as $label => $value) {
                $content .= "\n$label: $value";
            }
            $content = trim($content."\n".($details['hint'] ?? '')."\n".($details['url'] ?? ''));
        }

        return [$subject, $content, $details];
    }
}
