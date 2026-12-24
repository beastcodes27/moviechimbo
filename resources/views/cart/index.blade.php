@extends('layouts.app')
@section('title', 'Your cart')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-bold tracking-tight">Your cart</h1>

    @if($movies->isEmpty())
        <div class="card mt-8 p-12 text-center">
            <p class="text-zinc-400">Your cart is empty.</p>
            <a href="{{ route('movies.index') }}" class="btn-primary mt-6">Browse movies</a>
        </div>
    @else
        <div class="card mt-8 divide-y divide-white/5">
            @foreach($movies as $movie)
                <div class="flex items-center gap-3 p-3 sm:gap-4 sm:p-4">
                    <x-poster :movie="$movie" class="w-14 shrink-0 rounded-md [&_span]:hidden" />
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('movies.show', $movie) }}" class="font-semibold hover:text-brand-300">{{ $movie->title }}</a>
                        <p class="text-sm text-zinc-400">{{ $movie->release_year }} · {{ $movie->length_label }}</p>
                    </div>
                    <span class="font-semibold">{{ $movie->price }}</span>
                    <form method="POST" action="{{ route('cart.destroy', $movie) }}">
                        @csrf @method('DELETE')
                        <button class="rounded-md p-2 text-zinc-500 hover:bg-white/5 hover:text-red-300" aria-label="Remove {{ $movie->title }}">✕</button>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex flex-col items-stretch gap-4 sm:items-end">
            <div class="text-right text-lg">Total: <span class="font-bold">{{ \App\Support\Money::format($totalCents) }}</span></div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <a href="{{ route('movies.index') }}" class="btn-ghost">Keep shopping</a>
                <a href="{{ route('checkout.create') }}" class="btn-primary px-6 py-3 sm:py-2.5">Checkout →</a>
            </div>
            @guest<p class="text-sm text-zinc-500">You'll be asked to log in or create an account.</p>@endguest
        </div>
    @endif
</div>
@endsection
