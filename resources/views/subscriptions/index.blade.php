@extends('layouts.app')
@section('title', 'Packages')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="max-w-2xl">
        <p class="font-ticket text-xs tracking-[0.25em] text-brand-300 uppercase">MovieChimbo packages</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-5xl">Watch everything with one package</h1>
        <p class="mt-4 text-zinc-400">Choose a package for unlimited access to every published movie and series. No per-title charges.</p>
    </div>

    @if($subscription)
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 ring-1 ring-secondary/30">
            <div>
                <h2 class="font-semibold text-secondary">Your package is active</h2>
                <p class="mt-1 text-sm text-zinc-400">
                    {{ $subscription->package_name }} · active until {{ $subscription->ends_at->format('M j, Y g:i A') }}
                </p>
            </div>
            <a href="{{ route('library.index') }}" class="btn-primary">Start watching</a>
        </div>
    @endif

    @if($packages->isEmpty())
        <div class="card mt-8 p-12 text-center text-zinc-400">No packages are available right now. Check back soon.</div>
    @else
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($packages as $package)
                <article class="card flex flex-col p-6">
                    <h2 class="text-xl font-bold">{{ $package->name }}</h2>
                    <p class="mt-3 text-3xl font-extrabold">{{ $package->price }} <span class="text-sm font-normal text-zinc-400">/ {{ $package->duration }}</span></p>
                    @if($package->description)
                        <p class="mt-3 text-sm text-zinc-400">{{ $package->description }}</p>
                    @endif
                    <ul class="mt-5 space-y-2 text-sm text-zinc-300">
                        <li>✓ Every published movie and series</li>
                        <li>✓ HD streaming and downloads</li>
                        <li>✓ Instant access after payment</li>
                        <li>✓ Renewals add time from your current expiry</li>
                    </ul>
                    <a href="{{ route('subscriptions.checkout', $package) }}" class="btn-primary mt-6 w-full">
                        Choose {{ $package->name }}
                    </a>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
