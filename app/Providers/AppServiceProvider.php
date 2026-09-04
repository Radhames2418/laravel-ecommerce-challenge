<?php

namespace App\Providers;

use App\Checkout\Contracts\CheckoutRepository;
use App\Checkout\Contracts\LowStockNotifier;
use App\Checkout\Infrastructure\EloquentCheckoutRepository;
use App\Checkout\Infrastructure\QueuedLowStockNotifier;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CheckoutRepository::class, EloquentCheckoutRepository::class);
        $this->app->bind(LowStockNotifier::class, QueuedLowStockNotifier::class);
    }

    public function boot(): void
    {
        //
    }
}
