<?php

namespace Tests\Feature\Payments;

use Illuminate\Http\Request;
use Mockery;
use Modules\Payments\Contracts\GatewayConfigInterface;
use Modules\Payments\Gateways\IpagGateway;
use Modules\Payments\Gateways\PagarMeGateway;
use Tests\TestCase;

class WebhookSignatureTest extends TestCase
{

    /**
     * Configuração mockada do gateway
     */
    private function config(string $webhookSecret = 'segredo'): GatewayConfigInterface
    {
        $config = Mockery::mock(GatewayConfigInterface::class);

        $config->shouldReceive('webhookSecret')->andReturn($webhookSecret);
        $config->shouldReceive('environment')->andReturn('sandbox');
        $config->shouldReceive('baseUrl')->andReturn('https://sandbox.exemplo.com');
        $config->shouldReceive('secretKey')->andReturn('secret');
        $config->shouldReceive('publicKey')->andReturn('public');
        $config->shouldReceive('accountId')->andReturn('account');
        $config->shouldReceive('apiId')->andReturn('api-id');
        $config->shouldReceive('apiKey')->andReturn('api-key');
        $config->shouldReceive('isActive')->andReturn(true);

        return $config;
    }

    private function request(string $payload, string $header, ?string $signature): Request
    {
        $request = Request::create('/webhook', 'POST', [], [], [], [], $payload);

        if ($signature !== null) {
            $request->headers->set($header, $signature);
        }

        return $request;
    }

    public function test_ipag_webhook_signature(): void
    {
        $gateway = new IpagGateway($this->config('segredo'));

        $payload = '{"event":"paid"}';
        $signature = hash_hmac('sha256', $payload, 'segredo');

        // Assinatura válida
        $this->assertTrue($gateway->validateWebhook($this->request($payload, 'X-Ipag-Signature', $signature)));

        // Assinatura inválida
        $this->assertFalse($gateway->validateWebhook($this->request($payload, 'X-Ipag-Signature', 'errada')));

        // Sem assinatura
        $this->assertFalse($gateway->validateWebhook($this->request($payload, 'X-Ipag-Signature', null)));
    }

    public function test_pagarme_webhook_signature(): void
    {
        $gateway = new PagarMeGateway($this->config('outro-segredo'));

        $payload = '{"type":"charge.paid"}';
        $signature = hash_hmac('sha256', $payload, 'outro-segredo');

        // Assinatura válida
        $this->assertTrue($gateway->validateWebhook($this->request($payload, 'X-PagarMe-Signature', $signature)));

        // Assinatura inválida
        $this->assertFalse($gateway->validateWebhook($this->request($payload, 'X-PagarMe-Signature', 'errada')));

        // Sem assinatura
        $this->assertFalse($gateway->validateWebhook($this->request($payload, 'X-PagarMe-Signature', null)));
    }

    public function test_webhook_without_secret_is_rejected(): void
    {
        $gateway = new IpagGateway($this->config(''));

        $payload = '{"event":"paid"}';

        $this->assertFalse(
            $gateway->validateWebhook($this->request($payload, 'X-Ipag-Signature', hash_hmac('sha256', $payload, '')))
        );
    }

}
