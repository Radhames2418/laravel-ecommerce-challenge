<?php

namespace App\Actions;

use App\Checkout\CheckoutException;
use App\Checkout\Contracts\CheckoutRepository;
use App\Checkout\Contracts\LowStockNotifier;
use App\Checkout\Data\CheckoutResult;

class Checkout
{
    public function __construct(
        private readonly CheckoutRepository $repository,
        private readonly LowStockNotifier $notifier,
    ) {}

    public function execute(int $userId): CheckoutResult
    {
        return $this->repository->transaction(function () use ($userId) {
            $cart = $this->repository->lockCart($userId);

            if (! $cart || $cart->lines === []) {
                throw new CheckoutException('cart', 'Your cart is empty.');
            }

            $totalCents = 0;
            $remainingStock = [];

            foreach ($cart->lines as $line) {
                $available = $remainingStock[$line->productId] ?? $line->availableStock;

                if ($line->quantity < 1 || $available < $line->quantity) {
                    throw new CheckoutException('stock', 'One or more items are unavailable in the requested quantity.');
                }

                $remainingStock[$line->productId] = $available - $line->quantity;
                $totalCents += $line->unitPriceCents * $line->quantity;
            }

            $result = $this->repository->placeOrder($userId, $cart, $totalCents);

            foreach ($remainingStock as $productId => $stock) {
                if ($stock <= 5) {
                    $this->notifier->afterCommit($productId);
                }
            }

            return $result;
        });
    }
}
