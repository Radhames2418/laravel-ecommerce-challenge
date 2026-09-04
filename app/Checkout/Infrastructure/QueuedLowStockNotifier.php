<?php

namespace App\Checkout\Infrastructure;

use App\Checkout\Contracts\LowStockNotifier;
use App\Jobs\SendLowStockEmail;
use App\Models\Product;

class QueuedLowStockNotifier implements LowStockNotifier
{
    public function afterCommit(int $productId): void
    {
        SendLowStockEmail::dispatch(Product::findOrFail($productId))->afterCommit();
    }
}
