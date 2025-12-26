<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ShoppingCartController extends Controller
{
    public function index()
    {
        $user = auth()->user()->load('cart.items.product');
        $cartItems = $user->cart?->items ?? collect();
        $items = $cartItems->map(function ($item) {
            return [
                'id'             => $item->id,
                'product_id'     => $item->product_id,
                'name'           => $item->product->name,
                'price'          => $item->product->price,
                'quantity'       => $item->quantity,
                'stock_quantity' => $item->product->stock_quantity,
                'max_available'  => $item->product->stock_quantity,
                'subtotal'       => $item->product->price * $item->quantity,
            ];
        });

        return Inertia::render('shopping-cart', [
            'cartItems'  => $items,
            'totalOrder' => $items->sum('subtotal'),
            'totalItems' => $items->sum('quantity'),
        ]);
    }
}
