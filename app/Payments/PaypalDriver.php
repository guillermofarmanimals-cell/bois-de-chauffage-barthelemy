<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaypalDriver implements PaymentDriver
{
    public function code(): string
    {
        return 'paypal';
    }

    public function configured(): bool
    {
        return filled(config('shop.paypal.client_id')) && filled(config('shop.paypal.secret'));
    }

    public function start(Order $order, string $origin): PaymentResult
    {
        $token = $this->token();
        $response = Http::withToken($token)
            ->timeout(20)
            ->post($this->base().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $order->number,
                    'amount' => ['currency_code' => 'EUR', 'value' => number_format((float) $order->total, 2, '.', '')],
                    'description' => 'Commande '.$order->number.' Tienda Biomasa',
                ]],
                'application_context' => [
                    'return_url' => $origin.'/commande/paypal/retour?order='.$order->number,
                    'cancel_url' => $origin.'/commande?annule=1',
                    'brand_name' => 'Tienda Biomasa',
                    'user_action' => 'PAY_NOW',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException($response->json('message') ?: 'PayPal n\'a pas créé la commande');
        }

        $approve = collect($response->json('links') ?? [])->firstWhere('rel', 'approve');

        return new PaymentResult(
            mode: 'redirect',
            url: $approve['href'] ?? null,
            reference: $response->json('id'),
        );
    }

    public function capture(string $paypalOrderId): void
    {
        $response = Http::withToken($this->token())
            ->timeout(20)
            ->post($this->base().'/v2/checkout/orders/'.$paypalOrderId.'/capture');

        if (! $response->successful()) {
            throw new RuntimeException('La capture PayPal a échoué');
        }
    }

    private function token(): string
    {
        $response = Http::asForm()
            ->withBasicAuth((string) config('shop.paypal.client_id'), (string) config('shop.paypal.secret'))
            ->timeout(20)
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $response->successful()) {
            throw new RuntimeException('PayPal a refusé l\'authentification');
        }

        return (string) $response->json('access_token');
    }

    private function base(): string
    {
        return config('shop.paypal.env') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
