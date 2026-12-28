@extends('layouts.app')
@section('title', 'My library')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-bold tracking-tight">My library</h1>
    <p class="mt-1 text-sm text-zinc-400">
        @if(auth()->user()->is_admin)
            Admin access: every movie in the catalogue, including drafts.
        @elseif($subscription)
            {{ $subscription->package_name }} active until {{ $subscription->ends_at->format('M j, Y g:i A') }}. Every published movie and series is included.
        @else
            You need an active package to watch. Every package includes the whole catalogue.
        @endif
    </p>
    @if($subscription && ! auth()->user()->is_admin)
        <a href="{{ route('subscriptions.index') }}" class="mt-2 inline-block text-sm text-brand-300 hover:underline">Extend or change package →</a>
    @endif

    @if($movies->isEmpty())
        <div class="card mt-8 p-12 text-center">
            @if($subscription || auth()->user()->is_admin)
                <p class="text-zinc-400">No published titles are available yet.</p>
                <a href="{{ route('movies.index') }}" class="btn-primary mt-6">Browse the catalogue</a>
            @else
                <p class="text-zinc-400">You don't have an active package.</p>
                <a href="{{ route('subscriptions.index') }}" class="btn-primary mt-6">Choose a package</a>
            @endif
        </div>
    @else
        <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
            @foreach($movies as $movie)
                <div>
                    <a href="{{ route('library.watch', $movie) }}" class="group relative block">
                        <x-poster :movie="$movie" class="ring-1 ring-white/5 transition group-hover:ring-brand-400/60" />
                        <span class="absolute inset-0 grid place-items-center rounded-xl bg-black/50 opacity-0 transition group-hover:opacity-100">
                            <span class="grid size-14 place-items-center rounded-full bg-brand-gradient text-xl text-secondary"><svg class="ml-1 size-6" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
                        </span>
                    </a>
                    <h3 class="mt-3 truncate text-sm font-semibold">{{ $movie->title }}</h3>
                    <p class="text-xs text-zinc-500">
                        {{ $subscription ? 'Included in your package' : 'Admin access' }}
                    </p>
                </div>
            @endforeach
        </div>
        <div class="mt-10">{{ $movies->links() }}</div>
    @endif
</div>
@endsection
