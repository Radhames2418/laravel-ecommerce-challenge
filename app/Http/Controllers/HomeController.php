<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user()?->load('cart.items');
        $cartItems = $user?->cart?->items->pluck('quantity', 'product_id') ?? collect();
        $products = Product::all();

        $productsData = $products->map(function ($product) use ($cartItems) {
            return [
                'id'             => $product->id,
                'name'           => $product->name,
                'price'          => $product->price,
                'stock_quantity' => $product->stock_quantity,
                'already_in_cart'=> $cartItems->get($product->id, 0),
            ];
        });

        return Inertia::render('home', [
            'products'          => $productsData,
            'cartTotalQuantity' => $cartItems->sum(),
        ]);
    }
}