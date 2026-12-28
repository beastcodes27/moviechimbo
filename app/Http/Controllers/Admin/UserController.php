<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** Filter chips: key => label. */
    public const FILTERS = [
        'all' => 'All',
        'customers' => 'Paying customers',
        'no_purchases' => 'Never bought',
        'pending' => 'Pending payment',
        'active' => 'Active (7 days)',
        'inactive' => 'Inactive (30+ days)',
        'new' => 'New this week',
        'admins' => 'Admins',
    ];

    public const SORTS = [
        'newest' => 'Newest',
        'last_seen' => 'Last seen',
        'top_spenders' => 'Top spenders',
        'most_titles' => 'Most titles owned',
        'name' => 'Name A–Z',
    ];

    public function index(Request $request)
    {
        $request->validate([
            'filter' => ['nullable', 'in:'.implode(',', array_keys(self::FILTERS))],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $filter = $request->input('filter', 'all');

        $users = User::query()
            ->withCount(['orders as paid_orders_count' => fn ($q) => $q->where('status', Order::PAID), 'library'])
            ->withSum(['orders as spent_cents' => fn ($q) => $q->where('status', Order::PAID)], 'total_cents')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->tap(fn ($q) => $this->applyFilter($q, $filter))
            ->tap(fn ($q) => match ($request->input('sort', 'newest')) {
                'last_seen' => $q->orderByRaw('last_seen_at is null')->orderByDesc('last_seen_at'),
                'top_spenders' => $q->orderByDesc('spent_cents'),
                'most_titles' => $q->orderByDesc('library_count'),
                'name' => $q->orderBy('name'),
                default => $q->latest(),
            })
            ->paginate(25)
            ->withQueryString();

        // Count for every chip, respecting the search box.
        $counts = collect(self::FILTERS)->map(fn ($label, $key) => User::query()
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->tap(fn ($q) => $this->applyFilter($q, $key))
            ->count());

        return view('admin.users.index', [
            'users' => $users,
            'filter' => $filter,
            'counts' => $counts,
            'onlineCount' => User::where('last_seen_at', '>=', now()->subMinutes(15))->count(),
        ]);
    }

    public function show(User $user)
    {
        $paid = $user->orders()->where('status', Order::PAID);

        return view('admin.users.show', [
            'user' => $user,
            'spentCents' => (int) (clone $paid)->sum('total_cents'),
            'paidOrders' => (clone $paid)->count(),
            'orders' => $user->orders()->withCount('items')->latest()->take(20)->get(),
            'library' => $user->library()->orderByPivot('created_at', 'desc')->get(),
            'subscription' => $user->activeSubscription(),
        ]);
    }

    private function applyFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'customers' => $query->whereHas('orders', fn ($q) => $q->where('status', Order::PAID)),
            'no_purchases' => $query->where('is_admin', false)->whereDoesntHave('orders', fn ($q) => $q->where('status', Order::PAID)),
            'pending' => $query->whereHas('orders', fn ($q) => $q->where('status', Order::PENDING)),
            'active' => $query->where('last_seen_at', '>=', now()->subDays(7)),
            'inactive' => $query->where(fn ($q) => $q->where('last_seen_at', '<', now()->subDays(30))
                ->orWhere(fn ($n) => $n->whereNull('last_seen_at')->where('created_at', '<', now()->subDays(30)))),
            'new' => $query->where('created_at', '>=', now()->subDays(7)),
            'admins' => $query->where('is_admin', true),
            default => null,
        };
    }
}
