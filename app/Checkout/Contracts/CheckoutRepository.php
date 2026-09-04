<?php

namespace App\Checkout\Contracts;

use App\Checkout\Data\CartSnapshot;
use App\Checkout\Data\CheckoutResult;

interface CheckoutRepository
{
    /** All reads and writes in the callback share one transaction. */
    public function transaction(callable $operation): CheckoutResult;

    /** Lock the user's cart, its items and products until the transaction ends. */
    public function lockCart(int $userId): ?CartSnapshot;

    /** Persist the order, decrement stock and clear the locked cart atomically. */
    public function placeOrder(int $userId, CartSnapshot $cart, int $totalCents): CheckoutResult;
}
