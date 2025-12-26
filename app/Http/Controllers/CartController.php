<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyCartItemRequest;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function store(StoreCartItemRequest $request)
    {
        DB::transaction(function () use ($request) {
            $user = $request->user();
            $cart = $user->cart()->firstOrCreate([]);
            $product = Product::find($request->product_id);
            $cartItem = $cart->items()->where('product_id', $product->id)->first();
            $currentQuantity = $cartItem ? $cartItem->quantity : 0;
            $newQuantity = $currentQuantity + $request->quantity;

            if ($newQuantity > $product->stock_quantity) {
                throw ValidationException::withMessages(["something is wrong!!!"]);
            }

            if ($cartItem) {
                $cartItem->update(['quantity' => $newQuantity]);
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $request->quantity
                ]);
            }
        });

        return back();
    }

    public function update(UpdateCartItemRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $cartItem = $user->cart?->items()
                ->where('id', $id)
                ->with('product')
                ->firstOrFail();

            if ($request->quantity > $cartItem->product->stock_quantity) {
                throw ValidationException::withMessages(["something is wrong!!!"]);
            }

            $cartItem->update([
                'quantity' => $request->quantity
            ]);

            return 'success';
        });

        return back();
    }

    public function destroy(DestroyCartItemRequest $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $cartItem = $user->cart?->items()
                ->where('id', $id)
                ->firstOrFail();

            $cartItem->delete();
        });

        return back();
    }
}
