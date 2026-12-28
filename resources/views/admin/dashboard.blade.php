@extends('layouts.admin')
@section('title', 'Admin dashboard')

@section('admin')
    <h1 class="text-2xl font-bold">Dashboard</h1>

    <x-admin-balance :available="$availableCents" :collected="$collectedCents" :withdrawn="$withdrawnCents" manage class="mt-6" />

    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([
            ['Last 30 days', \App\Support\Money::format($revenue30Cents), null],
            ['Paid orders', number_format($ordersCount), route('admin.orders.index', ['status' => 'paid'])],
            ['Customers', number_format($customersCount), route('admin.users.index')],
            ['Active subscribers', number_format($activeSubscribers), route('admin.subscriptions.index', ['status' => 'active'])],
        ] as [$label, $value, $href])
            <{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif class="card block p-5 {{ $href ? 'transition hover:ring-white/20' : '' }}">
                <div class="text-sm text-zinc-400">{{ $label }} @if($href)<span class="text-zinc-600">→</span>@endif</div>
                <div class="mt-1 text-2xl font-bold">{{ $value }}</div>
            </{{ $href ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-semibold">Most watched</h2>
            @forelse($topMovies as $row)
                <div class="mt-3 flex justify-between gap-3 text-sm">
                    <span class="truncate">{{ $row->title }}</span>
                    <span class="shrink-0 text-zinc-400">{{ number_format($row->views_count) }} {{ Str::plural('view', $row->views_count) }}</span>
                </div>
            @empty
                <p class="mt-3 text-sm text-zinc-500">No views yet.</p>
            @endforelse
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Recent orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-zinc-400 hover:text-brand-300">All →</a>
            </div>
            @forelse($recentOrders as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="mt-3 flex items-center justify-between gap-3 text-sm hover:text-brand-300">
                    <span class="font-mono">{{ $order->reference }}</span>
                    <span class="truncate text-zinc-400">{{ $order->user->email }}</span>
                    <x-status-badge :status="$order->status" />
                    <span class="font-semibold">{{ $order->total }}</span>
                </a>
            @empty
                <p class="mt-3 text-sm text-zinc-500">No orders yet.</p>
            @endforelse
        </div>
    </div>

    <p class="mt-6 text-sm text-zinc-500">{{ $moviesCount }} movies in the catalog.</p>
@endsection
