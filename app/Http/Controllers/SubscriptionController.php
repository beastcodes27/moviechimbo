<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SubscriptionPackage;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        return view('subscriptions.index', [
            'packages' => SubscriptionPackage::where('is_active', true)->orderBy('price_cents')->get(),
            'subscription' => $request->user()?->activeSubscription(),
        ]);
    }

    public function checkout(Request $request, SubscriptionPackage $package, PaymentGateway $gateway)
    {
        abort_unless($package->is_active, 404);

        return view('subscriptions.checkout', [
            'package' => $package,
            'gateway' => $gateway,
            'subscription' => $request->user()->activeSubscription(),
        ]);
    }

    public function store(Request $request, SubscriptionPackage $package, PaymentGateway $gateway)
    {
        abort_unless($package->is_active, 404);

        $user = $request->user();

        if (! $gateway->isConfigured()) {
            return back()->withErrors(['payment' => 'Payments are temporarily unavailable. Please try again later.']);
        }

        $request->validate($gateway->checkoutRules());

        // Prices and durations are taken from the package at this moment, never from the form.
        $order = DB::transaction(function () use ($user, $package, $gateway) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => Order::PENDING,
                'total_cents' => $package->price_cents,
                'currency' => config('shop.currency'),
                'payment_gateway' => $gateway->name(),
                'subscription_package_id' => $package->id,
                'subscription_days' => $package->duration_days,
            ]);

            $order->items()->create([
                'title' => $package->name,
                'price_cents' => $package->price_cents,
            ]);

            return $order;
        });

        $result = $gateway->charge($order, $request);

        if ($result->gatewayOrderId) {
            $order->update(['gateway_order_id' => $result->gatewayOrderId]);
        }

        if ($result->status === PaymentResult::FAILED) {
            $order->markFailed();

            return back()->withInput($request->except('card_number'))->withErrors(['payment' => $result->message]);
        }

        if ($result->status === PaymentResult::PAID) {
            $order->markPaid($result->reference);

            return redirect()->route('orders.show', $order)
                ->with('status', 'Payment successful! Your package is active. Enjoy every movie and series.');
        }

        // Pending: a hosted page to finish on, or a prompt on the customer's phone.
        return $result->redirectUrl
            ? redirect()->away($result->redirectUrl)
            : redirect()->route('orders.show', $order)->with('payment_message', $result->message);
    }
}
