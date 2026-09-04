<?php

namespace App\Checkout;

use RuntimeException;

final class CheckoutException extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
