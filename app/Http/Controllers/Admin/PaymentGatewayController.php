<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGatewayConfig;
use App\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentGatewayController extends Controller
{
    public function index(GatewayManager $gateways)
    {
        return view('admin.payments.index', [
            'gateways' => $gateways->all(),
            'activeKey' => $gateways->activeKey(),
            'saved' => PaymentGatewayConfig::all()->keyBy('key'),
        ]);
    }

    /** Save a gateway's settings. Secret fields left blank keep their current value. */
    public function update(Request $request, string $gateway, GatewayManager $gateways)
    {
        $driver = $this->driver($gateway, $gateways);
        $fields = $driver->settingsFields();

        $request->validate(collect($fields)->mapWithKeys(fn ($f, $key) => [
            "settings.{$key}" => match ($f['type']) {
                'checkbox' => ['nullable', 'boolean'],
                'select' => ['nullable', 'in:'.implode(',', array_keys($f['options'] ?? []))],
                default => ['nullable', 'string', 'max:500'],
            },
        ])->all());

        $config = PaymentGatewayConfig::firstOrNew(['key' => $gateway]);
        $current = $config->credentials ?? [];
        $settings = [];
        foreach ($fields as $key => $field) {
            $value = $request->input("settings.{$key}");
            $settings[$key] = match ($field['type']) {
                'checkbox' => $request->boolean("settings.{$key}"),
                'secret' => filled($value) ? trim($value) : ($current[$key] ?? null),
                default => filled($value) ? trim($value) : null,
            };
        }
        $config->credentials = $settings;
        $config->save();

        return back()->with('status', "{$driver->label()} settings saved.");
    }

    /** Make this the gateway customers pay with. */
    public function activate(string $gateway, GatewayManager $gateways)
    {
        $driver = $this->driver($gateway, $gateways);
        if (! $driver->isConfigured()) {
            return back()->withErrors(['gateway' => "Fill in {$driver->label()}'s required settings before turning it on."]);
        }

        DB::transaction(function () use ($gateway) {
            PaymentGatewayConfig::where('key', '!=', $gateway)->update(['is_active' => false]);
            PaymentGatewayConfig::updateOrCreate(['key' => $gateway], ['is_active' => true]);
        });

        return back()->with('status', "Customers now pay with {$driver->label()}.");
    }

    private function driver(string $gateway, GatewayManager $gateways)
    {
        abort_unless(array_key_exists($gateway, config('shop.gateways')), 404);

        return $gateways->make($gateway);
    }
}
