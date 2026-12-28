<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:active,expired'],
            'package' => ['nullable', 'integer', 'exists:subscription_packages,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $subscriptions = Subscription::with(['user', 'package'])
            ->when($request->status === 'active', fn ($q) => $q->where('ends_at', '>', now()))
            ->when($request->status === 'expired', fn ($q) => $q->where('ends_at', '<=', now()))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('package_name', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->when($request->package, fn ($q, $id) => $q->where('subscription_package_id', $id))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'selectedPackage' => $request->package ? SubscriptionPackage::find($request->package) : null,
            'counts' => [
                'all' => Subscription::count(),
                'active' => Subscription::where('ends_at', '>', now())->count(),
                'expired' => Subscription::where('ends_at', '<=', now())->count(),
            ],
        ]);
    }
}
