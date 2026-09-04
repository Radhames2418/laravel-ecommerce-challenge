<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('a registered buyer verifies email adds a product and checks out', function () {
    Notification::fake();
    $this->post('/register', ['name' => 'QA Buyer', 'email' => 'buyer@example.test',
        'password' => 'demo-password-123', 'password_confirmation' => 'demo-password-123'])->assertSessionHasNoErrors();
    $user = User::where('email', 'buyer@example.test')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmail::class);
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5),
        ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->get($url)->assertRedirect();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $product = Product::factory()->create(['price' => '12.35', 'stock_quantity' => 20]);
    $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $this->get('/cart')->assertOk();
    $this->from('/cart')->post('/checkout')->assertRedirect('/cart')->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total_price' => '24.70']);
    $this->assertDatabaseCount('cart_items', 0);
});
