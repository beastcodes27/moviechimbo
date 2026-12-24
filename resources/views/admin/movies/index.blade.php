@extends('layouts.admin')
@section('title', 'Manage movies')

@section('admin')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Movies</h1>
        <div class="flex w-full flex-wrap gap-2 sm:w-auto sm:gap-3">
            <form class="w-full sm:w-auto"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search titles…" class="input py-2"></form>
            <a href="{{ route('admin.movies.create') }}" class="btn-primary flex-1 whitespace-nowrap sm:flex-none">+ Add movie</a>
            <a href="{{ route('admin.movies.create', ['type' => 'series']) }}" class="btn-ghost flex-1 whitespace-nowrap sm:flex-none">+ Add series</a>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm [&_td]:whitespace-nowrap">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr><th class="px-4 py-3">Title</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Sales</th><th class="px-4 py-3">Video</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($movies as $movie)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('movies.show', $movie) }}" class="font-medium hover:text-brand-300">{{ $movie->title }}</a>
                            <div class="text-xs text-zinc-500">{{ $movie->isSeries() ? 'Series · ' : '' }}{{ $movie->release_year }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $movie->price }}</td>
                        <td class="px-4 py-3">{{ $movie->buyers_count }}</td>
                        <td class="px-4 py-3">@if($movie->isSeries())<a href="{{ route('admin.movies.episodes.index', $movie) }}" class="{{ $movie->episodes_count ? 'text-emerald-400' : 'text-amber-300' }} hover:underline">{{ $movie->episodes_count }} eps</a>@elseif($movie->video_path)<span class="text-emerald-400" title="Uploaded file">✓ File</span>@elseif($movie->has_video)<span class="text-sky-300" title="Video link">✓ Link</span>@else<span class="text-zinc-600">—</span>@endif</td>
                        <td class="px-4 py-3 space-x-1">
                            @if($movie->is_published)
                                <span class="badge bg-emerald-500/10 text-emerald-300 ring-emerald-500/30">Live</span>
                            @else
                                <span class="badge bg-zinc-500/10 text-zinc-400 ring-zinc-500/30">Draft</span>
                            @endif
                            @if($movie->is_featured)<span class="badge bg-brand-400/10 text-brand-300 ring-brand-400/30">Featured</span>@endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('library.watch', $movie) }}" class="mr-3 text-zinc-300 hover:underline">Watch</a>
                            @if($movie->isSeries())<a href="{{ route('admin.movies.episodes.index', $movie) }}" class="mr-3 text-zinc-300 hover:underline">Episodes</a>@endif
                            <a href="{{ route('admin.movies.edit', $movie) }}" class="text-brand-300 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" class="inline" onsubmit="return confirm('Delete {{ addslashes($movie->title) }}?')">
                                @csrf @method('DELETE')
                                <button class="ml-3 text-red-400 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No movies yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $movies->links() }}</div>
@endsection
