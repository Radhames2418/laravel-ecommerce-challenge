<?php

use App\Actions\Checkout;
use App\Checkout\CheckoutException;
use App\Checkout\Contracts\CheckoutRepository;
use App\Checkout\Contracts\LowStockNotifier;
use App\Checkout\Data\CartSnapshot;
use App\Checkout\Data\CheckoutLine;
use App\Checkout\Data\CheckoutResult;

afterEach(fn () => Mockery::close());

function checkoutDependencies(?CartSnapshot $cart): array
{
    $repository = Mockery::mock(CheckoutRepository::class);
    $notifier = Mockery::mock(LowStockNotifier::class);
    $repository->shouldReceive('transaction')->once()->andReturnUsing(fn ($operation) => $operation());
    $repository->shouldReceive('lockCart')->with(7)->once()->andReturn($cart);

    return [$repository, $notifier];
}

test('checkout calculates totals using plain DTOs without Laravel or a database', function () {
    $cart = new CartSnapshot(1, [new CheckoutLine(5, 3, 1235, 20)]);
    [$repository, $notifier] = checkoutDependencies($cart);
    $repository->shouldReceive('placeOrder')->with(7, $cart, 3705)->once()
        ->andReturn(new CheckoutResult(10, 3705));
    $notifier->shouldNotReceive('afterCommit');

    $result = (new Checkout($repository, $notifier))->execute(7);

    expect($result->orderId)->toBe(10)->and($result->totalCents)->toBe(3705);
});

test('checkout rejects an empty snapshot before persistence', function () {
    [$repository, $notifier] = checkoutDependencies(new CartSnapshot(1, []));
    $repository->shouldNotReceive('placeOrder');
    $notifier->shouldNotReceive('afterCommit');

    expect(fn () => (new Checkout($repository, $notifier))->execute(7))
        ->toThrow(CheckoutException::class, 'Your cart is empty.');
});

test('checkout accounts for duplicate product lines before approving inventory', function () {
    $cart = new CartSnapshot(1, [new CheckoutLine(5, 2, 100, 3), new CheckoutLine(5, 2, 100, 3)]);
    [$repository, $notifier] = checkoutDependencies($cart);
    $repository->shouldNotReceive('placeOrder');
    $notifier->shouldNotReceive('afterCommit');

    expect(fn () => (new Checkout($repository, $notifier))->execute(7))
        ->toThrow(CheckoutException::class);
});

test('checkout requests one low stock notification per product', function () {
    $cart = new CartSnapshot(1, [new CheckoutLine(5, 1, 100, 7), new CheckoutLine(5, 1, 100, 7)]);
    [$repository, $notifier] = checkoutDependencies($cart);
    $repository->shouldReceive('placeOrder')->with(7, $cart, 200)->once()
        ->andReturn(new CheckoutResult(10, 200));
    $notifier->shouldReceive('afterCommit')->with(5)->once();

    expect((new Checkout($repository, $notifier))->execute(7)->totalCents)->toBe(200);
});
