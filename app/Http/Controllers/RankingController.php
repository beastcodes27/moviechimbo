<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    public function __invoke(Request $request)
    {
        $tab = $request->query('tab') === 'bestsellers' ? 'bestsellers' : 'rated';

        $movies = Movie::published()->with('genres')->withCount('buyers')
            ->when($tab === 'rated', fn ($q) => $q->whereNotNull('rating')->orderByDesc('rating'))
            ->when($tab === 'bestsellers', fn ($q) => $q->orderByDesc('buyers_count')->orderByDesc('rating'))
            ->take(50)
            ->get();

        return view('ranking', ['movies' => $movies, 'tab' => $tab]);
    }
}
