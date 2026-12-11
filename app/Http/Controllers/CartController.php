<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $totals = $this->cart->totals();
        $items = $totals['rows'];
        $itemCount = array_sum(array_column($items, 'qty'));
        $freeAt = (float) config('rockbottom.free_shipping_at');
        $remaining = max(0, $freeAt - (float) $totals['subtotal']);
        $progress = min(100, (float) $totals['subtotal'] / $freeAt * 100);

        return view('cart', [
            'totals' => $totals,
            'items' => $items,
            'itemCount' => $itemCount,
            'remaining' => $remaining,
            'progress' => $progress,
            'title' => 'Your bag — RockBottom',
            'bodyClass' => 'bag-page',
            'navActive' => 'account',
        ]);
    }

    public function add(Request $request)
    {
        [$ok, $message] = $this->cart->add(
            (int) $request->input('product_id', 0),
            (int) $request->input('quantity', 1)
        );

        return redirect('/#shop')->with($ok ? 'success' : 'error', $message);
    }

    public function update(Request $request)
    {
        $quantities = $request->input('quantity', []);
        if (is_array($quantities)) {
            $before = $this->cart->map();
            $error = null;
            foreach ($quantities as $pid => $qty) {
                $pid = (int) $pid;
                if ($pid < 1 || !is_scalar($qty)) {
                    continue;
                }
                [$ok, $message] = $this->cart->setQty($pid, (int) $qty);
                if (!$ok && $error === null) {
                    $error = $message;
                }
            }
            if ($error !== null) {
                return redirect()->route('cart')->with('error', $error);
            }
            if ($this->cart->map() === $before) {
                return redirect()->route('cart')->with('info', 'Your bag is unchanged.');
            }
            return redirect()->route('cart')->with('success', 'Your bag has been updated.');
        }

        return redirect()->route('cart');
    }

    public function remove(Request $request)
    {
        $pid = (int) $request->input('product_id', 0);
        if ($pid > 0) {
            $this->cart->remove($pid);
            return redirect()->route('cart')->with('info', 'That treasure was removed from your bag.');
        }
        return redirect()->route('cart');
    }

    public function clear()
    {
        $this->cart->clear();
        return redirect()->route('cart')->with('info', 'Your bag is empty again.');
    }
}
