@extends('layouts.app')
@section('title', 'Movies')

@section('content')
@php
    $current = $genres->firstWhere('slug', request('genre'));
    $sorts = ['' => 'Latest releases', 'newest' => 'Recently added', 'rating' => 'Top rated', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'];
@endphp
<div class="mx-auto max-w-[1440px] px-4 py-10 sm:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $current?->name ?? (request('q') ? 'Search results' : (request('type') === 'series' ? 'Series' : (request('type') === 'movie' ? 'Movies' : 'Movies & Series'))) }}</h1>
            <p class="mt-1 text-sm text-zinc-500">{{ $movies->total() }} {{ Str::plural('title', $movies->total()) }}@if(request('q')) for “{{ request('q') }}”@endif</p>
        </div>
        <form class="flex gap-2">
            @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
            @if(request('genre'))<input type="hidden" name="genre" value="{{ request('genre') }}">@endif
            @if(request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
            <select name="sort" class="input w-48 rounded-full" onchange="this.form.submit()" aria-label="Sort">
                @foreach($sorts as $value => $label)
                    <option value="{{ $value }}" @selected(request('sort', '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn-ghost">Sort</button></noscript>
        </form>
    </div>

    <div class="mt-6 inline-flex rounded-full bg-white/[0.06] p-1 text-sm font-semibold">
        @foreach(['' => 'All', 'movie' => 'Movies', 'series' => 'Series'] as $value => $label)
            <a href="{{ route('movies.index', array_filter(array_merge(request()->except('page', 'type'), ['type' => $value]))) }}"
               class="rounded-full px-4 py-1.5 transition {{ request('type', '') === $value ? 'bg-white/10 text-white' : 'text-zinc-400 hover:text-white' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="scrollbar-none -mx-4 mt-4 flex gap-2 overflow-x-auto px-4 sm:-mx-8 sm:px-8">
        <a href="{{ route('movies.index', request()->except('genre', 'page')) }}"
           class="shrink-0 rounded-full px-4 py-1.5 text-sm font-medium transition {{ ! $current ? 'bg-secondary text-brand-500' : 'bg-white/[0.06] text-zinc-300 hover:text-white' }}">All</a>
        @foreach($genres as $genre)
            <a href="{{ route('movies.index', array_merge(request()->except('page'), ['genre' => $genre->slug])) }}"
               class="shrink-0 rounded-full px-4 py-1.5 text-sm font-medium transition {{ $current?->is($genre) ? 'bg-secondary text-brand-500' : 'bg-white/[0.06] text-zinc-300 hover:text-white' }}">{{ $genre->name }}</a>
        @endforeach
    </div>

    @if($movies->isEmpty())
        <div class="card mt-10 p-12 text-center text-zinc-500">
            No movies found. <a href="{{ route('movies.index') }}" class="text-brand-300 hover:underline">Clear filters</a>
        </div>
    @else
        <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-7 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-7">
            @foreach($movies as $movie)
                <x-movie-card :movie="$movie" />
            @endforeach
        </div>
        <div class="mt-10">{{ $movies->links() }}</div>
    @endif
</div>
@endsection
