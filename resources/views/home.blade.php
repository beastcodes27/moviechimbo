@extends('layouts.app')

@section('content')
    @if($slides->isNotEmpty())
        <section data-slider class="relative mx-auto max-w-[1440px] px-4 pt-4 sm:px-8">
            <div class="relative h-[460px] overflow-hidden rounded-2xl ring-1 ring-white/[0.06] sm:h-[520px]">
                @foreach($slides as $i => $movie)
                    <article data-slide class="absolute inset-0 {{ $i === 0 ? 'is-active' : '' }}">
                        {{-- Backdrop: blurred poster if there is one, otherwise the movie's colour gradient --}}
                        @if($movie->poster_url)
                            <img src="{{ $movie->poster_url }}" alt="" class="absolute inset-0 size-full scale-110 object-cover opacity-50 blur-2xl">
                        @endif
                        <div class="absolute inset-0"
                             style="background: radial-gradient(ellipse at 75% 35%, hsl({{ $movie->poster_hue }} 65% 30% / .9), transparent 60%), radial-gradient(ellipse at 15% 100%, hsl({{ ($movie->poster_hue + 50) % 360 }} 55% 18% / .9), transparent 55%), #0b0c10;"></div>
                        <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/70 to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-ink-950 to-transparent"></div>

                        <div class="relative flex h-full items-center gap-10 px-6 sm:px-12">
                            <div class="max-w-xl">
                                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                    <span class="rounded bg-brand-gradient px-2 py-0.5 text-secondary">HD</span>
                                    @if($movie->rating)
                                        <span class="flex items-center gap-1 text-secondary">★ {{ number_format((float) $movie->rating, 1) }}</span>
                                    @endif
                                    <span class="text-zinc-300">{{ $movie->release_year }}</span>
                                    <span class="text-zinc-600">|</span>
                                    <span class="text-zinc-300">{{ $movie->runtime }}</span>
                                    <span class="rounded border border-white/20 px-1.5 text-zinc-300">{{ $movie->age_rating }}</span>
                                </div>
                                <h1 class="mt-4 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-6xl">{{ $movie->title }}</h1>
                                <p class="mt-3 text-sm text-zinc-400">{{ $movie->genres->pluck('name')->join(' · ') }}@if($movie->country) · {{ $movie->country }}@endif</p>
                                <p class="mt-4 line-clamp-3 text-sm leading-relaxed text-zinc-300 sm:text-base">{{ $movie->synopsis }}</p>
                                <div class="mt-7 flex flex-wrap gap-3">
                                    <form method="POST" action="{{ route('cart.store', $movie) }}">
                                        @csrf
                                        <button class="btn-primary rounded-full px-6 py-3">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                            Buy · {{ $movie->price }}
                                        </button>
                                    </form>
                                    <a href="{{ route('movies.show', $movie) }}" class="btn-ghost rounded-full px-6 py-3">Details</a>
                                </div>
                            </div>
                            <x-poster :movie="$movie" class="ml-auto hidden w-56 shrink-0 shadow-2xl shadow-black/60 ring-1 ring-white/10 lg:block xl:w-64" />
                        </div>
                    </article>
                @endforeach

                @if($slides->count() > 1)
                    <div class="absolute bottom-6 left-6 z-10 flex items-center gap-2 sm:left-12">
                        @foreach($slides as $i => $movie)
                            <button type="button" data-slider-dot class="h-2 rounded-full transition-all {{ $i === 0 ? 'w-8 bg-secondary' : 'w-2 bg-white/30' }}" aria-label="Show {{ $movie->title }}"></button>
                        @endforeach
                    </div>
                    <div class="absolute right-6 bottom-6 z-10 flex gap-2">
                        <button type="button" data-slider-prev class="rounded-full bg-black/40 p-2.5 ring-1 ring-white/15 backdrop-blur hover:bg-black/60" aria-label="Previous">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m15 6-6 6 6 6"/></svg>
                        </button>
                        <button type="button" data-slider-next class="rounded-full bg-black/40 p-2.5 ring-1 ring-white/15 backdrop-blur hover:bg-black/60" aria-label="Next">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m9 6 6 6-6 6"/></svg>
                        </button>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <x-movie-row title="Trending Movies" :movies="$trending" :tabs="$trendingTabs" :href="route('ranking', ['tab' => 'bestsellers'])" />

    @if($categories->isNotEmpty())
        <section class="mx-auto mt-12 max-w-[1440px] px-4 sm:px-8">
            <h2 class="mb-4 text-xl font-extrabold tracking-tight sm:text-2xl">Popular Categories</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach($categories as $genre)
                    @php $hue = crc32($genre->name) % 360; @endphp
                    <a href="{{ route('movies.index', ['genre' => $genre->slug]) }}"
                       class="group relative flex h-24 items-end overflow-hidden rounded-xl p-4 ring-1 ring-white/[0.06] transition hover:-translate-y-0.5 hover:ring-white/20"
                       style="background: linear-gradient(135deg, hsl({{ $hue }} 60% 28%), hsl({{ ($hue + 40) % 360 }} 60% 12%));">
                        <span class="absolute -top-4 -right-2 text-7xl font-black text-white/[0.07] transition group-hover:scale-110">{{ mb_substr($genre->name, 0, 1) }}</span>
                        <div class="relative">
                            <div class="font-bold">{{ $genre->name }}</div>
                            <div class="text-xs text-white/60">{{ $genre->movies_count }} {{ Str::plural('movie', $genre->movies_count) }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-movie-row title="Recently Added" :movies="$recentlyAdded" :href="route('movies.index', ['sort' => 'newest'])" />
    <x-movie-row title="Top Rated" :movies="$topRated" :href="route('ranking')" />
@endsection
