@extends('layouts.app')
@section('title', 'Order '.$order->reference)

@section('content')
@php
    $retryUrl = $order->subscription_days
        ? ($order->subscriptionPackage ? route('subscriptions.checkout', $order->subscriptionPackage) : route('subscriptions.index'))
        : route('checkout.create');
@endphp
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <a href="{{ route('orders.index') }}" class="text-sm text-zinc-400 hover:text-white">← All orders</a>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Order <span class="font-mono text-brand-300">{{ $order->reference }}</span></h1>
            <p class="text-sm text-zinc-400">Placed {{ $order->created_at->format('M j, Y \a\t g:i A') }}</p>
        </div>
        <x-status-badge :status="$order->status" />
    </div>

    @if($order->isPending())
        {{-- Waiting for the customer to approve on their phone (or finish on the card page) --}}
        <div data-payment-poll="{{ route('orders.status', $order) }}" class="card mt-6 flex items-start gap-4 p-5 ring-1 ring-brand-400/30">
            <span class="relative mt-1 flex size-3 shrink-0">
                <span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-300 opacity-75"></span>
                <span class="relative inline-flex size-3 rounded-full bg-brand-300"></span>
            </span>
            <div>
                <h2 class="font-semibold">Waiting for your payment…</h2>
                <p class="mt-1 text-sm text-zinc-300">{{ session('payment_message') ?? ($order->subscription_days ? 'Approve the payment on your phone by entering your mobile money PIN. Your package starts as soon as payment is confirmed.' : 'Approve the payment on your phone by entering your mobile money PIN. This page updates by itself.') }}</p>
                <p class="mt-3 text-xs text-zinc-500">Didn't get a prompt? <a href="{{ $retryUrl }}" class="text-brand-300 hover:underline">Try again</a>. {{ $order->subscription_days ? 'Your existing access stays active until payment is confirmed.' : 'Your movies stay in your cart until payment goes through.' }}</p>
            </div>
        </div>
    @elseif($order->status === \App\Models\Order::FAILED)
        <div class="card mt-6 p-5 ring-1 ring-red-500/30">
            <h2 class="font-semibold text-red-300">Payment didn't go through</h2>
            <p class="mt-1 text-sm text-zinc-400">No money was taken for this order. <a href="{{ $retryUrl }}" class="text-brand-300 hover:underline">Try again</a>.</p>
        </div>
    @endif

    @if($order->isPaid() && $order->subscription_days)
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5 ring-1 ring-secondary/30">
            <div>
                <h2 class="font-semibold text-secondary">Your subscription is active</h2>
                <p class="mt-1 text-sm text-zinc-400">
                    {{ $order->subscription?->package_name ?? $order->items->first()?->title }}
                    @if($order->subscription?->ends_at)
                        · active until {{ $order->subscription->ends_at->format('M j, Y g:i A') }}
                    @else
                        · active now
                    @endif
                </p>
            </div>
            <a href="{{ route('library.index') }}" class="btn-primary">Start watching</a>
        </div>
    @endif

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
