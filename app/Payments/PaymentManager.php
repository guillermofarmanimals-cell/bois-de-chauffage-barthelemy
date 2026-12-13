<?php

namespace App\Payments;

use App\Models\Order;

class PaymentManager
{
    public function __construct(
        private DemoDriver $demo,
        private OfflineDriver $offline,
        private RedsysDriver $redsys,
        private StripeDriver $stripe,
        private PaypalDriver $paypal,
    ) {}

    public function start(string $method, Order $order, string $origin): PaymentResult
    {
        if (in_array($method, ['banktransfer', 'cashondelivery'], true)) {
            return $this->offline->start($order, $origin);
        }

        if (config('shop.payment_driver') !== 'live') {
            return $this->demo->start($order, $origin);
        }

        $driver = $this->driverFor($method);
        if ($driver === null || ! $driver->configured()) {
            return $this->demo->start($order, $origin);
        }

        return $driver->start($order, $origin);
    }

    public function paypal(): PaypalDriver
    {
        return $this->paypal;
    }

    private function driverFor(string $method): ?PaymentDriver
    {
        return match ($method) {
            'paypal' => $this->paypal,
            'card' => config('shop.card_provider') === 'stripe' ? $this->stripe : $this->redsys,
            'bizum' => new RedsysDriver(bizum: true),
            default => null,
        };
    }
}
