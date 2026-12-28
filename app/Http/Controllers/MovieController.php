<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\SubscriptionPackage;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'exists:genres,slug'],
            'sort' => ['nullable', 'in:newest,oldest,rating,price_asc,price_desc,title'],
            'type' => ['nullable', 'in:movie,series'],
        ]);

        $movies = Movie::published()
            ->ofType($request->type)
            ->with('genres')
            ->withCount('episodes')
            ->when($request->q, function ($q, $term) {
                $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                    ->orWhere('director', 'like', "%{$term}%")
                    ->orWhere('cast', 'like', "%{$term}%"));
            })
            ->when($request->genre, fn ($q, $slug) => $q->whereHas('genres', fn ($g) => $g->where('slug', $slug)))
            ->tap(fn ($q) => match ($request->sort) {
                'oldest' => $q->orderBy('release_year'),
                'rating' => $q->orderByDesc('rating'),
                'price_asc' => $q->orderBy('price_cents'),
                'price_desc' => $q->orderByDesc('price_cents'),
                'title' => $q->orderBy('title'),
                'newest' => $q->latest(),
                default => $q->orderByDesc('release_year')->latest(),
            })
            ->paginate(18)
            ->withQueryString();

        return view('movies.index', [
            'movies' => $movies,
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Movie $movie)
    {
        abort_unless($movie->is_published || $request->user()?->is_admin, 404);

        $movie->load('genres');

        $related = Movie::published()
            ->with('genres')
            ->whereKeyNot($movie->id)
            ->whereHas('genres', fn ($q) => $q->whereIn('genres.id', $movie->genres->pluck('id')))
            ->inRandomOrder()
            ->take(6)
            ->get();

        return view('movies.show', [
            'movie' => $movie,
            'related' => $related,
            'canWatch' => $request->user()?->canWatch($movie) ?? false,
            'seasons' => $movie->isSeries() ? $movie->episodes()->get()->groupBy('season') : collect(),
            'cheapestPackage' => SubscriptionPackage::where('is_active', true)->orderBy('price_cents')->first(),
        ]);
    }
}
