<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $activeProducts = Product::where('active', 1)->count();
        $customerCount = User::where('role', 'customer')->count();
        $orderCount = Order::count();
        $revenue = (float) Order::where('status', '<>', 'Cancelled')->sum('total');
        $pendingCount = Order::where('status', 'Pending')->count();
        $unreadMessages = ContactMessage::where('status', 'new')->count();

        $recentOrders = Order::query()
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->select('orders.*', 'users.name as customer')
            ->selectRaw('(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = orders.id) AS units')
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->limit(7)
            ->get();

        $lowStock = Product::where('active', 1)
            ->where('stock', '<=', 3)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'stock', 'image']);

        $newCustomers = User::where('role', 'customer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get(['name', 'email', 'created_at']);

        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        return view('admin.dashboard', [
            'activeProducts' => $activeProducts,
            'customerCount' => $customerCount,
            'orderCount' => $orderCount,
            'revenue' => $revenue,
            'pendingCount' => $pendingCount,
            'unreadMessages' => $unreadMessages,
            'recentOrders' => $recentOrders,
            'lowStock' => $lowStock,
            'newCustomers' => $newCustomers,
            'greeting' => $greeting,
            'adminTitle' => 'Dashboard',
            'adminActive' => 'dashboard',
        ]);
    }
}
