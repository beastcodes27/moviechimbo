@props(['movie'])
<a href="{{ route('movies.show', $movie) }}" class="group block">
    <x-poster :movie="$movie" class="ring-1 ring-white/[0.06]">
        @if($movie->isSeries())
            <span class="absolute top-2 right-2 rounded bg-secondary px-1.5 py-0.5 text-[10px] font-extrabold tracking-wider text-brand-500 uppercase">Series</span>
        @else
            <span class="absolute top-2 right-2 rounded bg-brand-gradient px-1.5 py-0.5 text-[10px] font-extrabold text-secondary">HD</span>
        @endif
        <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-ink-950/60 opacity-0 transition duration-300 group-hover:opacity-100">
            <span class="grid size-12 translate-y-2 place-items-center rounded-full bg-brand-gradient text-secondary shadow-xl transition duration-300 group-hover:translate-y-0">
                <svg class="ml-0.5 size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
            </span>
            <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-bold backdrop-blur">{{ $movie->price }}</span>
        </div>
    </x-poster>
    <div class="mt-2.5 px-0.5">
        @if($movie->rating)
            <div class="flex items-center gap-1 text-sm font-extrabold text-secondary">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>
                {{ number_format((float) $movie->rating, 1) }}
            </div>
        @endif
        <h3 class="truncate text-sm font-semibold text-zinc-100 group-hover:text-brand-300">{{ $movie->title }}</h3>
        <div class="flex items-center justify-between gap-2 text-xs text-zinc-500">
            <span class="truncate">{{ $movie->meta_line }}</span>
            <span class="shrink-0 font-semibold text-zinc-300">{{ $movie->price }}</span>
        </div>
    </div>
</a>
