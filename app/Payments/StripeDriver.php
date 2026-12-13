<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeDriver implements PaymentDriver
{
    public function code(): string
    {
        return 'stripe';
    }

    public function configured(): bool
    {
        return filled(config('shop.stripe.secret'));
    }

    public function start(Order $order, string $origin): PaymentResult
    {
        $response = Http::withToken((string) config('shop.stripe.secret'))
            ->asForm()
            ->timeout(20)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $origin.'/commande/confirmation?order='.$order->number.'&paid=1',
                'cancel_url' => $origin.'/commande?annule=1',
                'client_reference_id' => $order->number,
                'line_items[0][quantity]' => '1',
                'line_items[0][price_data][currency]' => 'eur',
                'line_items[0][price_data][unit_amount]' => (string) (int) round(((float) $order->total) * 100),
                'line_items[0][price_data][product_data][name]' => 'Commande '.$order->number,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException($response->json('error.message') ?: 'Stripe a refusé la session');
        }

        return new PaymentResult(mode: 'redirect', url: $response->json('url'), reference: $response->json('id'));
    }
}
