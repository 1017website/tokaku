<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WhatsAppGateway
{
    public function configured(): bool
    {
        return filled(config('notifications.gateway_url')) && filled(config('notifications.gateway_token'));
    }

    private function client(): PendingRequest
    {
        if (! $this->configured()) {
            throw new \RuntimeException('Gateway not configured');
        }

        return Http::baseUrl(rtrim(config('notifications.gateway_url'), '/'))
            ->withToken(config('notifications.gateway_token'))->acceptJson()->withoutRedirecting()
            ->connectTimeout(5)->timeout(15);
    }

    public function status(bool $includeQr = false): Response
    {
        return $this->client()->get($includeQr ? '/pairing' : '/status');
    }

    public function relink(): Response
    {
        return $this->client()->post('/pairing');
    }

    public function send(string $id, string $phone, string $text): void
    {
        $response = $this->client()->post('/send', compact('id', 'phone', 'text'))->throw();
        if (! $response->successful() || ! in_array($response->json('status'), ['sent', 'already_processed'], true)) {
            throw new \UnexpectedValueException('Gateway did not confirm delivery');
        }
    }
}
