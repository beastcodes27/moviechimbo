@extends('layouts.admin')
@section('title', $user->name)

@section('admin')
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.users.index') }}" class="text-sm text-zinc-400 hover:text-white">← Users</a>

    <div class="mt-3 flex flex-wrap items-center gap-4">
        <span class="grid size-14 place-items-center rounded-full bg-brand-gradient text-xl font-bold text-secondary">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <h1 class="flex flex-wrap items-center gap-2 text-2xl font-bold">
                {{ $user->name }}
                @if($user->is_admin)<span class="badge bg-brand-400/10 text-brand-300 ring-brand-400/30">Admin</span>@endif
            </h1>
            <a href="mailto:{{ $user->email }}" class="text-sm text-zinc-400 hover:text-brand-300">{{ $user->email }}</a>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([
            ['Total spent', \App\Support\Money::format($spentCents)],
            ['Paid orders', $paidOrders],
            ['Titles owned', $library->count()],
            ['Joined', $user->created_at->format('d M Y')],
        ] as [$label, $value])
            <div class="card p-4">
                <div class="text-xs text-zinc-400">{{ $label }}</div>
                <div class="mt-1 text-xl font-bold">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="card mt-4 grid gap-3 p-4 text-sm sm:grid-cols-2">
        <div><span class="text-zinc-500">Last seen:</span> {{ $user->last_seen_at ? $user->last_seen_at->format('d M Y, H:i').' ('.$user->last_seen_at->diffForHumans().')' : 'Never' }}</div>
        <div><span class="text-zinc-500">Last login:</span> {{ $user->last_login_at ? $user->last_login_at->format('d M Y, H:i').' ('.$user->last_login_at->diffForHumans().')' : 'Never' }}</div>
        <div class="sm:col-span-2">
            <span class="text-zinc-500">Package:</span>
            @if($subscription)
                <span class="text-secondary">{{ $subscription->package_name }}</span> · active until {{ $subscription->ends_at->format('d M Y, H:i') }}
            @else
                No active package
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card overflow-hidden">
            <h2 class="border-b border-white/5 px-4 py-3 font-semibold">Orders</h2>
            <div class="divide-y divide-white/5">
                @forelse($orders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 px-4 py-3 text-sm hover:bg-white/[0.03]">
                        <span class="min-w-0">
                            <span class="block font-mono">{{ $order->reference }}</span>
                            <span class="text-xs text-zinc-500">{{ $order->created_at->format('d M Y, H:i') }} · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }} · {{ $order->payment_gateway }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3">
                            <x-status-badge :status="$order->status" />
                            <span class="font-semibold">{{ $order->total }}</span>
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-8 text-center text-sm text-zinc-500">No orders yet.</p>
                @endforelse
            </div>
        </section>

        <section class="card overflow-hidden">
            <h2 class="border-b border-white/5 px-4 py-3 font-semibold">Library</h2>
            <div class="divide-y divide-white/5">
                @forelse($library as $movie)
                    <div class="flex items-center gap-3 px-4 py-2.5 text-sm">
                        <x-poster :movie="$movie" class="w-8 shrink-0 rounded [&_span]:hidden" />
                        <a href="{{ route('movies.show', $movie) }}" class="min-w-0 flex-1 truncate hover:text-brand-300">{{ $movie->title }}</a>
                        @if($movie->isSeries())<span class="badge bg-white/5 text-zinc-300 ring-white/15">Series</span>@endif
                        <span class="shrink-0 text-xs text-zinc-500">{{ $movie->pivot->created_at?->format('d M Y') }}</span>
                    </div>
                @empty
                    <p class="px-4 py-8 text-center text-sm text-zinc-500">Hasn't bought anything yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
