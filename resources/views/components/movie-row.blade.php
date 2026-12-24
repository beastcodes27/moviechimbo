@props(['title', 'movies', 'href' => null, 'tabs' => null, 'reel' => null])
@if($movies->isNotEmpty())
<section class="mx-auto mt-14 max-w-[1440px] sm:mt-20 px-4 sm:px-8" data-row @if($tabs) data-tabs @endif>
    <x-section-heading :title="$title" :reel="$reel" :href="$href">
        <div class="mb-1 hidden gap-1 sm:flex">
            <button type="button" data-row-prev class="border border-white/15 p-1.5 text-zinc-300 hover:border-brand-400 hover:text-white" aria-label="Scroll left">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m15 6-6 6 6 6"/></svg>
            </button>
            <button type="button" data-row-next class="border border-white/15 p-1.5 text-zinc-300 hover:border-brand-400 hover:text-white" aria-label="Scroll right">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" d="m9 6 6 6-6 6"/></svg>
            </button>
        </div>
    </x-section-heading>

    @if($tabs && $tabs->isNotEmpty())
        <div class="scrollbar-none -mx-4 mb-5 flex gap-2 overflow-x-auto px-4 sm:-mx-8 sm:px-8">
            <button type="button" data-tab="all" class="is-active shrink-0 border border-white/10 px-4 py-1.5 font-ticket text-[11px] tracking-[0.15em] text-zinc-400 uppercase transition hover:text-white">All</button>
            @foreach($tabs as $genre)
                <button type="button" data-tab="{{ $genre->slug }}" class="shrink-0 border border-white/10 px-4 py-1.5 font-ticket text-[11px] tracking-[0.15em] text-zinc-400 uppercase transition hover:text-white">{{ $genre->name }}</button>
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
