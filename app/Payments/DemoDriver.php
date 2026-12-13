<?php

namespace App\Payments;

use App\Models\Order;

class DemoDriver implements PaymentDriver
{
    public function code(): string
    {
        return 'demo';
    }

    public function configured(): bool
    {
        return true;
    }

    public function start(Order $order, string $origin): PaymentResult
    {
        return new PaymentResult(mode: 'demo');
    }
}
