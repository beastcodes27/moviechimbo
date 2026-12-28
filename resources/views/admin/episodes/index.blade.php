@extends('layouts.admin')
@section('title', 'Episodes · '.$movie->title)

@section('admin')
    <a href="{{ route('admin.movies.index') }}" class="text-sm text-zinc-400 hover:text-white">← Movies</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $movie->title }}: episodes</h1>
            <p class="text-sm text-zinc-500">{{ $seasons->flatten()->count() }} episodes in {{ $seasons->count() }} {{ Str::plural('season', $seasons->count()) }}. Every package includes all episodes.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.movies.edit', $movie) }}" class="btn-ghost">Edit series details</a>
            <a href="{{ route('library.watch', $movie) }}" class="btn-ghost">Watch</a>
        </div>
    </div>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">
            <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_380px]">
        {{-- Episode list --}}
        <div class="card overflow-hidden">
            @forelse($seasons as $season => $list)
                <div class="bg-white/5 px-4 py-2 text-xs font-semibold tracking-wider text-zinc-400 uppercase">Season {{ $season }}</div>
                <ul class="divide-y divide-white/5">
                    @foreach($list as $ep)
                        <li class="flex items-center gap-4 px-4 py-3 text-sm">
                            <span class="w-8 font-mono text-zinc-500">E{{ $ep->number }}</span>
                            @if($ep->thumbnail_url)
                                <img src="{{ $ep->thumbnail_url }}" alt="" loading="lazy" class="hidden aspect-video w-20 shrink-0 rounded object-cover sm:block">
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">{{ $ep->display_title }}</div>
                                <div class="truncate text-xs text-zinc-500">
                                    @if($ep->video_path) <span class="text-emerald-400">Uploaded file</span>
                                    @elseif($ep->video_url) <span class="text-sky-300">Link</span> · {{ Str::limit($ep->video_url, 50) }}
                                    @else <span class="text-amber-300">No video yet</span>
                                    @endif
                                    @if($ep->duration_minutes) · {{ $ep->duration_minutes }}m @endif
                                </div>
                            </div>
                            <a href="{{ route('library.watch', [$movie, 'episode' => $ep->id]) }}" class="text-zinc-300 hover:underline">Watch</a>
                            <a href="{{ route('admin.movies.episodes.edit', [$movie, $ep]) }}" class="text-brand-300 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.movies.episodes.destroy', [$movie, $ep]) }}" onsubmit="return confirm('Delete {{ $ep->code }}?')">
                                @csrf @method('DELETE')
                                <button class="text-red-400 hover:underline">Delete</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="px-4 py-12 text-center text-sm text-zinc-500">No episodes yet. Add one, or paste a list of links.</p>
            @endforelse
        </div>

        <div class="space-y-6">
            {{-- Add one episode --}}
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.movies.episodes.store', $movie) }}" class="space-y-4">
                @csrf
                <div class="card space-y-4 p-5">
                    <h2 class="font-semibold">Add an episode</h2>
                    @include('admin.episodes.fields')
                </div>
                <x-video-field name="video" label="Episode video" max-size="4 GB" note="Stored privately. Only viewers with an active package can watch it." />
                <button class="btn-primary w-full">Add episode</button>
            </form>

            {{-- Many links at once --}}
            <form method="POST" action="{{ route('admin.movies.episodes.bulk', $movie) }}" class="card space-y-4 p-5">
                @csrf
                <div>
                    <h2 class="font-semibold">Add many episodes from links</h2>
                    <p class="mt-1 text-xs text-zinc-500">One link per line, in episode order. They're numbered after the season's last episode; add titles later if you like.</p>
                </div>
                <div>
                    <label class="label" for="bulk_season">Season</label>
                    <input id="bulk_season" name="season" type="number" min="1" value="{{ old('season', $episode->season) }}" class="input w-24">
                </div>
                <div>
                    <label class="label" for="links">Links</label>
                    <textarea id="links" name="links" rows="6" class="input font-mono text-xs" placeholder="https://youtu.be/…&#10;https://vimeo.com/…&#10;https://cdn.example.com/ep3.mp4">{{ old('links') }}</textarea>
                </div>
                <button class="btn-ghost w-full">Add episodes</button>
            </form>
        </div>
    </div>
@endsection
