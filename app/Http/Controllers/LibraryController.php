<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        return view('library.index', [
            // Admins see the whole catalogue; customers see what they bought.
            'movies' => $request->user()->is_admin
                ? Movie::with('genres')->orderBy('title')->paginate(24)
                : $request->user()->library()->with('genres')->orderByPivot('created_at', 'desc')->paginate(24),
        ]);
    }

    public function watch(Request $request, Movie $movie)
    {
        $this->authorizeOwner($request, $movie);

        return view('library.watch', ['movie' => $movie]);
    }

    /** Streams the file. BinaryFileResponse handles HTTP Range, so seeking works. */
    public function stream(Request $request, Movie $movie)
    {
        $this->authorizeOwner($request, $movie);

        return response()->file($this->videoPath($movie), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function download(Request $request, Movie $movie)
    {
        $this->authorizeOwner($request, $movie);

        $ext = pathinfo($movie->video_path, PATHINFO_EXTENSION);

        return response()->download($this->videoPath($movie), Str::slug($movie->title).'.'.$ext);
    }

    private function authorizeOwner(Request $request, Movie $movie): void
    {
        abort_unless($request->user()->canWatch($movie), 403);
    }

    private function videoPath(Movie $movie): string
    {
        $disk = Storage::disk('local'); // private: storage/app/private
        abort_unless($movie->video_path && $disk->exists($movie->video_path), 404, 'Video file not available yet.');

        return $disk->path($movie->video_path);
    }
}
