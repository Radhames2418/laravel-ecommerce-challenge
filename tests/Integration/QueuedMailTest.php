<?php

use App\Actions\Checkout;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;

uses(Tests\TestCase::class, DatabaseMigrations::class);

test('a worker processes the low stock email without failed jobs', function () {
    config(['queue.default' => 'database']);
    // Explicit opt-in delivers only to the local Mailpit SMTP service.
    if (getenv('MAILPIT_SMOKE') === '1') {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mailpit',
            'mail.mailers.smtp.port' => 1025, 'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.url' => null, 'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null]);
    }
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'QA checkout email', 'stock_quantity' => 6]);
    $cart = $user->cart()->create();
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    app(Checkout::class)->execute($user->id);
    $this->assertDatabaseCount('jobs', 1);
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1]);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
});
