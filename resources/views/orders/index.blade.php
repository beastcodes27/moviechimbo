@extends('layouts.app')
@section('title', 'Your orders')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-bold tracking-tight">Your orders</h1>

    @if($orders->isEmpty())
        <div class="card mt-8 p-12 text-center text-zinc-400">No orders yet.</div>
    @else
        <div class="card mt-8 overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm [&_td]:whitespace-nowrap">
                <thead class="bg-white/5 text-left text-zinc-400">
                    <tr><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Items</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Total</th></tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($orders as $order)
                        <tr class="hover:bg-white/[0.02]">
                            <td class="px-4 py-3"><a href="{{ route('orders.show', $order) }}" class="font-mono text-brand-300 hover:underline">{{ $order->reference }}</a></td>
                            <td class="px-4 py-3 text-zinc-400">{{ $order->created_at->format('M j, Y') }}</td>
                            <td class="px-4 py-3">
                                @if($order->subscription_days)
                                    <span class="badge bg-brand-400/10 text-brand-300 ring-brand-400/30">Package</span>
                                    <span class="ml-1">{{ $order->subscriptionPackage?->name ?? $order->items->first()?->title }}</span>
                                @else
                                    {{ $order->items_count }}
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-status-badge :status="$order->status" /></td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $order->total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
