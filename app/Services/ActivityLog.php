<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLog
{
    public const LABELS = [
        'login.post' => 'Masuk akun',
        'logout' => 'Keluar akun',
        'superadmin.support.start' => 'Mulai sesi bantuan',
        'support.exit' => 'Akhiri sesi bantuan',
        'support.expired' => 'Sesi bantuan berakhir otomatis',
        'superadmin.tenants.store' => 'Buat tenant',
        'superadmin.tenants.approve' => 'Setujui trial',
        'superadmin.tenants.reject' => 'Tolak trial',
        'superadmin.tenants.suspend' => 'Ubah penangguhan tenant',
        'superadmin.tenants.update' => 'Edit tenant',
        'superadmin.tenants.status' => 'Ubah status tenant',
        'superadmin.tenants.extend' => 'Perpanjang masa aktif',
        'superadmin.tenants.stop-trial' => 'Hentikan trial',
        'superadmin.payments.confirm' => 'Verifikasi pembayaran',
        'superadmin.features.update' => 'Ubah fitur paket',
        'superadmin.notifications.relink' => 'Tautkan ulang WhatsApp',
        'superadmin.notifications.email' => 'Tes email',
        'superadmin.notifications.whatsapp' => 'Tes WhatsApp',
        'superadmin.monitor.smtp' => 'Uji koneksi SMTP',
        'superadmin.announcements.save' => 'Simpan pengumuman',
        'superadmin.announcements.remove' => 'Hapus pengumuman',
        'superadmin.templates.save' => 'Simpan template',
        'superadmin.templates.reset' => 'Pulihkan template',
        'superadmin.messages.retry' => 'Antrekan pengiriman ulang',
        'tenant.kasir.proses' => 'Proses transaksi',
        'tenant.kasir.cancel' => 'Batalkan transaksi',
        'tenant.billing.invoice' => 'Buat tagihan',
        'tenant.billing.proof' => 'Unggah bukti bayar',
        'tenant.users.permissions' => 'Ubah izin staf',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? ucfirst(str_replace(['superadmin.', 'tenant.', '.', '-'], ['', '', ' · ', ' '], $action));
    }

    public static function record(User $actor, string $action, ?string $target = null,
        ?int $tenant = null, string $result = 'berhasil'): void
    {
        DB::table('admin_activities')->insert([
            'actor_id' => $actor->id, 'actor' => $actor->name, 'role' => $actor->role,
            'tenant_id' => $tenant ?? $actor->tenant_id, 'action' => $action,
            'target' => $target === null ? null : mb_substr($target, 0, 250),
            'result' => $result, 'created_at' => now(),
        ]);
    }

    // Audit failures must not cause a completed checkout to be retried by the cashier.
    public static function attempt(User $actor, string $action, ?string $target, ?int $tenant, string $result): void
    {
        try {
            if (Schema::hasTable('admin_activities')) {
                self::record($actor, $action, $target, $tenant, $result);
            }
        } catch (\Throwable) {
            logger()->warning('Tidak dapat mencatat aktivitas', ['action' => $action]);
        }
    }
}
