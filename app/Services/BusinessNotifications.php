<?php

namespace App\Services;

use App\Models\PaymentInvoice;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class BusinessNotifications
{
    private function dedupKey(string $key, string $channel, string $recipient): string
    {
        return hash('sha256', "$key:$channel:$recipient");
    }

    public function enqueue(
        string $key, string $channel, ?string $recipient, string $subject, string $body,
        ?int $reminderTenantId = null, ?int $reminderDays = null,
    ): void {
        if (! config('notifications.enabled') || ! $recipient) {
            return;
        }
        if ($channel === 'whatsapp' && ! config('notifications.whatsapp_enabled')) {
            return;
        }
        $row = [
            'dedup_key' => $this->dedupKey($key, $channel, $recipient),
            'channel' => $channel, 'recipient' => $recipient,
            'subject' => $subject, 'body' => $body,
            'available_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ];
        if ($reminderDays !== null) {
            // Link pre-migration reminders without resetting delivery or retry state.
            $row['reminder_tenant_id'] = $reminderTenantId;
            $row['reminder_days'] = $reminderDays;
            DB::table('notification_outbox')->upsert($row, ['dedup_key'], ['reminder_tenant_id']);
        } else {
            DB::table('notification_outbox')->insertOrIgnore($row);
        }
    }

    // Keep the event snapshot in the existing outbox, including the plain-text alternative.
    private function emailBody(string $body, array $details): string
    {
        return json_encode(['tokaku_email' => 1, 'plain' => $body, 'details' => $details],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function admin(string $key, string $subject, string $body, array $details): void
    {
        $event = explode(':', $key)[0];
        [$title, $plain, $email] = MessageTemplates::apply($event, 'email', $subject, $body, $details);
        $this->enqueue($key, 'email', config('notifications.admin_email'), $title,
            $this->emailBody($plain, ['admin' => true] + $email));
        [$subject, $body] = MessageTemplates::apply($event, 'whatsapp', $subject, $body, $details);
        $this->enqueue($key, 'whatsapp', config('notifications.admin_phone'), $subject, $body);
    }

    private function ownerEmail(Tenant $tenant): ?string
    {
        if (filter_var($tenant->owner_email, FILTER_VALIDATE_EMAIL)) {
            return $tenant->owner_email;
        }

        // Older tenants created by an admin may only have a login email.
        return $tenant->activeOwners->pluck('email')->first(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL));
    }

    private function owner(
        Tenant $tenant, string $key, string $subject, string $body, array $details, bool $wa = true, ?int $reminderDays = null,
    ): void {
        $parts = explode(':', $key);
        $event = match ($parts[0]) {
            'trial-decision' => $tenant->status === 'trial' ? 'trial-approved' : 'trial-rejected',
            'payment-decision' => 'payment-'.end($parts),
            'trial-reminder' => 'trial-reminder-'.$reminderDays,
            default => $parts[0],
        };
        $details['owner'] = $tenant->owner_name;
        [$title, $plain, $email] = MessageTemplates::apply($event, 'email', $subject, $body, $details);
        $this->enqueue($key, 'email', $this->ownerEmail($tenant), $title,
            $this->emailBody($plain, $email), $tenant->id, $reminderDays);
        if ($wa) {
            [$subject, $body] = MessageTemplates::apply($event, 'whatsapp', $subject, $body, $details);
            $this->enqueue($key, 'whatsapp', $tenant->phone, $subject, $body, $tenant->id, $reminderDays);
        }
    }

    public function registrationEmail(Tenant $tenant, bool $admin): array
    {
        if ($admin) {
            return [
                'admin' => true,
                'title' => 'Pendaftaran trial baru',
                'intro' => 'Periksa data usaha berikut sebelum menyetujui atau menolak pendaftaran.',
                'rows' => ['Usaha' => $tenant->name, 'Pemilik' => $tenant->owner_name, 'Email' => $tenant->owner_email, 'Telepon' => $tenant->phone],
                'action' => 'Tinjau pendaftaran', 'url' => url('/superadmin/tenants'),
            ];
        }

        return [
            'owner' => $tenant->owner_name,
            'title' => 'Pendaftaran Anda kami terima',
            'intro' => 'Terima kasih sudah mendaftar di Tokaku. Tim kami akan meninjau permintaan uji coba Anda.',
            'rows' => ['Usaha' => $tenant->name, 'Status' => 'Menunggu persetujuan'],
            'hint' => 'Kami akan mengirim hasilnya melalui email. Anda tidak perlu mendaftar lagi.',
        ];
    }

    public function registered(Tenant $tenant): void
    {
        $this->admin("trial-request:$tenant->id", 'Request trial baru',
            "Nama: $tenant->owner_name\nUsaha: $tenant->name\nEmail: $tenant->owner_email\nTelepon: $tenant->phone\nTinjau: ".url('/superadmin/tenants'),
            $this->registrationEmail($tenant, true));
        $this->owner($tenant, "trial-received:$tenant->id", 'Request trial diterima',
            "Halo $tenant->owner_name, pendaftaran $tenant->name sudah diterima dan menunggu persetujuan administrator.",
            $this->registrationEmail($tenant, false), wa: false);
    }

    public function trialDecision(Tenant $tenant): void
    {
        $approved = $tenant->status === 'trial';
        $subject = $approved ? 'Trial disetujui' : 'Request trial ditolak';
        $body = $approved
            ? "Trial $tenant->name aktif sampai ".$tenant->trial_ends_at?->format('d-m-Y H:i').".\nLogin: ".url('/login')
            : "Request trial $tenant->name ditolak.\n".($tenant->reject_reason ?: 'Silakan hubungi administrator untuk informasi lebih lanjut.');
        $this->owner($tenant, "trial-decision:$tenant->id:$tenant->status", $subject, $body, $approved ? [
            'title' => 'Masa uji coba Anda sudah aktif',
            'intro' => 'Masuk ke Tokaku untuk mulai menambahkan produk dan mencatat penjualan.',
            'rows' => ['Usaha' => $tenant->name, 'Aktif hingga' => $tenant->trial_ends_at?->translatedFormat('j F Y, H:i')],
            'action' => 'Masuk ke Tokaku', 'url' => url('/login'),
        ] : [
            'title' => 'Pendaftaran belum disetujui',
            'intro' => 'Tim kami belum dapat menyetujui permintaan uji coba untuk usaha Anda.',
            'rows' => ['Usaha' => $tenant->name],
            'hint' => $tenant->reject_reason ?: 'Silakan hubungi tim Tokaku untuk informasi lebih lanjut.',
        ]);
    }

    public function payment(PaymentInvoice $invoice): void
    {
        $tenant = $invoice->tenant;
        if (! $tenant) {
            return;
        }
        if ($invoice->status === 'waiting_confirmation') {
            $this->admin('payment-proof:'.$invoice->id.':'.hash('sha256', $invoice->proof_path ?? ''),
                'Bukti pembayaran masuk', "Usaha: $tenant->name\nInvoice: $invoice->invoice_no\nTotal: Rp ".number_format($invoice->total_amount, 0, ',', '.')."\nTinjau: ".route('superadmin.payments'), [
                    'title' => 'Bukti pembayaran masuk',
                    'intro' => 'Cocokkan bukti transfer dengan tagihan berikut sebelum mengonfirmasi pembayaran.',
                    'rows' => $this->invoiceRows($invoice),
                    'action' => 'Tinjau pembayaran', 'url' => route('superadmin.payments'),
                ]);
        } elseif (in_array($invoice->status, ['paid', 'rejected'])) {
            $subject = $invoice->status === 'paid' ? 'Pembayaran disetujui' : 'Pembayaran ditolak';
            $this->owner($tenant, "payment-decision:$invoice->id:$invoice->status", $subject,
                "$subject untuk invoice $invoice->invoice_no ($tenant->name).\n".($invoice->note ?: '')."\nLogin: ".url('/login'), [
                    'title' => $subject,
                    'intro' => $invoice->status === 'paid' ? 'Terima kasih. Kami telah mengonfirmasi pembayaran Anda.'
                        : 'Kami belum dapat menerima bukti pembayaran Anda. Silakan periksa kembali detail tagihan di Tokaku.',
                    'rows' => $this->invoiceRows($invoice), 'hint' => $invoice->note,
                    'action' => 'Masuk ke Tokaku', 'url' => url('/login'),
                ]);
        }
    }

    private function invoiceRows(PaymentInvoice $invoice): array
    {
        return ['Usaha' => $invoice->tenant->name, 'No. tagihan' => $invoice->invoice_no,
            'Total' => 'Rp '.number_format($invoice->total_amount, 0, ',', '.')];
    }

    private function reminderKey(Tenant $tenant, int $days): string
    {
        return "trial-reminder:$tenant->id:".$tenant->trial_ends_at->timestamp.":$days";
    }

    public function reminderIsCurrent(object $item): bool
    {
        $days = (int) $item->reminder_days;
        $tenant = Tenant::find($item->reminder_tenant_id);
        if (! $tenant || $tenant->status !== 'trial' || ! in_array($days, [1, 3], true)
            || ! $tenant->trial_ends_at?->isSameDay(now()->addDays($days))) {
            return false;
        }

        // The key includes the original expiry time and destination, even for same-day changes.
        $recipient = $item->channel === 'email' ? $this->ownerEmail($tenant) : $tenant->phone;
        $key = $this->reminderKey($tenant, $days);

        return $recipient && $recipient === $item->recipient
            && $item->dedup_key === $this->dedupKey($key, $item->channel, $recipient);
    }

    public function reminders(): void
    {
        foreach ([3, 1] as $days) {
            $date = today()->addDays($days);
            Tenant::where('status', 'trial')->where('trial_ends_at', '>=', $date)
                ->where('trial_ends_at', '<', $date->copy()->addDay())
                ->chunkById(100, function ($tenants) use ($days) {
                    $tenants->filter(fn ($tenant) => ! filter_var($tenant->owner_email, FILTER_VALIDATE_EMAIL))
                        ->load('activeOwners:id,tenant_id,email');
                    foreach ($tenants as $tenant) {
                        $this->owner($tenant, $this->reminderKey($tenant, $days),
                            "Trial berakhir dalam $days hari", "Trial $tenant->name berakhir pada ".$tenant->trial_ends_at->format('d-m-Y H:i').".\nSilakan lanjutkan langganan melalui ".url('/login'),
                            [
                                'title' => $days === 1 ? 'Masa uji coba berakhir besok' : 'Masa uji coba berakhir dalam 3 hari',
                                'intro' => 'Untuk tetap menggunakan Tokaku setelah masa uji coba berakhir, masuk dan pilih paket langganan.',
                                'rows' => ['Usaha' => $tenant->name, 'Aktif hingga' => $tenant->trial_ends_at->translatedFormat('j F Y, H:i')],
                                'action' => 'Lanjutkan langganan', 'url' => url('/login'),
                            ], reminderDays: $days);
                    }
                });
        }
    }
}
