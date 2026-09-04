<?php

use App\Models\Product;
use App\Models\User;

test('a user without a cart gets 404 when modifying an item', function () {
    $this->actingAs(User::factory()->create());
    $this->patch('/cart/123', ['quantity' => 1])->assertNotFound();
    $this->delete('/cart/123')->assertNotFound();
});

test('unverified users cannot access the cart or checkout', function () {
    $this->actingAs(User::factory()->unverified()->create());
    $this->get('/cart')->assertRedirect(route('verification.notice'));
    $this->post('/checkout')->assertRedirect(route('verification.notice'));
});

test('cart rejects invalid quantities and nonexistent products', function () {
    $this->actingAs(User::factory()->create());
    $product = Product::factory()->create(['stock_quantity' => 2]);
    foreach ([0, -1, 1.5, 'invalid', 3] as $quantity) {
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => $quantity])->assertSessionHasErrors('quantity');
    }
    $this->post('/cart', ['product_id' => 999999, 'quantity' => 1])->assertSessionHasErrors('product_id');
    $this->assertDatabaseCount('cart_items', 0);
});

test('cart merges additions and supports update and removal', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock_quantity' => 5]);
    $this->actingAs($user);
    $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $item = $user->cart->items()->first();
    expect($item->quantity)->toBe(4);
    $this->assertDatabaseCount('cart_items', 1);
    $this->patch('/cart/'.$item->id, ['quantity' => 6])->assertSessionHasErrors('quantity');
    $this->patch('/cart/'.$item->id, ['quantity' => 1])->assertSessionHasNoErrors();
    expect($item->fresh()->quantity)->toBe(1);
    $this->delete('/cart/'.$item->id)->assertSessionHasNoErrors();
    $this->assertDatabaseCount('cart_items', 0);
});
