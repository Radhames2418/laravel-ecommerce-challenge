<?php

namespace App\Checkout\Data;

final readonly class CartSnapshot
{
    /** @param list<CheckoutLine> $lines */
    public function __construct(public int $id, public array $lines) {}
}
