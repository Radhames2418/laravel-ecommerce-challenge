<?php

namespace App\Http\Controllers;

use App\Actions\Checkout;
use App\Checkout\CheckoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request, Checkout $checkout): RedirectResponse
    {
        try {
            $checkout->execute($request->user()->id);
        } catch (CheckoutException $exception) {
            throw ValidationException::withMessages([$exception->field => $exception->getMessage()]);
        }

        return back();
    }
}
