<?php

use App\Jobs\SendLowStockEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    Bus::fake([SendLowStockEmail::class]);
});

function checkoutCart(User $user, Product $product, int $quantity = 1)
{
    $cart = $user->cart()->create();
    $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);

    return $cart;
}

test('checkout requires authentication', function () {
    $this->post('/checkout')->assertRedirect('/login');
    $this->assertDatabaseCount('orders', 0);
});

test('users cannot update or delete another users cart items', function () {
    $product = Product::factory()->create(['stock_quantity' => 20]);
    $otherCart = checkoutCart(User::factory()->create(), $product, 2);
    $item = $otherCart->items()->first();
    $user = User::factory()->create();
    $user->cart()->create();

    $this->actingAs($user)->patch('/cart/'.$item->id, ['quantity' => 1])->assertNotFound();
    $this->delete('/cart/'.$item->id)->assertNotFound();
    expect($item->fresh()->quantity)->toBe(2);
});

test('checkout uses server prices and clears only the current users cart', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => '12.35', 'stock_quantity' => 20]);
    $cart = checkoutCart($user, $product, 3);
    $otherCart = checkoutCart(User::factory()->create(), $product, 1);

    $this->actingAs($user)->from('/cart')->post('/checkout', [
        'total_price' => 0.01, 'cart_id' => $otherCart->id,
    ])->assertRedirect('/cart')->assertSessionHasNoErrors();

    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total_price' => '37.05']);
    $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 3, 'price' => '12.35']);
    expect($product->fresh()->stock_quantity)->toBe(17);
    expect($cart->items()->count())->toBe(0);
    expect($otherCart->items()->count())->toBe(1);
    Bus::assertNothingDispatched();
});

test('checkout rejects missing and empty carts', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/checkout')->assertSessionHasErrors();
    $user->cart()->create();
    $this->post('/checkout')->assertSessionHasErrors();
    $this->assertDatabaseCount('orders', 0);
});

test('insufficient stock rolls back the entire checkout', function () {
    $user = User::factory()->create();
    $first = Product::factory()->create(['stock_quantity' => 20]);
    $second = Product::factory()->create(['stock_quantity' => 1]);
    $cart = checkoutCart($user, $first, 2);
    $cart->items()->create(['product_id' => $second->id, 'quantity' => 2]);

    $this->actingAs($user)->post('/checkout')->assertSessionHasErrors();

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
    expect($first->fresh()->stock_quantity)->toBe(20);
    expect($second->fresh()->stock_quantity)->toBe(1);
    expect($cart->items()->count())->toBe(2);
    Bus::assertNothingDispatched();
});

test('repeating checkout does not create a second order', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock_quantity' => 20]);
    checkoutCart($user, $product, 2);

    $this->actingAs($user)->post('/checkout')->assertSessionHasNoErrors();
    $this->post('/checkout')->assertSessionHasErrors();

    expect(Order::count())->toBe(1);
    expect($product->fresh()->stock_quantity)->toBe(18);
});

test('low stock notification is marked for dispatch after commit', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock_quantity' => 6]);
    checkoutCart($user, $product);

    $this->actingAs($user)->post('/checkout')->assertSessionHasNoErrors();

    Bus::assertDispatched(SendLowStockEmail::class, fn ($job) => $job->product->id === $product->id && $job->afterCommit === true
    );
});

test('a later stock failure does not dispatch an earlier low stock notification', function () {
    $user = User::factory()->create();
    $first = Product::factory()->create(['stock_quantity' => 6]);
    $second = Product::factory()->create(['stock_quantity' => 0]);
    $cart = checkoutCart($user, $first);
    $cart->items()->create(['product_id' => $second->id, 'quantity' => 1]);

    $this->actingAs($user)->post('/checkout')->assertSessionHasErrors('stock');

    expect($first->fresh()->stock_quantity)->toBe(6);
    $this->assertDatabaseCount('orders', 0);
    Bus::assertNothingDispatched();
});
