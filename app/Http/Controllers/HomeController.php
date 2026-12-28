<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\SubscriptionPackage;

class HomeController extends Controller
{
    public function __invoke()
    {
        $slides = Movie::published()->where('is_featured', true)->with('genres')->withCount('episodes')->latest()->take(6)->get();
        if ($slides->isEmpty()) {
            $slides = Movie::published()->with('genres')->withCount('episodes')->latest()->take(3)->get();
        }

        // "Trending" = best sellers first, then highest rated.
        $trending = Movie::published()->with('genres')->withCount('buyers')
            ->orderByDesc('buyers_count')->orderByDesc('rating')->take(24)->get();

        return view('home', [
            'slides' => $slides,
            'trending' => $trending,
            'trendingTabs' => $trending->flatMap->genres->unique('id')->sortBy('name')->values(),
            'recentlyAdded' => Movie::published()->with('genres')->latest()->take(16)->get(),
            'topRated' => Movie::published()->with('genres')->whereNotNull('rating')->orderByDesc('rating')->take(16)->get(),
            'categories' => Genre::whereHas('movies', fn ($q) => $q->published())
                ->withCount(['movies' => fn ($q) => $q->published()])
                ->orderByDesc('movies_count')->take(6)->get(),
            'packages' => SubscriptionPackage::where('is_active', true)->orderBy('price_cents')->take(3)->get(),
            'subscription' => auth()->user()?->activeSubscription(),
        ]);
    }
}
