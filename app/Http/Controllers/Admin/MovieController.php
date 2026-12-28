<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Movie;
use App\Rules\PlayableVideoUrl;
use App\Support\MediaInput;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.movies.index', [
            'movies' => Movie::with('genres')
                ->withCount(['buyers', 'episodes'])
                ->when($request->q, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->when($request->genre, fn ($q, $slug) => $q->whereHas('genres', fn ($g) => $g->where('slug', $slug)))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'genres' => Genre::orderBy('name')->get(),
            'currentGenre' => $request->genre ? Genre::where('slug', $request->genre)->first() : null,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.movies.form', ['movie' => new Movie(['is_published' => true, 'type' => $request->query('type') === 'series' ? 'series' : 'movie']), 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $movie = Movie::create($this->validated($request));
        $movie->genres()->sync($request->input('genres', []));

        return $movie->isSeries()
            ? redirect()->route('admin.movies.episodes.index', $movie)->with('status', "{$movie->title} created. Now add its episodes.")
            : redirect()->route('admin.movies.index')->with('status', "{$movie->title} created.");
    }

    public function edit(Movie $movie)
    {
        return view('admin.movies.form', ['movie' => $movie->load('genres'), 'genres' => Genre::orderBy('name')->get()]);
    }

    public function update(Request $request, Movie $movie)
    {
        $movie->update($this->validated($request, $movie));
        $movie->genres()->sync($request->input('genres', []));

        return redirect()->route('admin.movies.index')->with('status', "{$movie->title} updated.");
    }

    /** Quick edit from the movies list: only the title and categories. */
    public function quickUpdate(Request $request, Movie $movie)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'genres' => ['array'],
            'genres.*' => ['integer', 'exists:genres,id'],
        ]);

        $movie->update(['title' => $data['title']]);
        $movie->genres()->sync($data['genres'] ?? []);

        return back()->with('status', "{$movie->title} updated.");
    }

    public function destroy(Movie $movie)
    {
        if ($movie->buyers()->exists()) {
            // Customers paid for it: hide it from the store but keep it in their libraries.
            $movie->update(['is_published' => false]);

            return back()->with('status', "{$movie->title} has buyers, so it was unpublished instead of deleted.");
        }

        Storage::disk('public')->delete(array_filter([$movie->poster_path, $movie->trailer_path]));
        Storage::disk('local')->delete(array_filter([$movie->video_path, ...$movie->episodes()->pluck('video_path')]));
        $movie->delete();

        return back()->with('status', "{$movie->title} deleted.");
    }

    private function validated(Request $request, ?Movie $movie = null): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(['movie', 'series'])],
            'title' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'synopsis' => ['required', 'string', 'max:5000'],
            'release_year' => ['required', 'integer', 'between:1888,'.(date('Y') + 2)],
            'duration_minutes' => ['required', 'integer', 'between:1,1000'],
            'age_rating' => ['required', Rule::in(['G', 'PG', 'PG-13', 'R', 'NC-17', '18'])],
            'rating' => ['nullable', 'numeric', 'between:0,10'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'director' => ['nullable', 'string', 'max:255'],
            'cast' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'trailer_source' => ['nullable', Rule::in(['upload', 'link'])],
            'trailer_url' => ['nullable', 'url', 'max:2048', new PlayableVideoUrl],
            'video_source' => ['nullable', Rule::in(['upload', 'link'])],
            'video_url' => ['nullable', 'url', 'max:2048', new PlayableVideoUrl],
            'genres' => ['array'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'poster' => ['nullable', 'image', 'max:4096'],
            'trailer' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.(1024 * 500)], // 500 MB
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.(1024 * 1024 * 4)], // 4 GB
        ]);

        $data['type'] ??= $movie?->type ?? 'movie';
        $data['price_cents'] = Money::toCents($data['price']);
        $data['country'] = isset($data['country']) ? strtoupper($data['country']) : null;
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('poster')) {
            if ($movie?->poster_path) {
                Storage::disk('public')->delete($movie->poster_path);
            }
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        // Trailers are public (anyone can watch before buying); movie files stay private and
        // are only reachable through LibraryController's ownership check.
        MediaInput::apply($request, $data, $movie, 'trailer', 'trailer_path', 'trailer_url', 'public', 'trailers');
        if ($data['type'] === 'movie') {
            // A series has no single video: its episodes carry their own (see EpisodeController).
            MediaInput::apply($request, $data, $movie, 'video', 'video_path', 'video_url', 'local', 'videos');
        } else {
            unset($data['video'], $data['video_source'], $data['video_url']);
        }

        unset($data['price'], $data['genres'], $data['poster']);

        return $data;
    }
}
