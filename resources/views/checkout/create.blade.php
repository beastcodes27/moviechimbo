@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<div class="mx-auto grid max-w-5xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1fr_340px]">
    <div>
        <h1 class="text-3xl font-bold tracking-tight">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="card mt-8 space-y-5 p-6">
            @csrf
            <h2 class="font-semibold">Payment details</h2>

            @error('payment')
                <div class="rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">{{ $message }}</div>
            @enderror

            @if($gateway->checkoutView())
                @include($gateway->checkoutView())
            @endif

            <button class="btn-primary w-full py-3">Pay {{ \App\Support\Money::format($totalCents) }}</button>
        </form>
    </div>

    <aside class="card h-fit p-6 md:mt-[4.5rem]">
        <h2 class="font-semibold">Order summary</h2>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach($movies as $movie)
                <li class="flex justify-between gap-4"><span class="truncate text-zinc-300">{{ $movie->title }}</span><span>{{ $movie->price }}</span></li>
            @endforeach
        </ul>
        <div class="mt-4 flex justify-between border-t border-white/10 pt-4 font-bold">
            <span>Total</span><span>{{ \App\Support\Money::format($totalCents) }}</span>
        </div>
    </aside>
</div>
@endsection
