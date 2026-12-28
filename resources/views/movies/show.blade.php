@extends('layouts.app')
@section('title', $movie->title)

@section('content')
<section class="relative isolate overflow-hidden">
    @if($movie->poster_url)
        <img src="{{ $movie->poster_url }}" alt="" class="absolute inset-0 -z-10 size-full scale-110 object-cover opacity-40 blur-3xl">
    @endif
    <div class="absolute inset-0 -z-10"
         style="background: radial-gradient(ellipse at 70% 0%, hsl({{ $movie->poster_hue }} 65% 26% / .85), transparent 65%);"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-ink-950 to-transparent"></div>

    <div class="mx-auto grid max-w-[1440px] gap-6 px-4 py-6 sm:gap-10 sm:px-8 sm:py-12 md:grid-cols-[300px_1fr] md:py-16">
        <x-poster :movie="$movie" class="w-40 shadow-2xl shadow-black/60 ring-1 ring-white/10 sm:w-56 md:w-full" />

        <div>
            @unless($movie->is_published)
                <span class="badge mb-3 bg-yellow-500/10 text-yellow-300 ring-yellow-500/30">Unpublished: visible to admins only</span>
            @endunless
            <h1 class="text-3xl font-extrabold tracking-tight break-words sm:text-6xl">{{ $movie->title }}</h1>
            @if($movie->tagline)<p class="mt-2 text-lg text-zinc-400 italic">{{ $movie->tagline }}</p>@endif

            <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
                @if($movie->rating)
                    <span class="flex items-center gap-1 text-lg font-extrabold text-secondary">★ {{ number_format((float) $movie->rating, 1) }}</span>
                @endif
                @if($movie->isSeries())
                    <span class="rounded bg-secondary px-1.5 py-0.5 text-xs font-extrabold tracking-wider text-brand-500 uppercase">Series</span>
                @else
                    <span class="rounded bg-brand-gradient px-1.5 py-0.5 text-xs font-extrabold text-secondary">HD</span>
                @endif
                <span class="text-zinc-300">{{ $movie->release_year }}</span>
                @if($movie->country)<span class="text-zinc-300">{{ $movie->country }}</span>@endif
                <span class="text-zinc-300">{{ $movie->length_label }}</span>
                <span class="rounded border border-white/20 px-1.5 text-xs text-zinc-300">{{ $movie->age_rating }}</span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($movie->genres as $genre)
                    <a href="{{ route('movies.index', ['genre' => $genre->slug]) }}" class="rounded-full bg-white/[0.06] px-3 py-1 text-sm text-zinc-300 ring-1 ring-white/10 hover:text-white">{{ $genre->name }}</a>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3 sm:mt-8" data-buy-anchor>
                @if($canWatch)
                    <a href="{{ route('library.watch', $movie) }}" class="btn-primary rounded-full px-7 py-3">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Watch now
                    </a>
                    <span class="text-sm font-medium text-secondary">{{ auth()->user()->is_admin ? '✓ Admin access' : '✓ Package active' }}</span>
                @else
                    <a href="{{ route('subscriptions.index') }}" class="btn-primary rounded-full px-7 py-3">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Get a package to watch
                    </a>
                @endif
                @if($movie->has_trailer)
                    <a href="#trailer" class="btn-ghost rounded-full px-6 py-3">Trailer</a>
                @endif
            </div>
            @unless($canWatch)
                <p class="mt-3 text-xs text-zinc-500">
                    Included in every package{{ $cheapestPackage ? ' · from '.$cheapestPackage->price.' for '.$cheapestPackage->duration : '' }} · {{ $movie->isSeries() ? 'all episodes' : 'HD streaming' }} plus the whole catalogue
                </p>
            @endunless

            <p class="mt-8 max-w-3xl leading-relaxed text-zinc-300">{{ $movie->synopsis }}</p>

            <dl class="mt-6 grid max-w-xl grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                @if($movie->director)<dt class="text-zinc-500">Director</dt><dd>{{ $movie->director }}</dd>@endif
                @if($movie->cast)<dt class="text-zinc-500">Cast</dt><dd>{{ $movie->cast }}</dd>@endif
            </dl>
        </div>
    </div>
