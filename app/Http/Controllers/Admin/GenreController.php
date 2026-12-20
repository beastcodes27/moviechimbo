<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenreController extends Controller
{
    public function index()
    {
        return view('admin.genres.index', ['genres' => Genre::withCount('movies')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', 'unique:genres,name']]);
        Genre::create($data);

        return back()->with('status', "Genre {$data['name']} added.");
    }

    public function update(Request $request, Genre $genre)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', Rule::unique('genres', 'name')->ignore($genre)]]);
        $genre->update($data);

        return back()->with('status', 'Genre renamed.');
    }

    public function destroy(Genre $genre)
    {
        $genre->delete();

        return back()->with('status', "Genre {$genre->name} deleted.");
    }
}
