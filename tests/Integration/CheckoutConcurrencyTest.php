<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

uses(Tests\TestCase::class, DatabaseMigrations::class);

test('simultaneous checkouts cannot oversell or duplicate an order', function (bool $sameCart) {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Requires MySQL row locks and separate processes.');
    }
    $product = Product::factory()->create(['stock_quantity' => 1]);
    $first = User::factory()->create();
    $second = $sameCart ? $first : User::factory()->create();
    foreach (collect([$first, $second])->unique('id') as $user) {
        $cart = $user->cart()->create();
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    }
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'testing',
        'DB_HOST' => config('database.connections.mysql.host'),
        'DB_PORT' => (string) config('database.connections.mysql.port'),
        'DB_USERNAME' => config('database.connections.mysql.username'),
        'DB_PASSWORD' => config('database.connections.mysql.password'),
        'QUEUE_CONNECTION' => 'database'];
    $processes = [];
    $inputs = [];
    try {
        foreach ([$first, $second] as $user) {
            $input = new InputStream;
            $process = new Process([PHP_BINARY, base_path('tests/Support/checkout-worker.php'), (string) $user->id], base_path(), $env);
            $process->setTimeout(15)->setInput($input)->start();
            $processes[] = $process;
            $inputs[] = $input;
            expect($process->waitUntil(fn ($type, $output) => str_contains($output, 'READY')))->toBeTrue();
        }
        DB::beginTransaction();
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        foreach ($inputs as $input) {
            $input->write("GO\n");
            $input->close();
        }
        foreach ($processes as $process) {
            expect($process->waitUntil(fn ($type, $output) => str_contains($output, 'START')))->toBeTrue();
        }
        DB::commit();
        $outputs = [];
        foreach ($processes as $process) {
            $process->wait();
            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
            $outputs[] = $process->getOutput();
        }
        expect(count(array_filter($outputs, fn ($output) => str_contains($output, 'SUCCESS'))))->toBe(1);
        expect(count(array_filter($outputs, fn ($output) => str_contains($output, 'REJECTED:'))))->toBe(1);
        expect($product->fresh()->stock_quantity)->toBe(0);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('jobs', 1);
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop();
            }
        }
    }
})->with([false, true]);
