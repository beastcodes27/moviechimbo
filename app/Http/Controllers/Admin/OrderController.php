<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:paid,pending,failed'],
            'type' => ['nullable', 'in:movie,subscription'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return view('admin.orders.index', [
            'orders' => Order::with(['user', 'subscriptionPackage'])->withCount('items')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->type === 'subscription', fn ($q) => $q->whereNotNull('subscription_days'))
                ->when($request->type === 'movie', fn ($q) => $q->whereNull('subscription_days'))
                ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w
                    ->where('reference', 'like', "%{$t}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$t}%"))))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('user', 'items', 'subscriptionPackage', 'subscription')]);
    }
}
