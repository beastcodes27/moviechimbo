@extends('layouts.admin')
@section('title', 'Manage movies')

@section('admin')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Movies</h1>
        <div class="flex w-full flex-wrap gap-2 sm:w-auto sm:gap-3">
            <form class="flex w-full gap-2 sm:w-auto">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search titles…" class="input py-2">
                <select name="genre" class="input w-36 py-2" onchange="this.form.submit()" aria-label="Filter by category">
                    <option value="">All categories</option>
                    @foreach($genres as $genre)
                        <option value="{{ $genre->slug }}" @selected(request('genre') === $genre->slug)>{{ $genre->name }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.movies.create') }}" class="btn-primary flex-1 whitespace-nowrap sm:flex-none">+ Add movie</a>
            <a href="{{ route('admin.movies.create', ['type' => 'series']) }}" class="btn-ghost flex-1 whitespace-nowrap sm:flex-none">+ Add series</a>
        </div>
    </div>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">
            <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm [&_td]:whitespace-nowrap">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr><th class="px-4 py-3">Title</th><th class="px-4 py-3">Categories</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Sales</th><th class="px-4 py-3">Video</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($movies as $movie)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('movies.show', $movie) }}" class="font-medium hover:text-brand-300">{{ $movie->title }}</a>
                            <div class="text-xs text-zinc-500">{{ $movie->isSeries() ? 'Series · ' : '' }}{{ $movie->release_year }}</div>
                        </td>
                        <td class="max-w-[260px] px-4 py-3 whitespace-normal">
                            @forelse($movie->genres as $genre)
                                <span class="badge mr-1 mb-1 bg-white/5 text-zinc-300 ring-white/15">{{ $genre->name }}</span>
                            @empty
                                <span class="text-xs text-zinc-600">No categories</span>
                            @endforelse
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
                            <button type="button" class="mr-3 text-zinc-300 hover:underline"
                                    data-quick-edit
                                    data-action="{{ route('admin.movies.quick-update', $movie) }}"
                                    data-title="{{ $movie->title }}"
                                    data-genres="{{ $movie->genres->pluck('id')->join(',') }}">Quick edit</button>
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
                    <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500">No movies yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $movies->links() }}</div>

    {{-- Quick edit dialog: rename a title and change its categories without opening the full form --}}
    <dialog id="quick-edit-dialog" class="m-auto w-[min(92vw,32rem)] rounded-xl bg-ink-900 p-0 text-zinc-100 backdrop:bg-black/70">
        <form method="POST" id="quick-edit-form" class="space-y-5 p-6">
            @csrf @method('PUT')
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-lg font-bold">Quick edit</h2>
                <button type="button" data-quick-edit-close class="text-zinc-400 hover:text-white" aria-label="Close">✕</button>
            </div>
            <div>
                <label class="label" for="quick-title">Title</label>
                <input id="quick-title" name="title" class="input" required>
            </div>
            <fieldset>
                <legend class="label">Categories</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($genres as $genre)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="genres[]" value="{{ $genre->id }}" class="peer sr-only">
                            <span class="badge px-3 py-1.5 text-sm text-zinc-400 ring-white/15 peer-checked:bg-brand-400/15 peer-checked:text-brand-300 peer-checked:ring-brand-400/40 peer-focus-visible:ring-2">{{ $genre->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="flex gap-3">
                <button class="btn-primary flex-1">Save changes</button>
                <button type="button" data-quick-edit-close class="btn-ghost">Cancel</button>
            </div>
        </form>
    </dialog>
@endsection
