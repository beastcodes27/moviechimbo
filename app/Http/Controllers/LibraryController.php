<?php

namespace App\Http\Controllers;

use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $subscription = $user->is_admin ? null : $user->activeSubscription();

        // Admins see the whole catalogue (drafts too), subscribers every published title, everyone else nothing yet.
        $movies = match (true) {
            $user->is_admin => Movie::with('genres')->orderBy('title'),
            $subscription !== null => Movie::published()->with('genres')->orderBy('title'),
            default => Movie::query()->whereRaw('1 = 0'),
        };

        return view('library.index', [
            'movies' => $movies->paginate(24),
            'subscription' => $subscription,
        ]);
    }

    public function watch(Request $request, Movie $movie)
    {
        $this->authorizeViewer($request, $movie);

        // Popularity: one view per viewer per title every 6 hours (admins don't count).
        if (! $request->user()->is_admin && Cache::add("viewed:{$request->user()->id}:{$movie->id}", true, now()->addHours(6))) {
            $movie->newQuery()->whereKey($movie->id)->increment('views_count');
        }

        if (! $movie->isSeries()) {
            return view('library.watch', ['movie' => $movie, 'episode' => null, 'source' => $movie->video_source]);
        }

        // Series: play ?episode=<id>, or the first episode.
        $episodes = $movie->episodes()->get();
        $episode = $episodes->firstWhere('id', (int) $request->query('episode')) ?? $episodes->first();
        $index = $episode ? $episodes->search(fn ($e) => $e->is($episode)) : null;

        return view('library.watch', [
            'movie' => $movie,
            'episode' => $episode,
            'source' => $episode?->setRelation('movie', $movie)->video_source,
            'seasons' => $episodes->groupBy('season'),
            'next' => $index !== null ? $episodes->get($index + 1) : null,
        ]);
    }

    /** Streams the file. BinaryFileResponse handles HTTP Range, so seeking works. */
    public function stream(Request $request, Movie $movie)
    {
        $this->authorizeViewer($request, $movie);

        return $this->streamFile($movie->video_path);
    }

    public function download(Request $request, Movie $movie)
    {
        $this->authorizeViewer($request, $movie);

        return $this->downloadFile($movie->video_path, Str::slug($movie->title));
    }

    public function streamEpisode(Request $request, Movie $movie, Episode $episode)
    {
        $this->authorizeViewer($request, $movie);

        return $this->streamFile($episode->video_path);
    }

    public function downloadEpisode(Request $request, Movie $movie, Episode $episode)
    {
        $this->authorizeViewer($request, $movie);

        return $this->downloadFile($episode->video_path, Str::slug("{$movie->title} s{$episode->season}e{$episode->number}"));
    }

    private function authorizeViewer(Request $request, Movie $movie): void
    {
        abort_unless($request->user()->canWatch($movie), 403);
    }

    private function streamFile(?string $path)
    {
        return response()->file($this->localPath($path), ['Cache-Control' => 'private, no-store']);
    }

    private function downloadFile(?string $path, string $name)
    {
        return response()->download($this->localPath($path), $name.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    private function localPath(?string $path): string
    {
        $disk = Storage::disk('local'); // private: storage/app/private
        abort_unless($path && $disk->exists($path), 404, 'Video file not available yet.');

        return $disk->path($path);
    }
}
