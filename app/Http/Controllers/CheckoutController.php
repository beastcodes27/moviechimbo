<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function create(Request $request, Cart $cart, PaymentGateway $gateway)
    {
        $movies = $cart->movies($request->user()->id);

        if ($movies->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty.');
        }

        return view('checkout.create', [
            'movies' => $movies,
            'totalCents' => $movies->sum('price_cents'),
            'gateway' => $gateway,
        ]);
    }

    public function store(Request $request, Cart $cart, PaymentGateway $gateway)
    {
        $user = $request->user();
        $movies = $cart->movies($user->id);

        if ($movies->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty.');
        }

        if (! $gateway->isConfigured()) {
            return back()->withErrors(['payment' => 'Payments are temporarily unavailable. Please try again later.']);
        }

        $request->validate($gateway->checkoutRules());

        // Prices are taken from the database at this moment, never from the form.
        $order = DB::transaction(function () use ($user, $movies, $gateway) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => Order::PENDING,
                'total_cents' => $movies->sum('price_cents'),
                'currency' => config('shop.currency'),
                'payment_gateway' => $gateway->name(),
            ]);

            foreach ($movies as $movie) {
                $order->items()->create([
                    'movie_id' => $movie->id,
                    'title' => $movie->title,
                    'price_cents' => $movie->price_cents,
                ]);
            }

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
            $cart->clear();

            return redirect()->route('orders.show', $order)
                ->with('status', 'Payment successful! Your movies are ready in your library.');
        }

        // Pending: a hosted page to finish on, or a prompt on the customer's phone.
        return $result->redirectUrl
            ? redirect()->away($result->redirectUrl)
            : redirect()->route('orders.show', $order)->with('payment_message', $result->message);
    }
}
