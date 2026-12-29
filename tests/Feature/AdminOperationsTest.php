<?php

namespace Tests\Feature;

use App\Models\PricingPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BusinessNotifications;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    private User $admin;

    private User $owner;

    private Tenant $tenant;

    private PricingPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        config(['notifications.enabled' => true, 'notifications.whatsapp_enabled' => true,
            'notifications.admin_email' => 'admin@example.org', 'notifications.admin_phone' => '628123456789',
            'notifications.gateway_url' => 'https://test.invalid', 'notifications.gateway_token' => 'private']);
        $this->freezeTime();
        foreach (['0001_01_01_000000_create_users_table', '2026_04_12_111140_create_tenants_table',
            '2026_04_15_000001_create_pricing_plans_table', '2026_06_05_000002_create_payment_invoices',
            '2026_09_17_000001_create_notification_outbox_table', '2026_12_29_000001_add_trial_reminder_context_to_notification_outbox',
            '2026_12_29_000002_create_admin_operations'] as $file) {
            (require database_path("migrations/$file.php"))->up();
        }
        DB::statement('ALTER TABLE users ADD COLUMN tenant_id INTEGER');
        DB::statement('ALTER TABLE tenants ADD COLUMN approved_at TIMESTAMP');
        DB::statement('ALTER TABLE tenants ADD COLUMN owner_name TEXT');
        DB::statement('ALTER TABLE tenants ADD COLUMN owner_email TEXT');
        DB::statement('CREATE TABLE app_settings (id INTEGER PRIMARY KEY, key TEXT, value TEXT)');
        $this->tenant = Tenant::create(['name' => 'Kopi Pagi', 'owner_name' => 'Rani', 'owner_email' => 'owner@example.org',
            'subdomain' => 'pagi', 'status' => 'active', 'approved_at' => now()->subDays(30), 'trial_ends_at' => now()->addMonth()]);
        $this->owner = User::create(['name' => 'Rani', 'email' => 'owner@example.org', 'role' => 'owner',
            'tenant_id' => $this->tenant->id, 'is_active' => true, 'password' => 'customer-test']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.org', 'role' => 'superadmin',
            'is_active' => true, 'password' => 'admin-test']);
        $this->plan = PricingPlan::create(['name' => 'Bulanan', 'price' => 125000, 'duration_months' => 1]);
        $this->actingAs($this->admin);
    }

    private function invoice(string $status): void
    {
        DB::table('payment_invoices')->insert(['tenant_id' => $this->tenant->id, 'pricing_plan_id' => $this->plan->id,
            'status' => $status, 'invoice_no' => "INV-$status", 'base_amount' => 125000, 'unique_code' => 111,
            'total_amount' => 125111, 'duration_months' => 1, 'confirmed_at' => now()]);
    }

    public function test_admin_pages_render_and_deny_tenant_users(): void
    {
        Http::fake(['test.invalid/status' => Http::response(['connected' => true])]);
        foreach (['pesan', 'template', 'aktivitas', 'fitur', 'pengumuman', 'monitor', 'bisnis'] as $page) {
            $this->actingAs($this->admin)->get("/superadmin/$page")->assertOk()->assertDontSee('secret-token');
            $this->actingAs($this->owner)->getJson("/superadmin/$page")->assertForbidden();
        }
    }

    public function test_invoice_metrics_and_features_use_only_confirmed_paid_plans(): void
    {
        $this->invoice('rejected');
        $this->put('/superadmin/fitur/'.$this->plan->id, ['modules' => ['unknown']])->assertSessionHasErrors();
        $this->put('/superadmin/fitur/'.$this->plan->id, ['modules' => ['kasir']])->assertRedirect();
        $this->assertTrue($this->owner->fresh()->hasAccess('bahan'));
        $this->invoice('paid');
        $this->get('/superadmin/bisnis')->assertOk()->assertViewHas('converted', 1)
            ->assertViewHas('months', fn ($m) => $m->last()['amount'] == 125000 && $m->last()['paid'] === 1);
        $this->delete('/superadmin/harga/'.$this->plan->id)->assertSessionHas('error');
        $this->assertTrue($this->owner->fresh()->hasAccess('kasir'));
        $this->actingAs($this->owner->fresh())->getJson('/bahan')->assertForbidden();
        $this->getJson('/users')->assertForbidden();
        $this->postJson('/kasir/proses', ['payment_status' => 'debt'])->assertForbidden();
    }

    public function test_support_is_read_only_scoped_and_audited(): void
    {
        $url = '/superadmin/tenants/'.$this->tenant->id.'/bantuan';
        $this->postJson($url, ['password' => 'wrong', 'reason' => 'Cek toko'])->assertUnprocessable();
        $this->assertDatabaseHas('admin_activities', ['action' => 'superadmin.support.start', 'result' => 'gagal']);
        $this->post($url, ['password' => 'admin-test', 'reason' => 'Cek toko'])->assertSessionHas('support')->assertRedirect('/dashboard');
        $this->get('/no-access')->assertOk()->assertSee('Mode bantuan')->assertSee('Kopi Pagi');
        $this->postJson('/kasir/proses', [])->assertForbidden();
        $this->getJson('/superadmin/aktivitas')->assertForbidden();
        $this->post('/bantuan/selesai')->assertSessionMissing('support')->assertRedirect('/superadmin/tenants/'.$this->tenant->id);
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/superadmin/aktivitas')->assertOk()->assertSee('Cek toko')->assertDontSee('admin-test');
        $this->assertDatabaseHas('admin_activities', ['action' => 'support.exit', 'actor_id' => $this->admin->id]);
        $this->get('/superadmin/aktivitas?q=mulai+sesi&result=berhasil')->assertOk()->assertSee('Cek toko')
            ->assertViewHas('activities', fn ($entries) => $entries->total() === 1);
    }

    public function test_expired_support_session_cannot_continue_as_owner(): void
    {
        $this->post('/superadmin/tenants/'.$this->tenant->id.'/bantuan', ['password' => 'admin-test', 'reason' => 'Cek toko']);
        $this->travel(16)->minutes();
        $this->get('/no-access')->assertSessionMissing('support')->assertRedirect('/superadmin/tenants/'.$this->tenant->id);
        $this->assertDatabaseHas('admin_activities', ['action' => 'support.expired']);
    }

    public function test_scheduled_notices_respect_tenant_status_and_end_time(): void
    {
        foreach (['all', 'active', 'trial'] as $target) {
            $this->post('/superadmin/pengumuman', ['title' => 'Info-'.$target, 'body' => '<b>Berita</b>', 'audience' => $target,
                'published' => 1, 'starts_at' => now()->addHour()->toDateTimeString(), 'ends_at' => now()->addHours(2)->toDateTimeString()])
                ->assertSessionHasNoErrors();
        }
        $this->get('/superadmin/pengumuman?edit=1')->assertOk()->assertSee('Terjadwal');
        $this->actingAs($this->owner)->get('/no-access')->assertDontSee('Info-all');
        $this->travel(65)->minutes();
        $this->get('/no-access')->assertSee('Info-all')->assertSee('Info-active')->assertDontSee('Info-trial')->assertSee('&lt;b&gt;Berita', false);
        $this->travel(60)->minutes();
        $this->get('/no-access')->assertDontSee('Info-active');
    }

    public function test_templates_and_retry_keep_original_content_and_delivery_key(): void
    {
        $this->put('/superadmin/template/trial-request.email', ['subject' => '{bad}', 'body' => 'Tes'])->assertSessionHasErrors();
        foreach (['email', 'whatsapp'] as $channel) {
            $this->put("/superadmin/template/trial-request.$channel", ['subject' => 'Baru {usaha}', 'body' => 'Halo {nama} {pesan}'])->assertRedirect();
        }
        app(BusinessNotifications::class)->registered($this->tenant);
        $this->assertDatabaseHas('notification_outbox', ['subject' => 'Baru Kopi Pagi', 'channel' => 'email']);
        $row = DB::table('notification_outbox')->where('channel', 'whatsapp')->first();
        $this->assertStringContainsString('Halo Rani', $row->body);
        DB::table('notification_outbox')->where('id', $row->id)->update(['attempts' => 10, 'last_error' => 'RuntimeException']);
        $this->get('/superadmin/pesan?state=failed')->assertOk()->assertSee('Coba lagi');
        $url = "/superadmin/pesan/$row->id/ulang";
        $this->post($url, ['mode' => 'retry'])->assertSessionHas('success');
        $this->assertDatabaseHas('notification_outbox', ['dedup_key' => $row->dedup_key, 'attempts' => 0]);
        DB::table('notification_outbox')->where('id', $row->id)->update(['sent_at' => now()]);
        $this->post($url, ['mode' => 'retry'])->assertSessionHas('error');
        $this->post($url, ['mode' => 'copy'])->assertSessionHas('success');
        $this->post($url, ['mode' => 'copy'])->assertSessionHas('error');
        $this->assertDatabaseCount('notification_outbox', 4);
        $this->delete('/superadmin/template/trial-request.email')->assertRedirect();
        $this->assertDatabaseCount('message_templates', 1);
    }

    public function test_monitor_sees_worker_heartbeat_without_sending(): void
    {
        Http::fake(['test.invalid/status' => Http::response(['connected' => true])]);
        $this->artisan('notifications:send')->assertSuccessful();
        $this->assertNotNull(Cache::get('notifications.last_run'));
        $this->get('/superadmin/monitor')->assertSee('Baru berjalan');
        Http::assertSentCount(1);
    }

    public function test_inactive_owner_ends_support_and_disallows_new_session(): void
    {
        $url = '/superadmin/tenants/'.$this->tenant->id.'/bantuan';
        $data = ['password' => 'admin-test', 'reason' => 'Cek akses'];
        $this->post($url, $data)->assertSessionHas('support');
        $this->owner->update(['is_active' => false]);
        $this->get('/no-access')->assertSessionMissing('support')->assertRedirect('/superadmin/tenants/'.$this->tenant->id);
        $this->post($url, $data)->assertSessionMissing('support')->assertSessionHas('error');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_lapsed_customer_and_later_renewal_are_reflected_in_estimates(): void
    {
        $this->invoice('paid');
        DB::table('payment_invoices')->update(['confirmed_at' => today()->startOfMonth()->subDays(10)]);
        $this->tenant->update(['trial_ends_at' => today()->startOfMonth()]);
        $this->get('/superadmin/bisnis')->assertViewHas('openingCount', 1)->assertViewHas('lost', 1);
        $this->tenant->update(['trial_ends_at' => now()->addMonth()]);
        $this->get('/superadmin/bisnis')->assertViewHas('lost', 0);
    }

    public function test_sent_reminders_cannot_be_duplicated_and_pagination_keeps_filters(): void
    {
        $this->tenant->update(['status' => 'trial', 'phone' => '628123456789', 'trial_ends_at' => now()->addDays(3)]);
        $notifications = app(BusinessNotifications::class);
        $notifications->reminders();
        $row = DB::table('notification_outbox')->where('reminder_days', 3)->first();
        $this->assertNotNull($row);
        DB::table('notification_outbox')->update(['sent_at' => now()]);
        $this->post("/superadmin/pesan/$row->id/ulang", ['mode' => 'copy'])->assertSessionHas('error');
        $this->assertDatabaseCount('notification_outbox', 2);
        foreach (range(1, 16) as $i) {
            $notifications->enqueue("test-$i", 'email', 'owner@example.org', "Judul $i", 'Tes');
        }
        $this->get('/superadmin/pesan?state=waiting')->assertSee('state=waiting&amp;page=2', false);
        $this->get('/superadmin/pesan?state=waiting&page=2')->assertSee('Judul 1')->assertDontSee('Judul 16');
        Http::assertNothingSent();
    }
}
