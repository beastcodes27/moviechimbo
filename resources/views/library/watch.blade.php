@extends('layouts.app')
@section('title', 'Watch '.$movie->title.($episode ? ' '.$episode->code : ''))

@section('content')
<div class="mx-auto px-4 py-8 sm:px-6 {{ $movie->isSeries() ? 'max-w-[1440px]' : 'max-w-6xl' }}">
    <a href="{{ route('library.index') }}" class="text-sm text-zinc-400 hover:text-white">← My library</a>

    <div class="mt-4 {{ $movie->isSeries() ? 'grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]' : '' }}">
        <div>
            <div class="aspect-video overflow-hidden rounded-2xl bg-black ring-1 ring-white/10">
                @if($source)
                    <x-video-player :source="$source" :title="$movie->title.($episode ? ' '.$episode->code : '')" :poster="$episode?->thumbnail_url ?? $movie->poster_url" />
                @else
                    <div class="grid size-full place-items-center p-8 text-center text-zinc-400">
                        <div>
                            <div class="text-5xl">🎬</div>
                            <p class="mt-4">{{ $episode ? "This episode's video hasn't been added yet." : ($movie->isSeries() ? 'No episodes have been added yet.' : "The video for this title hasn't been added yet.") }}</p>
                            <p class="text-sm text-zinc-500">It will appear here automatically once it's available.</p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    @if($episode)
                        <div class="font-ticket text-xs tracking-[0.2em] text-brand-300 uppercase">{{ $movie->title }} · {{ $episode->code }}</div>
                        <h1 class="mt-1 text-2xl font-bold">{{ $episode->display_title }}</h1>
                        <p class="text-sm text-zinc-400">Season {{ $episode->season }}, episode {{ $episode->number }}@if($episode->duration_minutes) · {{ $episode->duration_minutes }}m @endif</p>
                    @else
                        <h1 class="text-2xl font-bold">{{ $movie->title }}</h1>
                        <p class="text-sm text-zinc-400">{{ $movie->release_year }} · {{ $movie->length_label }} · {{ $movie->age_rating }}</p>
                    @endif
                </div>
                <div class="flex gap-2">
                    @if($episode?->video_path)
                        <a href="{{ route('library.episodes.download', [$movie, $episode]) }}" class="btn-ghost">⬇ Download</a>
                    @elseif(! $episode && $movie->video_path)
                        <a href="{{ route('library.download', $movie) }}" class="btn-ghost">⬇ Download</a>
                    @endif
                    @if($next ?? null)
                        <a href="{{ route('library.watch', [$movie, 'episode' => $next->id]) }}" class="btn-primary">Next: {{ $next->code }} →</a>
                    @endif
                </div>
            </div>
            <p class="mt-4 max-w-3xl text-sm text-zinc-300 sm:text-base {{ $movie->isSeries() ? 'line-clamp-3 lg:line-clamp-none' : '' }}">{{ $movie->synopsis }}</p>
        </div>

        @if($movie->isSeries() && $seasons->isNotEmpty())
            {{-- Episode list, grouped by season --}}
            <aside class="card max-h-[80vh] self-start overflow-y-auto p-2">
                @foreach($seasons as $season => $list)
                    <div class="sticky top-0 bg-ink-900 px-3 pt-3 pb-2 font-ticket text-[11px] tracking-[0.25em] text-zinc-500 uppercase">Season {{ $season }} · {{ $list->count() }} {{ Str::plural('episode', $list->count()) }}</div>
                    @foreach($list as $ep)
                        @php $current = $episode?->is($ep); @endphp
                        <a href="{{ route('library.watch', [$movie, 'episode' => $ep->id]) }}" @if($current) aria-current="true" @endif
                           class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ $current ? 'bg-brand-400/15 text-white ring-1 ring-brand-400/40' : 'text-zinc-300 hover:bg-white/5' }}">
                            @if($ep->thumbnail_url)
                                <span class="relative block aspect-video w-20 shrink-0 overflow-hidden rounded bg-ink-800">
                                    <img src="{{ $ep->thumbnail_url }}" alt="" loading="lazy" class="size-full object-cover">
                                    <span class="absolute bottom-0 left-1 font-display text-base leading-none {{ $current ? 'text-brand-300' : 'text-white' }} drop-shadow-[0_1px_2px_rgb(0_0_0/0.9)]">{{ $ep->number }}</span>
                                </span>
                            @else
                                <span class="w-8 shrink-0 font-display text-xl {{ $current ? 'text-brand-300' : 'text-zinc-600' }}">{{ $ep->number }}</span>
                            @endif
                            <span class="min-w-0 flex-1 truncate">{{ $ep->display_title }}</span>
                            @if($current)
                                <svg class="size-4 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                            @elseif($ep->duration_minutes)
                                <span class="shrink-0 text-xs text-zinc-500">{{ $ep->duration_minutes }}m</span>
                            @endif
                        </a>
                    @endforeach
                @endforeach
            </aside>
        @endif
    </div>
</div>
@endsection
