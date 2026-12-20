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

            @if($gateway === 'demo')
                <div class="rounded-lg bg-brand-400/10 px-4 py-3 text-sm text-brand-300 ring-1 ring-brand-400/20">
                    <strong>Demo mode:</strong> no real money is charged. Any card number works;
                    use one ending in <code>0002</code> to simulate a decline. Don't enter a real card.
                </div>
                <div>
                    <label class="label" for="card_name">Name on card</label>
                    <input id="card_name" name="card_name" value="{{ old('card_name', auth()->user()->name) }}" class="input" required>
                    @error('card_name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="card_number">Card number</label>
                    <input id="card_number" name="card_number" inputmode="numeric" placeholder="4242 4242 4242 4242" class="input" required>
                    @error('card_number')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
                </div>
            @else
                <p class="text-sm text-zinc-400">You'll be taken to our secure payment partner to finish.</p>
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
