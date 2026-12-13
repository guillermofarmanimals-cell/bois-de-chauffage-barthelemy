<?php

namespace App\Payments;

use App\Models\Order;

interface PaymentDriver
{
    public function code(): string;

    public function configured(): bool;

    public function start(Order $order, string $origin): PaymentResult;
}
