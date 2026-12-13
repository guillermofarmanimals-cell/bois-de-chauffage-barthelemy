<?php

namespace App\Payments;

class PaymentResult
{
    /**
     * @param  array{endpoint: string, fields: array<string, string>}|null  $form
     */
    public function __construct(
        public string $mode,
        public ?string $url = null,
        public ?array $form = null,
        public ?string $reference = null,
    ) {}
}
