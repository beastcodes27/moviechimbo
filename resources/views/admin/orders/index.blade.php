@extends('layouts.admin')
@section('title', 'Orders')

@section('admin')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Orders</h1>
        <form class="flex gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Reference or email…" class="input py-2">
            <select name="status" class="input w-36 py-2" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['paid', 'pending', 'failed'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm [&_td]:whitespace-nowrap">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Items</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Total</th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($orders as $order)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-brand-300 hover:underline">{{ $order->reference }}</a></td>
                        <td class="px-4 py-3"><a href="{{ route('admin.users.show', $order->user) }}" class="hover:text-brand-300">{{ $order->user->email }}</a></td>
                        <td class="px-4 py-3 text-zinc-400">{{ $order->created_at->format('M j, Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $order->items_count }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$order->status" /></td>
                        <td class="px-4 py-3 text-right font-semibold">{{ $order->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
@endsection
