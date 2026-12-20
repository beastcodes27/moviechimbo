<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => Order::with('user')->withCount('items')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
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
        return view('admin.orders.show', ['order' => $order->load('user', 'items')]);
    }
}
