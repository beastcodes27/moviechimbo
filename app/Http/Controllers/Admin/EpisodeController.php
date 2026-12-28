<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Movie;
use App\Rules\PlayableVideoUrl;
use App\Support\MediaInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EpisodeController extends Controller
{
    public function index(Movie $movie)
    {
        abort_unless($movie->isSeries(), 404);

        $episodes = $movie->episodes()->get();

        return view('admin.episodes.index', [
            'movie' => $movie,
            'seasons' => $episodes->groupBy('season'),
            'episode' => new Episode([
                'season' => $episodes->max('season') ?? 1,
                'number' => ($episodes->where('season', $episodes->max('season') ?? 1)->max('number') ?? 0) + 1,
            ]),
        ]);
    }

    public function store(Request $request, Movie $movie)
    {
        abort_unless($movie->isSeries(), 404);

        $episode = $movie->episodes()->create($this->validated($request, $movie));

        return back()->with('status', "{$episode->code} added.");
    }

    /** Paste many links at once: one per line, numbered after the season's last episode. */
    public function bulk(Request $request, Movie $movie)
    {
        abort_unless($movie->isSeries(), 404);

        $request->validate([
            'season' => ['required', 'integer', 'between:1,100'],
            'links' => ['required', 'string', 'max:100000'],
        ]);

        $links = collect(preg_split('/\s+/', trim($request->links)))->filter()->values();
        $errors = [];
        foreach ($links as $i => $link) {
            (new PlayableVideoUrl)->validate('link', $link, function () use (&$errors, $i, $link) {
                $errors['links'][] = 'Line '.($i + 1).': "'.str($link)->limit(60).'" is not a YouTube, Vimeo, Google Drive or direct .mp4/.webm link.';
            });
        }
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $season = (int) $request->season;
        $next = ($movie->episodes()->where('season', $season)->max('number') ?? 0) + 1;
        foreach ($links as $link) {
            $movie->episodes()->create(['season' => $season, 'number' => $next++, 'video_url' => $link]);
        }

        return back()->with('status', $links->count().' episodes added to season '.$season.'.');
    }

    public function edit(Movie $movie, Episode $episode)
    {
        return view('admin.episodes.edit', ['movie' => $movie, 'episode' => $episode]);
    }

    public function update(Request $request, Movie $movie, Episode $episode)
    {
        $episode->update($this->validated($request, $movie, $episode));

        return redirect()->route('admin.movies.episodes.index', $movie)->with('status', "{$episode->code} updated.");
    }

    public function destroy(Movie $movie, Episode $episode)
    {
        if ($episode->video_path) {
            Storage::disk('local')->delete($episode->video_path);
        }
        if ($episode->thumbnail_path) {
            Storage::disk('public')->delete($episode->thumbnail_path);
        }
        $episode->delete();

        return back()->with('status', "{$episode->code} deleted.");
    }

    private function validated(Request $request, Movie $movie, ?Episode $episode = null): array
    {
        $data = $request->validate([
            'season' => ['required', 'integer', 'between:1,100'],
            'number' => ['required', 'integer', 'between:1,10000',
                Rule::unique('episodes')->where('movie_id', $movie->id)->where('season', $request->integer('season'))->ignore($episode)],
            'title' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'between:1,1000'],
            'video_source' => ['nullable', Rule::in(['upload', 'link'])],
            'video_url' => ['nullable', 'url', 'max:2048', new PlayableVideoUrl],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.(1024 * 1024 * 4)], // 4 GB
        ], ['number.unique' => 'That season already has an episode with this number.']);

        // Episode files are private like movie files: only buyers reach them.
        MediaInput::apply($request, $data, $episode, 'video', 'video_path', 'video_url', 'local', 'episodes');

        return $data;
    }
}
