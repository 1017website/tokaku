<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'notifications.gateway_url' => 'https://wa.example.com/',
            'notifications.gateway_token' => 'secret-token-for-tests',
            'notifications.admin_email' => 'admin@example.com',
            'notifications.admin_phone' => '081234567890',
            'mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'array'],
            'mail.from.address' => 'tokaku@example.com',
        ]);
    }

    private function loginAsRole(string $role = 'superadmin'): void
    {
        $user = new User(['role' => $role, 'name' => 'Tester', 'is_active' => true]);
        $user->id = 11;
        $this->actingAs($user);
    }

    public function test_only_superadmins_can_view_or_use_the_panel(): void
    {
        $this->getJson('/superadmin/notifikasi/status?qr=1')->assertUnauthorized();
        $this->loginAsRole('admin');
        $this->getJson('/superadmin/notifikasi')->assertForbidden();
        $this->getJson('/superadmin/notifikasi/status?qr=1')->assertForbidden();
        foreach (['email', 'whatsapp', 'tautkan'] as $path) {
            $this->postJson('/superadmin/notifikasi/'.$path)->assertForbidden();
        }
        Http::assertNothingSent();
        $this->loginAsRole();
        $this->get('/superadmin/notifikasi')->assertOk()->assertSee('admin@example.com')
            ->assertSee('Kirim WhatsApp uji')->assertDontSee('secret-token-for-tests')
            ->assertDontSee('cdn.tailwindcss.com')->assertDontSee('wa.example.com');
    }

    public function test_qr_is_only_returned_on_request_during_pairing(): void
    {
        $this->loginAsRole();
        $rows = array_fill(0, 21, str_repeat('1', 21));
        Http::fake(['wa.example.com/*' => Http::sequence()
            ->push(['status' => 'pairing', 'qr' => 'raw'])
            ->push(['status' => 'pairing', 'rows' => $rows, 'qr' => 'raw'])
            ->push(['status' => 'connected', 'rows' => $rows])
            ->push(['status' => 'pairing', 'rows' => ['bad']])
            ->push('secret-token-for-tests', 401)]);
        $url = '/superadmin/notifikasi/status';
        $this->getJson($url)->assertExactJson(['status' => 'pairing']);
        $response = $this->getJson($url.'?qr=1')->assertExactJson(['status' => 'pairing', 'rows' => $rows]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->getJson($url.'?qr=1')->assertExactJson(['status' => 'connected']);
        $this->getJson($url.'?qr=1')->assertStatus(502);
        $this->getJson($url)->assertStatus(502)->assertDontSee('secret-token-for-tests');
        Http::assertSent(fn ($r) => $r->method() === 'GET' && $r->url() === 'https://wa.example.com/pairing');
    }

    public function test_relink_does_not_override_a_session_that_is_already_connected(): void
    {
        $this->loginAsRole();
        Http::fake(['wa.example.com/pairing' => Http::response(['status' => 'connected'], 409)]);
        $this->postJson('/superadmin/notifikasi/tautkan')->assertOk()->assertExactJson(['status' => 'connected']);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer secret-token-for-tests'));
    }

    public function test_email_tests_use_sample_data_and_render_both_templates_immediately(): void
    {
        $this->loginAsRole();
        foreach (['admin', 'customer'] as $template) {
            $this->postJson('/superadmin/notifikasi/email', ['email' => 'demo@example.com', 'template' => $template])->assertOk();
        }
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertSame('demo@example.com', $messages[0]->getOriginalMessage()->getTo()[0]->getAddress());
        $this->assertStringContainsString('/superadmin/tenants', $messages[0]->getOriginalMessage()->getHtmlBody());
        $this->assertStringNotContainsString('/superadmin', $messages[1]->getOriginalMessage()->getHtmlBody());
        Http::assertNothingSent();
    }

    public function test_whatsapp_is_sent_once_with_fixed_content_and_normalized_number(): void
    {
        $this->loginAsRole();
        Http::fake(['wa.example.com/send' => Http::sequence()->push(['status' => 'sent'])->push(['invalid' => true])]);
        $url = '/superadmin/notifikasi/whatsapp';
        $this->postJson($url, ['phone' => '0812-3456-7890', 'text' => 'custom'])->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['phone'] === '6281234567890' && ! str_contains($r['text'], 'custom')
            && preg_match('/^[a-f0-9]{64}$/', $r['id']) && $r->hasHeader('Authorization', 'Bearer secret-token-for-tests'));
        $this->postJson($url, ['phone' => '+6281234567890'])->assertStatus(502);
    }

    public function test_invalid_recipients_and_rate_limits_prevent_sending(): void
    {
        $this->loginAsRole();
        $this->postJson('/superadmin/notifikasi/email', ['email' => 'invalid', 'template' => 'other'])->assertUnprocessable();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/superadmin/notifikasi/whatsapp', ['phone' => '123'])->assertUnprocessable();
        }
        $this->postJson('/superadmin/notifikasi/whatsapp', ['phone' => '081234567890'])->assertStatus(429);
        Http::assertNothingSent();
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }
}
