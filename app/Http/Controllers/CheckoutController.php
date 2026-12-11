<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart, private OrderService $orders)
    {
    }

    public function index()
    {
        $totals = $this->cart->totals();
        if (!$totals['rows']) {
            return redirect()->route('cart')->with('info', 'Your bag is empty — find a treasure first.');
        }

        $user = auth()->user()->fresh();

        return view('checkout', [
            'totals' => $totals,
            'profile' => $user,
            'title' => 'Checkout — RockBottom',
            'bodyClass' => 'checkout-page',
            'navActive' => 'account',
        ]);
    }

    public function store(Request $request)
    {
        $totals = $this->cart->totals();
        if (!$totals['rows']) {
            return redirect()->route('cart')->with('info', 'Your bag is empty — find a treasure first.');
        }

        $data = [
            'phone' => trim((string) $request->input('phone', '')),
            'address' => trim((string) $request->input('address', '')),
            'notes' => trim((string) $request->input('notes', '')),
        ];

        $validator = Validator::make($data, [
            'phone' => ['required', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'address' => ['required', 'min:10', 'max:500'],
            'notes' => ['nullable', 'max:500'],
        ], [
            'phone.required' => 'Enter a phone number we can call for delivery.',
            'phone.regex' => 'Enter a phone number we can call for delivery.',
            'address.required' => 'Enter your full delivery address.',
            'address.min' => 'Enter your full delivery address.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('checkout')
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $order = $this->orders->place(auth()->user(), $data['phone'], $data['address'], $data['notes']);
        } catch (\RuntimeException $e) {
            return redirect()->route('checkout')
                ->withInput()
                ->with('checkout_error', $e->getMessage() !== ''
                    ? $e->getMessage()
                    : 'Your order could not be placed just now. Please try again.');
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('checkout')
                ->withInput()
                ->with('checkout_error', 'Your order could not be placed just now. Please try again.');
        }

        return redirect()->route('orders.confirmation', $order);
    }
}
