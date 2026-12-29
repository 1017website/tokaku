<?php

namespace Tests\Feature;

use App\Models\PaymentInvoice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BusinessNotifications;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BusinessNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        $this->freezeTime();
        (require database_path('migrations/2026_09_17_000001_create_notification_outbox_table.php'))->up();
        (require database_path('migrations/2026_12_29_000001_add_trial_reminder_context_to_notification_outbox.php'))->up();
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('tenant_id')->nullable());
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('subdomain')->nullable();
            $table->string('status');
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('name')->nullable();
            $table->string('owner_email')->nullable();
            $table->string('phone')->nullable();
        });
        config(['mail.default' => 'inbox', 'mail.mailers.inbox' => ['transport' => 'array'],
            'mail.from.address' => 'test@example.com',
            'notifications.enabled' => true, 'notifications.whatsapp_enabled' => true,
            'notifications.admin_email' => 'admin@example.com', 'notifications.admin_phone' => '081234567890',
            'notifications.gateway_url' => 'https://gateway.example.com', 'notifications.gateway_token' => 'test']);
    }

    public function test_registration_has_three_deliveries_and_deduplicates(): void
    {
        $tenant = new Tenant(['owner_name' => 'Owner', 'name' => 'Toko', 'owner_email' => 'owner@example.com', 'phone' => '081234567891']);
        $tenant->id = 5;
        $service = app(BusinessNotifications::class);
        $service->registered($tenant);
        $service->registered($tenant);
        $this->assertSame(3, DB::table('notification_outbox')->count());
        $this->assertSame(1, DB::table('notification_outbox')->where('channel', 'whatsapp')->count());
    }

    public function test_trial_emails_have_distinct_actions_and_plain_text_without_changing_whatsapp(): void
    {
        Http::fake(['*' => Http::response(['status' => 'sent'])]);
        $tenant = new Tenant(['owner_name' => 'Ana', 'name' => 'Kopi & <Teh>', 'owner_email' => 'ana@example.com']);
        $tenant->id = 8;
        app(BusinessNotifications::class)->registered($tenant);
        $this->artisan('notifications:send')->assertSuccessful();

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $admin = $messages[0]->getOriginalMessage();
        $owner = $messages[1]->getOriginalMessage();
        $this->assertStringContainsString('Kopi &amp; &lt;Teh&gt;', $admin->getHtmlBody());
        $this->assertStringContainsString(url('/superadmin/tenants'), $admin->getHtmlBody());
        $this->assertStringContainsString('ana@example.com', $admin->getTextBody());
        $this->assertStringContainsString('Menunggu persetujuan', $owner->getHtmlBody());
        $this->assertStringNotContainsString('/superadmin', $owner->getHtmlBody());
        $this->assertStringContainsString('Halo Ana', $owner->getTextBody());
        Http::assertSent(fn ($request) => $request['text'] === "Request trial baru\n\n".$admin->getTextBody());
    }

    public function test_decisions_payments_and_reminders_render_html_with_escaped_notes(): void
    {
        config(['notifications.whatsapp_enabled' => false]);
        $service = app(BusinessNotifications::class);
        $tenant = Tenant::create(['status' => 'trial', 'trial_ends_at' => now()->addDay(),
            'name' => 'Kopi Pagi', 'owner_email' => 'ana@example.com']);
        $service->trialDecision($tenant);
        $tenant->status = 'rejected';
        $tenant->reject_reason = '<b>Periksa data</b>';
        $service->trialDecision($tenant);
        $invoice = new PaymentInvoice(['invoice_no' => 'INV-101', 'total_amount' => 125000, 'note' => '<b>Periksa data</b>']);
        $invoice->id = 7;
        $invoice->setRelation('tenant', $tenant);
        foreach (['waiting_confirmation', 'paid', 'rejected'] as $status) {
            $invoice->status = $status;
            $service->payment($invoice);
        }
        $this->artisan('notifications:send')->assertSuccessful();
        $html = Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($mail) => $mail->getOriginalMessage()->getHtmlBody());
        $this->assertCount(6, $html);
        $this->assertStringContainsString(url('/login'), $html[0]);
        $this->assertStringContainsString('&lt;b&gt;Periksa data&lt;/b&gt;', $html[1]);
        $this->assertStringContainsString(route('superadmin.payments'), $html[2]);
        $this->assertStringContainsString('Rp 125.000', $html[3]);
        $this->assertStringContainsString('Pembayaran ditolak', $html[4]);
        $this->assertStringContainsString('berakhir besok', $html[5]);
    }

    public function test_failed_wa_is_retried_and_successful_delivery_is_not_repeated(): void
    {
        app(BusinessNotifications::class)->enqueue('test', 'whatsapp', '081234567890', 'Subject', 'Body');
        Http::fake(['*' => Http::sequence()->push([], 503)->push(['status' => 'sent'], 200)]);
        $this->artisan('notifications:send')->assertSuccessful();
        $row = DB::table('notification_outbox')->first();
        $this->assertSame(1, $row->attempts);
        $this->assertNull($row->sent_at);
        $this->travel(3)->minutes();
        $this->artisan('notifications:send')->assertSuccessful();
        $this->artisan('notifications:send')->assertSuccessful();
        Http::assertSentCount(2);
        $this->assertNotNull(DB::table('notification_outbox')->value('sent_at'));
    }

    public function test_reminders_only_target_trial_dates_and_deduplicate(): void
    {
        foreach ([['trial', 3], ['trial', 1], ['trial', 2], ['active', 3]] as [$status, $days]) {
            DB::table('tenants')->insert(['status' => $status, 'trial_ends_at' => now()->addDays($days),
                'name' => 'Test', 'owner_email' => 'owner@example.com', 'phone' => '6281234567890']);
        }
        app(BusinessNotifications::class)->reminders();
        app(BusinessNotifications::class)->reminders();
        $this->assertSame(4, DB::table('notification_outbox')->count());
    }

    public function test_gateway_must_confirm_delivery_before_whatsapp_is_marked_sent(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push('<html>Hosting</html>', 200)
            ->push(['status' => 'failed'], 200)
            ->push('', 204)
            ->push(['status' => 'sent'], 302)
            ->push(['status' => 'already_processed'], 409)
            ->push(['status' => 'already_processed'], 200)
            ->push(['status' => 'sent'], 200)]);
        foreach (range(1, 7) as $id) {
            app(BusinessNotifications::class)->enqueue("wa-$id", 'whatsapp', '081234567890', "Message $id", 'Body');
        }

        $this->artisan('notifications:send')->assertSuccessful();
        Http::assertSentCount(7);
        $this->assertSame(['Message 6', 'Message 7'], DB::table('notification_outbox')
            ->whereNotNull('sent_at')->orderBy('id')->pluck('subject')->all());
        $this->assertSame(5, DB::table('notification_outbox')->whereNull('sent_at')
            ->where('attempts', 1)->where('available_at', '>', now())->count());
    }

    public function test_paused_whatsapp_backlog_does_not_block_email(): void
    {
        $service = app(BusinessNotifications::class);
        foreach (range(1, 20) as $id) {
            $service->enqueue("wa-$id", 'whatsapp', '081234567890', 'Subject', 'Body');
        }
        $service->enqueue('mail', 'email', 'owner@example.com', 'Email', 'Body');
        config(['notifications.whatsapp_enabled' => false]);
        Http::fake(['*' => Http::response(['status' => 'sent'])]);

        $this->artisan('notifications:send')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertDatabaseHas('notification_outbox', ['channel' => 'email', 'sent_at' => now()]);
        $this->assertSame(20, DB::table('notification_outbox')->whereNull('sent_at')->where('attempts', 0)->count());

        config(['notifications.whatsapp_enabled' => true]);
        $this->artisan('notifications:send --limit=1')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_superadmin_created_trial_stores_email_and_receives_reminder(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'superadmin',
            'is_active' => true, 'password' => 'password']);
        $this->actingAs($admin)->post(route('superadmin.tenants.store'), [
            'name' => 'Manual', 'email' => 'manual@example.com', 'status' => 'trial',
            'trial_days' => 3, 'subdomain' => 'manual', 'password' => 'password',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('tenants', ['subdomain' => 'manual', 'owner_email' => 'manual@example.com']);
        app(BusinessNotifications::class)->reminders();
        $this->assertDatabaseHas('notification_outbox', ['recipient' => 'manual@example.com', 'reminder_days' => 3]);
    }

    public function test_legacy_email_fallback_only_uses_a_valid_active_owner_of_the_same_tenant(): void
    {
        $tenant = Tenant::create(['status' => 'trial', 'trial_ends_at' => now()->addDay()]);
        $other = Tenant::create(['status' => 'active']);
        foreach ([
            [$other, 'owner', true, 'other@example.com'],
            [$tenant, 'admin', true, 'admin@example.com'],
            [$tenant, 'owner', false, 'inactive@example.com'],
            [$tenant, 'owner', true, 'username'],
            [$tenant, 'owner', true, 'correct@example.com'],
        ] as [$shop, $role, $active, $email]) {
            $shop->users()->create(['name' => 'Test', 'email' => $email, 'role' => $role,
                'is_active' => $active, 'password' => 'password']);
        }

        $this->artisan('notifications:send')->assertSuccessful();
        $this->assertDatabaseCount('notification_outbox', 1);
        $this->assertDatabaseHas('notification_outbox', ['recipient' => 'correct@example.com', 'sent_at' => now()]);
    }

    public function test_pending_reminders_are_cancelled_after_activation_extension_or_deletion(): void
    {
        $tenants = collect(range(1, 3))->map(fn ($id) => Tenant::create([
            'status' => 'trial', 'trial_ends_at' => now()->addDay(), 'phone' => '081234567890',
            'owner_email' => "owner$id@example.com",
        ]));
        app(BusinessNotifications::class)->reminders();
        $this->assertDatabaseCount('notification_outbox', 6);
        $tenants[0]->update(['status' => 'active']);
        $tenants[1]->update(['trial_ends_at' => now()->addDays(14)]);
        $tenants[2]->delete();
        Http::fake(['*' => Http::response(['status' => 'sent'])]);

        $this->artisan('notifications:send')->assertSuccessful();
        $this->artisan('notifications:send')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertSame(6, DB::table('notification_outbox')->whereNotNull('cancelled_at')
            ->whereNull('sent_at')->where('attempts', 0)->count());
    }

    public function test_retry_is_cancelled_when_the_reminder_day_has_passed(): void
    {
        Tenant::create(['status' => 'trial', 'trial_ends_at' => now()->addDays(3), 'phone' => '081234567890']);
        Http::fake(['*' => Http::sequence()->push([], 503)->push(['status' => 'sent'])]);
        $this->artisan('notifications:send')->assertSuccessful();
        $this->travel(1)->day();
        $this->artisan('notifications:send')->assertSuccessful();
        $this->assertDatabaseHas('notification_outbox', ['reminder_days' => 3, 'attempts' => 1,
            'cancelled_at' => now(), 'sent_at' => null]);

        $this->travel(1)->day();
        $this->artisan('notifications:send')->assertSuccessful();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('notification_outbox', ['reminder_days' => 1, 'sent_at' => now()]);
    }

    public function test_old_outbox_rows_are_rechecked_without_resetting_retries(): void
    {
        $migration = require database_path('migrations/2026_12_29_000001_add_trial_reminder_context_to_notification_outbox.php');
        $migration->down();
        $tenant = Tenant::create(['status' => 'trial', 'trial_ends_at' => now()->addDay(),
            'owner_email' => 'current@example.com']);
        foreach (['current@example.com', 'old@example.com'] as $recipient) {
            $key = "trial-reminder:$tenant->id:".$tenant->trial_ends_at->timestamp.":1:email:$recipient";
            DB::table('notification_outbox')->insert([
                'dedup_key' => hash('sha256', $key), 'subject' => 'Trial berakhir dalam 1 hari',
                'body' => 'Reminder', 'channel' => 'email', 'recipient' => $recipient,
                'attempts' => 2, 'available_at' => now(),
            ]);
        }
        $migration->up();
        $this->artisan('notifications:send')->assertSuccessful();
        $this->assertDatabaseCount('notification_outbox', 2);
        $this->assertDatabaseHas('notification_outbox', ['recipient' => 'current@example.com',
            'reminder_tenant_id' => $tenant->id, 'attempts' => 2, 'sent_at' => now()]);
        $this->assertDatabaseHas('notification_outbox', ['recipient' => 'old@example.com',
            'cancelled_at' => now(), 'sent_at' => null]);
    }

    public function test_changing_trial_time_on_the_same_day_only_sends_the_updated_reminder(): void
    {
        $tenant = Tenant::create(['status' => 'trial', 'trial_ends_at' => today()->addDay()->setTime(12, 0),
            'owner_email' => 'owner@example.com']);
        app(BusinessNotifications::class)->reminders();
        $tenant->update(['trial_ends_at' => today()->addDay()->setTime(16, 0)]);
        $this->artisan('notifications:send')->assertSuccessful();

        $this->assertDatabaseCount('notification_outbox', 2);
        $this->assertSame(1, DB::table('notification_outbox')->whereNotNull('cancelled_at')->count());
        $this->assertStringContainsString('16:00', DB::table('notification_outbox')->whereNotNull('sent_at')->value('body'));
    }

    public function test_outbox_rolls_back_with_registration_transaction(): void
    {
        DB::beginTransaction();
        app(BusinessNotifications::class)->enqueue('rollback', 'email', 'owner@example.com', 'Test', 'Test');
        DB::rollBack();
        $this->assertSame(0, DB::table('notification_outbox')->count());
    }

    public function test_disabled_notifications_do_not_enqueue(): void
    {
        config(['notifications.enabled' => false]);
        app(BusinessNotifications::class)->enqueue('test', 'email', 'admin@example.com', 'Subject', 'Body');
        $this->assertSame(0, DB::table('notification_outbox')->count());
    }
}
