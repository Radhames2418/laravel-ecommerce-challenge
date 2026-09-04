<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyCartItemRequest;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function store(StoreCartItemRequest $request)
    {
        DB::transaction(function () use ($request) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $cart = $user->cart()->firstOrCreate([]);
            $cart = $user->cart()->lockForUpdate()->firstOrFail();
            $cartItem = $cart->items()->where('product_id', $request->validated('product_id'))->lockForUpdate()->first();
            $product = Product::whereKey($request->validated('product_id'))->lockForUpdate()->firstOrFail();
            $currentQuantity = $cartItem ? $cartItem->quantity : 0;
            $newQuantity = $currentQuantity + $request->validated('quantity');

            if ($newQuantity > $product->stock_quantity) {
                throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
            }

            if ($cartItem) {
                $cartItem->update(['quantity' => $newQuantity]);
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $request->validated('quantity'),
                ]);
            }
        });

        return back();
    }

    public function update(UpdateCartItemRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $cart = $user->cart()->lockForUpdate()->firstOrFail();
            $cartItem = $cart->items()
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();
            $product = Product::whereKey($cartItem->product_id)->lockForUpdate()->firstOrFail();

            if ($request->validated('quantity') > $product->stock_quantity) {
                throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
            }

            $cartItem->update([
                'quantity' => $request->validated('quantity'),
            ]);

            return 'success';
        });

        return back();
    }

    public function destroy(DestroyCartItemRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $cart = $user->cart()->lockForUpdate()->firstOrFail();
            $cartItem = $cart->items()
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $cartItem->delete();
        });

        return back();
    }
}
