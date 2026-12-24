@extends('layouts.app')
@section('title', 'Ranking')

@section('content')
<div class="mx-auto max-w-[1440px] px-4 py-10 sm:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight">Ranking</h1>
    <div class="mt-5 flex gap-2">
        @foreach(['rated' => 'Top Rated', 'bestsellers' => 'Best Sellers'] as $key => $label)
            <a href="{{ route('ranking', $key === 'rated' ? [] : ['tab' => $key]) }}"
               class="rounded-full px-5 py-2 text-sm font-semibold transition {{ $tab === $key ? 'bg-secondary text-brand-500' : 'bg-white/[0.06] text-zinc-300 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($movies->isEmpty())
        <div class="card mt-8 p-12 text-center text-zinc-500">Nothing ranked yet.</div>
    @else
        <ol class="mt-6 grid grid-cols-1 gap-3 sm:mt-8 lg:grid-cols-2">
            @foreach($movies as $i => $movie)
                <li>
                    <a href="{{ route('movies.show', $movie) }}" class="group card flex items-center gap-3 p-3 transition hover:bg-ink-800 sm:gap-4 sm:pr-5">
                        <span class="w-7 shrink-0 text-center text-2xl font-black italic sm:w-10 sm:text-3xl {{ $i < 3 ? 'text-brand-gradient' : 'text-zinc-700' }}">{{ $i + 1 }}</span>
                        <x-poster :movie="$movie" class="w-12 shrink-0 rounded-md sm:w-16 [&_span]:hidden" />
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-bold group-hover:text-brand-300">{{ $movie->title }}</h2>
                            <p class="truncate text-xs text-zinc-500">{{ $movie->meta_line }} · {{ $movie->length_label }}</p>
                            <p class="mt-1 text-xs text-zinc-400">
                                @if($tab === 'bestsellers'){{ $movie->buyers_count }} {{ Str::plural('sale', $movie->buyers_count) }} · @endif
                                <span class="font-semibold text-zinc-200">{{ $movie->price }}</span>
                            </p>
                        </div>
                        @if($movie->rating)
                            <span class="shrink-0 text-base font-extrabold text-secondary sm:text-lg">★ {{ number_format((float) $movie->rating, 1) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</div>
@endsection
