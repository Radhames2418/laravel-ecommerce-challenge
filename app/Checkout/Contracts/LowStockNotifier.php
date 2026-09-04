<?php

namespace App\Checkout\Contracts;

interface LowStockNotifier
{
    /** Enqueue notifications only if the current transaction commits. */
    public function afterCommit(int $productId): void;
}
