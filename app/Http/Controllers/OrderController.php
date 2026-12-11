<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::where('user_id', auth()->id())
            ->withCount('items as line_count')
            ->withSum('items as unit_count', 'quantity')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('orders.index', [
            'orders' => $orders,
            'title' => 'Order history — RockBottom',
            'bodyClass' => 'account-page',
            'navActive' => 'account',
            'accountActive' => 'orders',
        ]);
    }

    public function show(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 404);

        $items = OrderItem::where('order_id', $order->id)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->select('order_items.*', 'products.image')
            ->orderBy('order_items.id')
            ->get();

        $payment = $order->payments()->orderByDesc('id')->first();

        return view('orders.show', [
            'order' => $order,
            'items' => $items,
            'payment' => $payment,
            'title' => 'Order ' . rb_order_no((int) $order->id) . ' — RockBottom',
            'bodyClass' => 'account-page',
            'navActive' => 'account',
            'accountActive' => 'orders',
        ]);
    }

    public function confirmation(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 404);

        $items = OrderItem::where('order_id', $order->id)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->select('order_items.*', 'products.image')
            ->orderBy('order_items.id')
            ->get();

        $payment = $order->payments()->orderByDesc('id')->first();

        return view('orders.confirmation', [
            'order' => $order,
            'items' => $items,
            'payment' => $payment,
            'title' => 'Order ' . rb_order_no((int) $order->id) . ' received — RockBottom',
            'bodyClass' => 'account-page confirmation-page',
            'navActive' => 'account',
        ]);
    }
}
