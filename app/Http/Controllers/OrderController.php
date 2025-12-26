<?php

namespace App\Http\Controllers;

use App\Jobs\SendLowStockEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Order;
use App\Models\OrderItem;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {

            $user = $request->user();
            $cart = $user->cart()->with('items.product')->first();

            if (!$cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['Something went wrong!!!']);
            }

            $order = Order::create([
                'user_id'     => $user->id,
                'total_price' => 0,
            ]);

            $totalAmount = 0;

            foreach ($cart->items as $item) {
                $product = $item->product;

                if ($product->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages(['Something went wrong!!!']);
                }

                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'quantity'   => $item->quantity,
                    'price'      => $product->price,
                ]);

                $product->decrement('stock_quantity', $item->quantity);

                if ($product->stock_quantity <= 5) {
                    SendLowStockEmail::dispatch($product);
                }
                $totalAmount += ($product->price * $item->quantity);
            }

            $order->update(['total_price' => $totalAmount]);
            $cart->items()->delete();

            return back();
        });
    }
}
