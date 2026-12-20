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

    <div class="mx-auto grid max-w-[1440px] gap-10 px-4 py-12 sm:px-8 md:grid-cols-[300px_1fr] md:py-16">
        <x-poster :movie="$movie" class="w-56 shadow-2xl shadow-black/60 ring-1 ring-white/10 md:w-full" />

        <div>
            @unless($movie->is_published)
                <span class="badge mb-3 bg-yellow-500/10 text-yellow-300 ring-yellow-500/30">Unpublished: visible to admins only</span>
            @endunless
            <h1 class="text-4xl font-extrabold tracking-tight sm:text-6xl">{{ $movie->title }}</h1>
            @if($movie->tagline)<p class="mt-2 text-lg text-zinc-400 italic">{{ $movie->tagline }}</p>@endif

            <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
                @if($movie->rating)
                    <span class="flex items-center gap-1 text-lg font-extrabold text-secondary">★ {{ number_format((float) $movie->rating, 1) }}</span>
                @endif
                <span class="rounded bg-brand-gradient px-1.5 py-0.5 text-xs font-extrabold text-secondary">HD</span>
                <span class="text-zinc-300">{{ $movie->release_year }}</span>
                @if($movie->country)<span class="text-zinc-300">{{ $movie->country }}</span>@endif
                <span class="text-zinc-300">{{ $movie->runtime }}</span>
                <span class="rounded border border-white/20 px-1.5 text-xs text-zinc-300">{{ $movie->age_rating }}</span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($movie->genres as $genre)
                    <a href="{{ route('movies.index', ['genre' => $genre->slug]) }}" class="rounded-full bg-white/[0.06] px-3 py-1 text-sm text-zinc-300 ring-1 ring-white/10 hover:text-white">{{ $genre->name }}</a>
                @endforeach
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                @if($owned)
                    <a href="{{ route('library.watch', $movie) }}" class="btn-primary rounded-full px-7 py-3">
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Watch now
                    </a>
                    <span class="text-sm font-medium text-secondary">✓ In your library</span>
                @elseif($inCart)
                    <a href="{{ route('cart.index') }}" class="btn-primary rounded-full px-7 py-3">Go to checkout →</a>
                    <span class="text-sm text-zinc-400">In your cart</span>
                @else
                    <form method="POST" action="{{ route('cart.store', $movie) }}">
                        @csrf
                        <button class="btn-primary rounded-full px-7 py-3">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Buy · {{ $movie->price }}
                        </button>
                    </form>
                    @if($movie->trailer_embed_url)
                        <a href="#trailer" class="btn-ghost rounded-full px-6 py-3">Trailer</a>
                    @endif
                @endif
            </div>
            @unless($owned)
                <p class="mt-3 text-xs text-zinc-500">Buy once · HD stream & download · No expiry</p>
            @endunless

            <p class="mt-8 max-w-3xl leading-relaxed text-zinc-300">{{ $movie->synopsis }}</p>

            <dl class="mt-6 grid max-w-xl grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                @if($movie->director)<dt class="text-zinc-500">Director</dt><dd>{{ $movie->director }}</dd>@endif
                @if($movie->cast)<dt class="text-zinc-500">Cast</dt><dd>{{ $movie->cast }}</dd>@endif
            </dl>
        </div>
    </div>
</section>

@if($movie->trailer_embed_url)
    <section id="trailer" class="mx-auto mt-4 max-w-[1440px] scroll-mt-20 px-4 sm:px-8">
        <h2 class="mb-4 text-xl font-extrabold sm:text-2xl">Trailer</h2>
        <div class="aspect-video max-w-4xl overflow-hidden rounded-2xl ring-1 ring-white/10">
            <iframe src="{{ $movie->trailer_embed_url }}" class="size-full" title="{{ $movie->title }} trailer"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
        </div>
    </section>
@endif

<x-movie-row title="You May Also Like" :movies="$related" />
@endsection
