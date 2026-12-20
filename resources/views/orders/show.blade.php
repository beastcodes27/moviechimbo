@extends('layouts.app')
@section('title', 'Order '.$order->reference)

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <a href="{{ route('orders.index') }}" class="text-sm text-zinc-400 hover:text-white">← All orders</a>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Order <span class="font-mono text-brand-300">{{ $order->reference }}</span></h1>
            <p class="text-sm text-zinc-400">Placed {{ $order->created_at->format('M j, Y \a\t g:i A') }}</p>
        </div>
        <x-status-badge :status="$order->status" />
    </div>

    <div class="card mt-8 divide-y divide-white/5">
        @foreach($order->items as $item)
            <div class="flex items-center justify-between gap-4 p-4">
                <span class="font-medium">{{ $item->title }}</span>
                <div class="flex items-center gap-4">
                    <span class="text-zinc-300">{{ $item->price }}</span>
                    @if($order->isPaid() && $item->movie)
                        <a href="{{ route('library.watch', $item->movie) }}" class="btn-primary py-1.5"><svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Watch</a>
                    @endif
                </div>
            </div>
        @endforeach
        <div class="flex justify-between p-4 font-bold"><span>Total</span><span>{{ $order->total }}</span></div>
    </div>

    @if($order->paid_at)
        <p class="mt-4 text-sm text-zinc-500">Paid {{ $order->paid_at->format('M j, Y g:i A') }} via {{ $order->payment_gateway }} · ref {{ $order->payment_reference }}</p>
    @endif
</div>
@endsection
