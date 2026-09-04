<?php

use App\Actions\Checkout;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    config(['queue.default' => 'database']);
    $this->buyer = User::factory()->create();
    $product = Product::factory()->create(['stock_quantity' => 6]);
    $cart = $this->buyer->cart()->create();
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
});

test('real queue insertion waits for the outermost transaction commit', function () {
    DB::beginTransaction();
    try {
        app(Checkout::class)->execute($this->buyer->id);
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('orders', 1);
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
    }
});

test('rolling back the outer transaction discards notification and order', function () {
    DB::beginTransaction();
    try {
        app(Checkout::class)->execute($this->buyer->id);
    } finally {
        DB::rollBack();
    }

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('cart_items', 1);
    $this->assertDatabaseHas('products', ['stock_quantity' => 6]);
});
