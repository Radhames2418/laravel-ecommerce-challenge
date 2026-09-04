<?php

namespace App\Checkout\Data;

final readonly class CheckoutLine
{
    public function __construct(
        public int $productId,
        public int $quantity,
        public int $unitPriceCents,
        public int $availableStock,
    ) {}
}
