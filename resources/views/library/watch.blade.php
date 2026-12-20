@extends('layouts.app')
@section('title', 'Watch '.$movie->title)

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
    <a href="{{ route('library.index') }}" class="text-sm text-zinc-400 hover:text-white">← My library</a>

    <div class="mt-4 aspect-video overflow-hidden rounded-2xl bg-black ring-1 ring-white/10">
        @if($movie->video_path)
            <video controls controlsList="nodownload" class="size-full" preload="metadata">
                <source src="{{ route('library.stream', $movie) }}">
                Your browser does not support HTML5 video.
            </video>
        @else
            <div class="grid size-full place-items-center p-8 text-center text-zinc-400">
                <div>
                    <div class="text-5xl">🎬</div>
                    <p class="mt-4">The video file for this title hasn't been uploaded yet.</p>
                    <p class="text-sm text-zinc-500">It will appear here automatically once it's available.</p>
                </div>
            </div>
        @endif
    </div>

    <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $movie->title }}</h1>
            <p class="text-sm text-zinc-400">{{ $movie->release_year }} · {{ $movie->runtime }} · {{ $movie->age_rating }}</p>
        </div>
        @if($movie->video_path)
            <a href="{{ route('library.download', $movie) }}" class="btn-ghost">⬇ Download</a>
        @endif
    </div>
    <p class="mt-4 max-w-3xl text-zinc-300">{{ $movie->synopsis }}</p>
</div>
@endsection
