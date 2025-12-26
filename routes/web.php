<?php

use App\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShoppingCartController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    
    Route::prefix('cart')->name('cart.')->group(function () {
        Route::get('/', [ShoppingCartController::class, 'index'])->name('index');
        Route::post('/', [CartController::class, 'store'])->name('store');
        Route::patch('/{id}', [CartController::class, 'update'])->name('update');
        Route::delete('/{id}', [CartController::class, 'destroy'])->name('destroy');
    });

    Route::post('/checkout', [OrderController::class, 'store'])->name('checkout.store');
    Route::redirect('dashboard', '/cart')->name('dashboard');
});

require __DIR__.'/settings.php';