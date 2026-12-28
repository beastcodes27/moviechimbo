@extends('layouts.admin')
@section('title', 'Order '.$order->reference)

@section('admin')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-zinc-400 hover:text-white">← Orders</a>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Order <span class="font-mono text-brand-300">{{ $order->reference }}</span></h1>
        <x-status-badge :status="$order->status" />
    </div>

    <dl class="card mt-6 grid gap-x-8 gap-y-3 p-5 text-sm sm:grid-cols-2">
        <div><dt class="text-zinc-500">Customer</dt><dd><a href="{{ route('admin.users.show', $order->user) }}" class="hover:text-brand-300">{{ $order->user->name }} · {{ $order->user->email }}</a></dd></div>
        <div><dt class="text-zinc-500">Placed</dt><dd>{{ $order->created_at->format('M j, Y H:i') }}</dd></div>
        <div><dt class="text-zinc-500">Gateway</dt><dd>{{ $order->payment_gateway ?? '—' }}</dd></div>
        <div><dt class="text-zinc-500">Payment reference</dt><dd class="font-mono">{{ $order->payment_reference ?? '—' }}</dd></div>
        <div><dt class="text-zinc-500">Paid at</dt><dd>{{ $order->paid_at?->format('M j, Y H:i') ?? '—' }}</dd></div>
        @if($order->subscription_days)
            <div>
                <dt class="text-zinc-500">Package</dt>
                <dd>
                    {{ $order->subscriptionPackage?->name ?? $order->items->first()?->title }}
                    @if($order->subscription)
                        <span class="text-zinc-500">· access ends {{ $order->subscription->ends_at->format('M j, Y H:i') }}</span>
                    @endif
                </dd>
            </div>
        @endif
    </dl>

    <div class="card mt-6 divide-y divide-white/5">
        @foreach($order->items as $item)
            <div class="flex justify-between p-4 text-sm"><span>{{ $item->title }}</span><span>{{ $item->price }}</span></div>
        @endforeach
        <div class="flex justify-between p-4 font-bold"><span>Total</span><span>{{ $order->total }}</span></div>
    </div>
@endsection
