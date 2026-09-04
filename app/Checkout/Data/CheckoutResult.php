<?php

namespace App\Checkout\Data;

final readonly class CheckoutResult
{
    public function __construct(public int $orderId, public int $totalCents) {}
}
