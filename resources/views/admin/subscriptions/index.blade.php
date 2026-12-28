@extends('layouts.admin')
@section('title', 'Subscriptions')

@section('admin')
    @php $status = request('status'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Subscriptions</h1>
            <p class="mt-1 text-sm text-zinc-500">{{ number_format($counts['active']) }} active · {{ number_format($counts['expired']) }} expired · {{ number_format($counts['all']) }} total</p>
        </div>
        <form class="flex w-full flex-wrap gap-2 sm:w-auto">
            @if(request('package'))
                <input type="hidden" name="package" value="{{ request('package') }}">
            @endif
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Customer, email or package…" class="input min-w-0 flex-1 py-2 sm:w-64">
            <select name="status" class="input w-auto py-2" onchange="this.form.submit()" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="expired" @selected($status === 'expired')>Expired</option>
            </select>
        </form>
    </div>

    @if($selectedPackage)
        <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-zinc-400">
            Showing package: <span class="font-semibold text-white">{{ $selectedPackage->name }}</span>
            <a href="{{ route('admin.subscriptions.index', array_filter(['status' => $status, 'q' => request('q')])) }}" class="text-brand-300 hover:underline">Clear filter</a>
        </div>
    @endif

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm [&_td]:whitespace-nowrap">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Package</th><th class="px-4 py-3">Started</th><th class="px-4 py-3">Ends</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Order</th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($subscriptions as $subscription)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.users.show', $subscription->user) }}" class="hover:text-brand-300">{{ $subscription->user->name }}</a>
                            <div class="text-xs text-zinc-500">{{ $subscription->user->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            {{ $subscription->package_name }}
                            @if($subscription->package)
                                <div class="text-xs text-zinc-500">{{ $subscription->package->name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-zinc-400">{{ $subscription->starts_at->format('M j, Y H:i') }}</td>
                        <td class="px-4 py-3 text-zinc-400">{{ $subscription->ends_at->format('M j, Y H:i') }}</td>
                        <td class="px-4 py-3">
                            @if($subscription->is_active)
                                <span class="badge bg-emerald-500/10 text-emerald-300 ring-emerald-500/30">Active</span>
                            @else
                                <span class="badge bg-zinc-500/10 text-zinc-400 ring-zinc-500/30">Expired</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($subscription->order)
                                <a href="{{ route('admin.orders.show', $subscription->order) }}" class="font-mono text-brand-300 hover:underline">{{ $subscription->order->reference }}</a>
                            @else
                                <span class="text-zinc-600">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No subscriptions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $subscriptions->links() }}</div>
@endsection
