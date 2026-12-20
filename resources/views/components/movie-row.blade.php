@props(['title', 'movies', 'href' => null, 'tabs' => null])
@if($movies->isNotEmpty())
<section class="mx-auto mt-12 max-w-[1440px] px-4 sm:px-8" data-row @if($tabs) data-tabs @endif>
    <div class="mb-4 flex items-center justify-between gap-4">
        <h2 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $title }}</h2>
        <div class="flex items-center gap-2">
            @if($href)
                <a href="{{ $href }}" class="flex items-center gap-0.5 text-sm font-medium text-zinc-400 hover:text-white">
                    More <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="m9 6 6 6-6 6"/></svg>
                </a>
            @endif
            <button type="button" data-row-prev class="hidden rounded-full bg-white/5 p-1.5 text-zinc-300 ring-1 ring-white/10 hover:bg-white/10 sm:block" aria-label="Scroll left">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m15 6-6 6 6 6"/></svg>
            </button>
            <button type="button" data-row-next class="hidden rounded-full bg-white/5 p-1.5 text-zinc-300 ring-1 ring-white/10 hover:bg-white/10 sm:block" aria-label="Scroll right">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m9 6 6 6-6 6"/></svg>
            </button>
        </div>
    </div>

    @if($tabs && $tabs->isNotEmpty())
        <div class="scrollbar-none -mx-4 mb-5 flex gap-2 overflow-x-auto px-4 sm:-mx-8 sm:px-8">
            <button type="button" data-tab="all" class="is-active shrink-0 rounded-full bg-white/[0.06] px-4 py-1.5 text-sm font-medium text-zinc-300 transition hover:text-white">All</button>
            @foreach($tabs as $genre)
                <button type="button" data-tab="{{ $genre->slug }}" class="shrink-0 rounded-full bg-white/[0.06] px-4 py-1.5 text-sm font-medium text-zinc-300 transition hover:text-white">{{ $genre->name }}</button>
            @endforeach
        </div>
    @endif

    <div data-row-track class="scrollbar-none -mx-4 flex snap-x scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 sm:-mx-8 sm:scroll-px-8 sm:px-8">
        @foreach($movies as $movie)
            <div class="w-36 shrink-0 snap-start sm:w-44 xl:w-48" data-genres="{{ $movie->relationLoaded('genres') ? $movie->genres->pluck('slug')->join(' ') : '' }}"><x-movie-card :movie="$movie" /></div>
        @endforeach
        <p data-tabs-empty class="hidden py-16 text-sm text-zinc-500">Nothing in this genre yet.</p>
    </div>
</section>
@endif
