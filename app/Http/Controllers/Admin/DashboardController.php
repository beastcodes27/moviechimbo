<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Balance;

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
            'topMovies' => Movie::query()->where('views_count', '>', 0)
                ->orderByDesc('views_count')->take(5)->get(['id', 'title', 'type', 'views_count']),
            'recentOrders' => Order::with('user')->latest()->take(8)->get(),
        ]);
    }
}
