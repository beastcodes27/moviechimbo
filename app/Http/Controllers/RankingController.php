<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    public function __invoke(Request $request)
    {
        $tab = $request->query('tab') === 'popular' ? 'popular' : 'rated';

        $movies = Movie::published()->with('genres')->withCount('episodes')
            ->when($tab === 'rated', fn ($q) => $q->whereNotNull('rating')->orderByDesc('rating'))
            ->when($tab === 'popular', fn ($q) => $q->orderByDesc('views_count')->orderByDesc('rating'))
            ->take(50)
            ->get();

        return view('ranking', ['movies' => $movies, 'tab' => $tab]);
    }
}
