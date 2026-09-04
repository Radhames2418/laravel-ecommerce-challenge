<?php

namespace App\Checkout\Infrastructure;

use App\Checkout\Contracts\CheckoutRepository;
use App\Checkout\Data\CartSnapshot;
use App\Checkout\Data\CheckoutLine;
use App\Checkout\Data\CheckoutResult;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EloquentCheckoutRepository implements CheckoutRepository
{
    public function transaction(callable $operation): CheckoutResult
    {
        return DB::transaction($operation, 3);
    }

    public function lockCart(int $userId): ?CartSnapshot
    {
        User::whereKey($userId)->lockForUpdate()->firstOrFail();
        $cart = Cart::where('user_id', $userId)->lockForUpdate()->first();

        if (! $cart) {
            return null;
        }

        $items = $cart->items()->orderBy('id')->lockForUpdate()->get();
        // Consistent product lock ordering reduces deadlock risk across carts.
        $products = Product::whereIn('id', $items->pluck('product_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $lines = [];
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $lines[] = new CheckoutLine(
                $item->product_id,
                $item->quantity,
                $product ? $this->cents((string) $product->price) : 0,
                $product ? $product->stock_quantity : 0,
            );
        }

        return new CartSnapshot($cart->id, $lines);
    }

    public function placeOrder(int $userId, CartSnapshot $cart, int $totalCents): CheckoutResult
    {
        $order = Order::create([
            'user_id' => $userId,
            'total_price' => $this->decimal($totalCents),
        ]);

        foreach ($cart->lines as $line) {
            $order->items()->create([
                'product_id' => $line->productId,
                'quantity' => $line->quantity,
                'price' => $this->decimal($line->unitPriceCents),
            ]);
            Product::whereKey($line->productId)->decrement('stock_quantity', $line->quantity);
        }

        Cart::whereKey($cart->id)->where('user_id', $userId)->firstOrFail()->items()->delete();

        return new CheckoutResult($order->id, $totalCents);
    }

    private function cents(string $price): int
    {
        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
