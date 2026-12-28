<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Balance;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paid = Order::where('status', Order::PAID);

        return view('admin.dashboard', [
            'collectedCents' => Balance::collectedCents(),
            'withdrawnCents' => Balance::withdrawnCents(),
            'availableCents' => Balance::availableCents(),
            'revenue30Cents' => (clone $paid)->where('paid_at', '>=', now()->subDays(30))->sum('total_cents'),
            'ordersCount' => (clone $paid)->count(),
            'customersCount' => User::where('is_admin', false)->count(),
            'activeSubscribers' => Subscription::where('ends_at', '>', now())->distinct()->count('user_id'),
            'moviesCount' => Movie::count(),
            'topMovies' => OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', Order::PAID)
                ->select('order_items.title', DB::raw('count(*) as sales'), DB::raw('sum(order_items.price_cents) as revenue_cents'))
                ->groupBy('order_items.title')
                ->orderByDesc('sales')
                ->take(5)
                ->get(),
            'recentOrders' => Order::with('user')->latest()->take(8)->get(),
        ]);
    }
}
