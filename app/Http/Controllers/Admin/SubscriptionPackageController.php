<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPackage;
use App\Support\Money;
use Illuminate\Http\Request;

class SubscriptionPackageController extends Controller
{
    public function index()
    {
        return view('admin.packages.index', [
            'packages' => SubscriptionPackage::query()
                ->withCount([
                    'subscriptions',
                    'subscriptions as active_subscriptions_count' => fn ($q) => $q->where('ends_at', '>', now()),
                ])
                ->orderBy('price_cents')
                ->get(),
        ]);
    }

    public function create()
    {
        return view('admin.packages.form', [
            'package' => new SubscriptionPackage(['is_active' => true, 'duration_days' => 30]),
        ]);
    }

    public function store(Request $request)
    {
        $package = SubscriptionPackage::create($this->validated($request));

        return redirect()->route('admin.packages.index')->with('status', "{$package->name} package created.");
    }

    public function edit(SubscriptionPackage $package)
    {
        return view('admin.packages.form', ['package' => $package]);
    }

    public function update(Request $request, SubscriptionPackage $package)
    {
        $package->update($this->validated($request));

        return redirect()->route('admin.packages.index')->with('status', "{$package->name} package updated.");
    }

    public function toggle(SubscriptionPackage $package)
    {
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('status', "{$package->name} is now ".($package->is_active ? 'visible' : 'hidden').' to customers.');
    }

    public function destroy(SubscriptionPackage $package)
    {
        $name = $package->name;
        $hadSubscribers = $package->subscriptions()->exists();
        $package->delete();

        return back()->with('status', $hadSubscribers
            ? "{$name} deleted. Existing subscribers keep access until they expire."
            : "{$name} deleted.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'duration_days' => ['required', 'integer', 'between:1,3650'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price_cents' => Money::toCents($data['price']),
            'duration_days' => (int) $data['duration_days'],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
