@extends('layouts.app')

@section('content')
    @if($slides->isNotEmpty())
        {{-- Box office hero: one film at a time, chosen from a numbered programme list --}}
        <section data-slider class="grain relative overflow-hidden border-b border-white/[0.06]">
            <div class="relative mx-auto max-w-[1440px] px-4 sm:px-8">
                <div class="relative grid lg:min-h-[600px]">
                    @foreach($slides as $i => $movie)
                        <article data-slide class="relative col-start-1 row-start-1 {{ $i === 0 ? 'is-active' : '' }}">
                            {{-- Glow in the film's own colour --}}
                            <div class="pointer-events-none absolute top-1/2 right-0 size-[360px] -translate-y-1/2 translate-x-1/3 rounded-full opacity-40 blur-3xl sm:size-[620px] sm:translate-x-1/4"
                                 style="background: radial-gradient(circle, hsl({{ $movie->poster_hue }} 70% 35%), transparent 65%);"></div>

                            <div class="relative grid h-full items-center gap-10 pt-8 pb-8 sm:py-12 lg:grid-cols-[1.25fr_1fr]">
                                <div class="max-w-2xl">
                                    <div class="flex items-center gap-3 font-ticket text-[11px] tracking-[0.25em] text-brand-300 uppercase">
                                        <span class="h-px w-10 bg-brand-300/60"></span>
                                        Now showing · No. {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                                    </div>

                                    <h1 class="slide-title mt-4 font-display text-[clamp(2.75rem,13vw,4rem)] leading-[0.92] tracking-normal break-words uppercase sm:tracking-tight sm:mt-5 sm:text-8xl xl:text-[9rem]">{{ $movie->title }}</h1>

                                    <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-1.5 font-ticket text-[11px] tracking-wider text-zinc-400 uppercase sm:mt-6 sm:gap-x-4 sm:text-xs">
                                        @if($movie->rating)
                                            <span class="text-secondary">★ {{ number_format((float) $movie->rating, 1) }}</span>
                                        @endif
                                        <span>{{ $movie->release_year }}</span>
                                        <span>{{ $movie->length_label }}</span>
                                        <span class="border border-white/25 px-1.5">{{ $movie->age_rating }}</span>
                                        <span class="text-zinc-500">{{ $movie->genres->pluck('name')->join(' / ') }}</span>
                                    </div>

                                    <p class="mt-4 line-clamp-2 max-w-xl text-sm leading-relaxed text-zinc-300 sm:mt-5 sm:line-clamp-3 sm:text-base">{{ $movie->synopsis }}</p>

                                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3 sm:mt-8">
                                        {{-- Ticket-stub button (full width on phones): watch with a package, or get one --}}
                                        <a href="{{ $subscription || auth()->user()?->is_admin ? route('library.watch', $movie) : route('subscriptions.index') }}" class="ticket group w-full sm:w-auto">
                                            <span class="ticket-main">
                                                <span class="block font-ticket text-[10px] tracking-[0.3em] text-secondary/70 uppercase">{{ $subscription ? 'Admit one · Package active' : 'Admit one · Any package' }}</span>
                                                <span class="mt-0.5 block font-display text-2xl tracking-wide uppercase">{{ $subscription || auth()->user()?->is_admin ? 'Watch now' : ($packages->isNotEmpty() ? 'From '.$packages->first()->price : 'Get a package') }}</span>
                                            </span>
                                            <span class="ticket-stub">
                                                <svg class="size-5 transition group-hover:scale-110" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                            </span>
                                        </a>
                                        @if($movie->has_trailer)
                                            <a href="{{ route('movies.show', $movie) }}#trailer" class="flex items-center gap-2 border border-white/20 px-4 py-3 font-ticket text-xs tracking-[0.2em] text-zinc-200 uppercase hover:border-brand-300 hover:text-white">
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Trailer
                                            </a>
                                        @endif
                                        <a href="{{ route('movies.show', $movie) }}" class="group flex items-center gap-2 font-ticket text-xs tracking-[0.2em] text-zinc-300 uppercase hover:text-white">
                                            Read the details
                                            <span class="transition group-hover:translate-x-1">→</span>
                                        </a>
                                    </div>
                                </div>

                                {{-- Poster pinned to the wall --}}
                                <div class="relative hidden justify-self-center lg:block">
                                    <div class="absolute inset-0 translate-x-6 translate-y-3 rotate-6 rounded-sm opacity-50"
                                         style="background: linear-gradient(165deg, hsl({{ ($movie->poster_hue + 50) % 360 }} 50% 25%), hsl({{ $movie->poster_hue }} 50% 10%));"></div>
                                    <div class="slide-poster relative -rotate-3">
                                        <span class="tape"></span>
                                        <x-poster :movie="$movie" class="w-64 rounded-sm shadow-2xl shadow-black/70 ring-1 ring-white/10 xl:w-72" />
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Programme: numbered list that doubles as the slide picker --}}
                @if($slides->count() > 1)
                    <div class="relative z-10 flex items-stretch border-t border-white/[0.08]">
                        <ol data-programme class="scrollbar-none flex flex-1 snap-x overflow-x-auto">
                            @foreach($slides as $i => $movie)
                                <li class="min-w-36 flex-1 sm:min-w-40">
                                    <button type="button" data-slider-dot class="programme-item {{ $i === 0 ? 'is-active' : '' }}" aria-label="Show {{ $movie->title }}">
                                        <span class="programme-bar"></span>
                                        <span class="font-ticket text-[10px] tracking-[0.25em] text-zinc-500">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="programme-name block truncate text-left text-sm font-semibold">{{ $movie->title }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ol>
                        <div class="hidden items-center gap-1 border-l border-white/[0.08] pl-4 sm:flex">
                            <button type="button" data-slider-prev class="p-2 text-zinc-400 hover:text-white" aria-label="Previous">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="m15 6-6 6 6 6"/></svg>
                            </button>
                            <button type="button" data-slider-next class="p-2 text-zinc-400 hover:text-white" aria-label="Next">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="m9 6 6 6-6 6"/></svg>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Scrolling title ticker --}}
    @php $ticker = $trending->take(10); @endphp
    @if($ticker->isNotEmpty())
        <div class="relative z-10 -mt-px -rotate-1 overflow-hidden bg-brand-gradient py-3 shadow-xl shadow-brand-500/20" aria-hidden="true">
            <div class="marquee flex w-max">
                @foreach([0, 1] as $copy)
                    <div class="flex shrink-0 items-center">
                        @foreach($ticker as $movie)
                            <span class="px-6 font-display text-xl tracking-wider text-secondary uppercase sm:text-2xl">{{ $movie->title }}</span>
                            <span class="text-secondary/50">✦</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <x-movie-row reel="01" title="Trending Now" :movies="$trending" :tabs="$trendingTabs" :href="route('ranking', ['tab' => 'bestsellers'])" />

    {{-- Genres as a wall of big type --}}
    @if($categories->isNotEmpty())
        <section class="mx-auto mt-14 max-w-[1440px] px-4 sm:mt-20 sm:px-8">
            <x-section-heading reel="02" title="Pick a Mood" />
            <div class="flex flex-wrap items-baseline gap-x-5 gap-y-1 sm:gap-x-8 sm:gap-y-2">
                @foreach($categories as $genre)
                    <a href="{{ route('movies.index', ['genre' => $genre->slug]) }}" class="genre-word group">
                        <span>{{ $genre->name }}</span><sup class="ml-1 font-ticket text-xs font-normal tracking-normal text-zinc-500 group-hover:text-brand-300">{{ $genre->movies_count }}</sup>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <x-movie-row reel="03" title="Fresh Arrivals" :movies="$recentlyAdded" :href="route('movies.index', ['sort' => 'newest'])" />

    {{-- Top rated as a chart: #1 featured, the rest as ranked lines --}}
    @if($topRated->isNotEmpty())
        @php $chart = $topRated->take(6); $first = $chart->first(); @endphp
        <section class="mx-auto mt-14 max-w-[1440px] px-4 sm:mt-20 sm:px-8">
            <x-section-heading reel="04" title="The Critics' Chart" :href="route('ranking')" />
            <div class="grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <a href="{{ route('movies.show', $first) }}" class="group relative flex gap-4 overflow-hidden rounded-sm bg-ink-900 p-4 ring-1 sm:gap-6 sm:p-6 ring-white/[0.06] hover:ring-brand-400/40">
                    <span class="pointer-events-none absolute -right-2 -bottom-12 font-display text-[16rem] leading-none text-white/[0.04]">1</span>
                    <x-poster :movie="$first" class="w-28 shrink-0 rounded-sm sm:w-40" />
                    <div class="relative flex flex-col justify-center">
                        <span class="font-ticket text-[10px] tracking-[0.3em] text-brand-300 uppercase">No. 1 this week</span>
                        <h3 class="mt-2 font-display text-2xl leading-none uppercase group-hover:text-brand-300 sm:text-4xl">{{ $first->title }}</h3>
                        <p class="mt-2 text-xs text-zinc-500">{{ $first->meta_line }}</p>
                        <div class="mt-4 flex items-center gap-4">
                            <span class="font-display text-2xl text-secondary sm:text-3xl">★ {{ number_format((float) $first->rating, 1) }}</span>
                            <span class="font-ticket text-xs text-zinc-300">{{ $first->length_label }}</span>
                        </div>
                    </div>
                </a>
                <ol class="divide-y divide-white/[0.06] border-y border-white/[0.06]">
                    @foreach($chart->skip(1) as $movie)
                        <li>
                            <a href="{{ route('movies.show', $movie) }}" class="group flex items-center gap-3 py-3 sm:gap-5 sm:py-3.5">
                                <span class="w-7 font-display text-2xl sm:w-10 sm:text-3xl text-zinc-700 group-hover:text-brand-400">{{ $loop->iteration + 1 }}</span>
                                <x-poster :movie="$movie" class="w-10 shrink-0 rounded-sm [&_span]:hidden" />
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-semibold group-hover:text-brand-300">{{ $movie->title }}</div>
                                    <div class="truncate text-xs text-zinc-500">{{ $movie->meta_line }}</div>
                                </div>
                                <span class="font-ticket text-sm text-secondary">★ {{ number_format((float) $movie->rating, 1) }}</span>
                                <span class="hidden w-28 text-right font-ticket text-xs text-zinc-400 sm:block">{{ $movie->length_label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if($packages->isNotEmpty())
        <section class="mx-auto mt-14 max-w-[1440px] px-4 sm:mt-20 sm:px-8">
            <x-section-heading reel="05" title="Unlimited Access" :href="route('subscriptions.index')" />

            @if($subscription)
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-secondary/10 px-4 py-3 text-sm text-secondary ring-1 ring-secondary/20">
                    <span>{{ $subscription->package_name }} is active until {{ $subscription->ends_at->format('M j, Y') }}.</span>
                    <a href="{{ route('library.index') }}" class="font-semibold hover:underline">Watch now →</a>
                </div>
            @endif

            <div class="grid gap-5 md:grid-cols-3">
                @foreach($packages as $package)
                    <article class="card flex flex-col p-6">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-lg font-bold">{{ $package->name }}</h3>
                            <span class="badge bg-brand-400/10 text-brand-300 ring-brand-400/30">{{ $package->duration }}</span>
                        </div>
                        <p class="mt-3 text-2xl font-extrabold">{{ $package->price }}</p>
                        <p class="mt-2 line-clamp-2 text-sm text-zinc-400">{{ $package->description ?: 'Every published movie and series, with HD streaming and downloads.' }}</p>
                        <a href="{{ route('subscriptions.checkout', $package) }}" class="btn-primary mt-5 w-full">Choose {{ $package->name }}</a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
