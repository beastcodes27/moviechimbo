<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, Cart $cart)
    {
        $movies = $cart->movies($request->user()?->id);

        return view('cart.index', [
            'movies' => $movies,
            'totalCents' => $movies->sum('price_cents'),
        ]);
    }

    public function store(Request $request, Movie $movie, Cart $cart)
    {
        abort_unless($movie->is_published, 404);

        if ($request->user()?->owns($movie)) {
            return back()->with('status', "You already own {$movie->title}.");
        }

        $cart->add($movie);

        return back()->with('status', "{$movie->title} added to your cart.");
    }

    public function destroy(Movie $movie, Cart $cart)
    {
        $cart->remove($movie);

        return back()->with('status', "{$movie->title} removed from your cart.");
    }
}
