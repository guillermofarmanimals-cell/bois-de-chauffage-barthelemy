<?php

namespace App\Payments;

use App\Models\Order;

class OfflineDriver implements PaymentDriver
{
    public function code(): string
    {
        return 'offline';
    }

    public function configured(): bool
    {
        return true;
    }

    public function start(Order $order, string $origin): PaymentResult
    {
        return new PaymentResult(mode: 'offline');
    }
}
