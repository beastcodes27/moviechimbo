<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Movie;
use App\Rules\PlayableVideoUrl;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.movies.index', [
            'movies' => Movie::withCount('buyers')
                ->when($request->q, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.movies.form', ['movie' => new Movie(['is_published' => true]), 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $movie = Movie::create($this->validated($request));
        $movie->genres()->sync($request->input('genres', []));

        return redirect()->route('admin.movies.index')->with('status', "{$movie->title} created.");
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

    public function destroy(Movie $movie)
    {
        if ($movie->buyers()->exists()) {
            // Customers paid for it: hide it from the store but keep it in their libraries.
            $movie->update(['is_published' => false]);

            return back()->with('status', "{$movie->title} has buyers, so it was unpublished instead of deleted.");
        }

        Storage::disk('public')->delete(array_filter([$movie->poster_path, $movie->trailer_path]));
        Storage::disk('local')->delete(array_filter([$movie->video_path]));
        $movie->delete();

        return back()->with('status', "{$movie->title} deleted.");
    }

    private function validated(Request $request, ?Movie $movie = null): array
    {
        $data = $request->validate([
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
        $this->applyMedia($request, $data, $movie, 'trailer', 'trailer_path', 'trailer_url', 'public', 'trailers');
        $this->applyMedia($request, $data, $movie, 'video', 'video_path', 'video_url', 'local', 'videos');

        unset($data['price'], $data['genres'], $data['poster'], $data['trailer'], $data['video'], $data['trailer_source'], $data['video_source']);

        return $data;
    }

    /**
     * Each video can come from an upload or a link; the admin picks one with a "<field>_source" radio.
     * Choosing a link (and giving one) deletes the uploaded file; choosing upload clears the link.
     */
    private function applyMedia(Request $request, array &$data, ?Movie $movie, string $field, string $pathColumn, string $urlColumn, string $disk, string $dir): void
    {
        $oldPath = $movie?->{$pathColumn};
        $deleteOld = fn () => $oldPath && Storage::disk($disk)->delete($oldPath);

        if ($request->input("{$field}_source") === 'link') {
            $data[$urlColumn] = $data[$urlColumn] ?? null;
            if ($data[$urlColumn]) {
                $deleteOld();
                $data[$pathColumn] = null;
            }

            return;
        }

        $data[$urlColumn] = null;
        if ($request->hasFile($field)) {
            $deleteOld();
            $data[$pathColumn] = $request->file($field)->store($dir, $disk);
        } elseif ($request->boolean("remove_{$field}")) {
            $deleteOld();
            $data[$pathColumn] = null;
        }
    }
}