</section>

@if($movie->has_trailer)
    <section id="trailer" class="mx-auto mt-4 max-w-[1440px] scroll-mt-20 px-4 sm:px-8">
        <h2 class="mb-4 text-xl font-extrabold sm:text-2xl">Trailer</h2>
        <div class="aspect-video max-w-4xl overflow-hidden rounded-2xl ring-1 ring-white/10">
            <x-video-player :source="$movie->trailer_source" :title="$movie->title.' trailer'" :poster="$movie->poster_url" />
        </div>
    </section>
@endif

@if($movie->isSeries() && $seasons->isNotEmpty())
    {{-- Episode guide: titles for everyone, play links for people who can watch --}}
    <section id="episodes" class="mx-auto mt-12 max-w-[1440px] scroll-mt-20 px-4 sm:px-8">
        <x-section-heading title="Episodes" />
        <div class="space-y-8">
            @foreach($seasons as $season => $list)
                <div>
                    <h3 class="mb-3 font-ticket text-xs tracking-[0.25em] text-zinc-500 uppercase">Season {{ $season }} · {{ $list->count() }} {{ Str::plural('episode', $list->count()) }}</h3>
                    <ol class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($list as $ep)
                            <li>
                                @if($canWatch)
                                    <a href="{{ route('library.watch', [$movie, 'episode' => $ep->id]) }}" class="group flex items-center gap-4 rounded-lg bg-ink-900 px-4 py-3 ring-1 ring-white/[0.06] hover:ring-brand-400/40">
                                @else
                                    <div class="flex items-center gap-4 rounded-lg bg-ink-900 px-4 py-3 ring-1 ring-white/[0.06]">
                                @endif
                                    @if($ep->thumbnail_url)
                                        <span class="relative -my-1 -ml-2 block aspect-video w-24 shrink-0 overflow-hidden rounded-md bg-ink-800 sm:w-28">
                                            <img src="{{ $ep->thumbnail_url }}" alt="" loading="lazy" class="size-full object-cover transition group-hover:scale-105 {{ $canWatch ? '' : 'opacity-70' }}">
                                            <span class="absolute bottom-0.5 left-1.5 font-display text-lg leading-none text-white drop-shadow-[0_1px_2px_rgb(0_0_0/0.9)]">{{ $ep->number }}</span>
                                        </span>
                                    @else
                                        <span class="w-8 font-display text-2xl text-zinc-600 group-hover:text-brand-300">{{ $ep->number }}</span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold">{{ $ep->display_title }}</span>
                                        @if($ep->duration_minutes)<span class="text-xs text-zinc-500">{{ $ep->duration_minutes }}m</span>@endif
                                    </span>
                                    @if($canWatch)
                                        <svg class="size-4 text-zinc-500 group-hover:text-brand-300" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                    @else
                                        <svg class="size-4 text-zinc-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-label="Locked"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    @endif
                                @if($canWatch)</a>@else</div>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </section>
@endif

<x-movie-row title="You May Also Like" :movies="$related" />

{{-- Phones: keep the package button in reach once the main one scrolls away --}}
@unless($canWatch)
    <div data-buybar class="buybar fixed inset-x-0 z-30 border-t border-white/[0.08] bg-ink-900/95 px-4 py-2.5 backdrop-blur-md md:hidden">
        <div class="flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold">{{ $movie->title }}</div>
                <div class="text-xs text-zinc-400">{{ $cheapestPackage ? 'Packages from '.$cheapestPackage->price : 'Included in every package' }}</div>
            </div>
            <a href="{{ route('subscriptions.index') }}" class="btn-primary rounded-full px-5">Get a package</a>
        </div>
    </div>
@endunless
@endsection
