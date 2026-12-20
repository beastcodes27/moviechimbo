<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function create(Request $request, Cart $cart)
    {
        $movies = $cart->movies($request->user()->id);

        if ($movies->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty.');
        }

        return view('checkout.create', [
            'movies' => $movies,
            'totalCents' => $movies->sum('price_cents'),
            'gateway' => config('shop.gateway'),
        ]);
    }

    public function store(Request $request, Cart $cart, PaymentGateway $gateway)
    {
        $user = $request->user();
        $movies = $cart->movies($user->id);

        if ($movies->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty.');
        }

        if ($gateway->name() === 'demo') {
            $request->validate([
                'card_name' => ['required', 'string', 'max:100'],
                'card_number' => ['required', 'string', 'regex:/^[\d\s]{12,23}$/'],
            ]);
        }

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

        return match ($result->status) {
            'paid' => $this->complete($order, $result->reference, $cart),
            'redirect' => redirect()->away($result->redirectUrl),
            default => tap(back()->withInput($request->except('card_number'))
                ->withErrors(['payment' => $result->message]), fn () => $order->markFailed()),
        };
    }

    private function complete(Order $order, ?string $reference, Cart $cart)
    {
        $order->markPaid($reference);
        $cart->clear();

        return redirect()->route('orders.show', $order)
            ->with('status', 'Payment successful! Your movies are ready in your library.');
    }
}
