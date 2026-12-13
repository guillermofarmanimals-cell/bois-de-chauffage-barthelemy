<?php

use App\Domain\Money;

function format_eur(float|int|string|null $value): string
{
    return Money::formatEUR((float) ($value ?? 0));
}
