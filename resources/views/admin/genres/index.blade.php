@extends('layouts.admin')
@section('title', 'Genres')

@section('admin')
    <h1 class="text-2xl font-bold">Genres</h1>

    <form method="POST" action="{{ route('admin.genres.store') }}" class="mt-6 flex max-w-md gap-3">
        @csrf
        <input name="name" placeholder="New genre name" class="input" required>
        <button class="btn-primary shrink-0">Add</button>
    </form>
    @error('name')<p class="mt-2 text-sm text-red-400">{{ $message }}</p>@enderror

    <div class="card mt-6 max-w-2xl divide-y divide-white/5">
        @foreach($genres as $genre)
            <div class="flex items-center gap-3 p-3">
                <form method="POST" action="{{ route('admin.genres.update', $genre) }}" class="flex flex-1 gap-2">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $genre->name }}" class="input py-1.5">
                    <button class="btn-ghost py-1.5">Rename</button>
                </form>
                <span class="w-20 text-right text-sm text-zinc-500">{{ $genre->movies_count }} movies</span>
                <form method="POST" action="{{ route('admin.genres.destroy', $genre) }}" onsubmit="return confirm('Delete this genre?')">
                    @csrf @method('DELETE')
                    <button class="px-2 text-red-400 hover:text-red-300" aria-label="Delete {{ $genre->name }}">✕</button>
                </form>
            </div>
        @endforeach
    </div>
@endsection
