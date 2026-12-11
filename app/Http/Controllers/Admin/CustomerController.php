<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) > 80) {
            $search = mb_substr($search, 0, 80);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        $query = User::query()
            ->where('role', 'customer')
            ->when($search !== '', function ($builder) use ($search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->leftJoin('orders', 'orders.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.address',
                'users.created_at',
            ])
            ->selectRaw('COUNT(orders.id) AS order_count')
            ->selectRaw("COALESCE(SUM(CASE WHEN orders.status <> 'Cancelled' THEN orders.total ELSE 0 END), 0) AS spent")
            ->selectRaw('MAX(orders.created_at) AS last_order')
            ->groupBy('users.id', 'users.name', 'users.email', 'users.phone', 'users.address', 'users.created_at')
            ->orderByDesc('users.created_at')
            ->orderByDesc('users.id');

        $customers = $query->paginate($perPage);

        $summary = DB::table('users')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN created_at >= (NOW() - INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS recent')
            ->where('role', 'customer')
            ->first();

        return view('admin.customers', [
            'title' => 'Customers',
            'customers' => $customers,
            'search' => $search,
            'summary' => $summary,
        ]);
    }
}
