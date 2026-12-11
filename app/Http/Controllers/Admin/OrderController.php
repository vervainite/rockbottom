<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $statuses = config('rockbottom.order_statuses');
        $status = (string) $request->query('status', 'all');
        if ($status !== 'all' && !in_array($status, $statuses, true)) {
            $status = 'all';
        }

        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) > 80) {
            $search = mb_substr($search, 0, 80);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 12;

        $applyFilters = function ($query) use ($status, $search) {
            if ($status !== 'all') {
                $query->where('orders.status', $status);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($inner) use ($like, $search) {
                    $inner->where('users.name', 'like', $like)
                        ->orWhere('users.email', 'like', $like)
                        ->orWhere('orders.shipping_address', 'like', $like);
                    if (preg_match('/\d+/', $search, $m)) {
                        $inner->orWhere('orders.id', (int) $m[0]);
                    }
                });
            }
        };

        $countQuery = Order::query()->join('users', 'users.id', '=', 'orders.user_id');
        $applyFilters($countQuery);
        $total = $countQuery->count();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $listQuery = Order::query()
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->select('orders.*', 'users.name as customer', 'users.email')
            ->selectRaw('(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = orders.id) AS units')
            ->selectRaw('(SELECT pay.status FROM payments pay WHERE pay.order_id = orders.id ORDER BY pay.id DESC LIMIT 1) AS payment_status')
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage);
        $applyFilters($listQuery);
        $orders = $listQuery->get();

        $statusCounts = ['all' => Order::count()];
        foreach ($statuses as $s) {
            $statusCounts[$s] = Order::where('status', $s)->count();
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'statusCounts' => $statusCounts,
            'pendingCount' => $statusCounts['Pending'],
            'adminTitle' => 'Orders',
            'adminActive' => 'orders',
        ]);
    }

    public function show(Order $order)
    {
        $order->load('user');
        abort_if(!$order->user, 404);

        $items = OrderItem::where('order_id', $order->id)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->select('order_items.*', 'products.image', 'products.slug')
            ->orderBy('order_items.id')
            ->get();

        $payment = $order->payments()->orderByDesc('id')->first();
        $units = (int) $items->sum('quantity');

        return view('admin.orders.show', [
            'order' => $order,
            'items' => $items,
            'payment' => $payment,
            'units' => $units,
            'adminTitle' => 'Order ' . rb_order_no((int) $order->id),
            'adminActive' => 'orders',
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        [$ok, $message] = $this->orders->changeStatus($order, (string) $request->input('status', ''));

        return redirect()->route('admin.orders.show', $order)->with($ok ? 'success' : 'error', $message);
    }
}
