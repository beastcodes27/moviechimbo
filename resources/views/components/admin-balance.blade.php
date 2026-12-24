{{-- Available balance (right now) next to everything ever collected. Amounts in minor units. --}}
@props(['available', 'collected', 'withdrawn', 'manage' => false])
<div {{ $attributes->merge(['class' => 'grid gap-4 sm:grid-cols-2']) }}>
    <div class="card relative overflow-hidden p-5 ring-brand-400/30">
        <div class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="relative flex items-start justify-between gap-3">
            <div>
                <div class="text-sm text-zinc-400">Available balance</div>
                <div class="mt-1 text-3xl font-bold {{ $available < 0 ? 'text-red-300' : 'text-white' }}">{{ \App\Support\Money::format($available) }}</div>
                <div class="mt-1 text-xs text-zinc-500">As of {{ now()->format('d M Y, H:i') }}</div>
            </div>
            @if($manage)
                <a href="{{ route('admin.withdrawals.index') }}" class="btn-ghost shrink-0 py-1.5 text-xs">Withdraw →</a>
            @endif
        </div>
    </div>
    <div class="card p-5">
        <div class="text-sm text-zinc-400">Total collected</div>
        <div class="mt-1 text-3xl font-bold">{{ \App\Support\Money::format($collected) }}</div>
        <div class="mt-1 text-xs text-zinc-500">All paid orders, all time · {{ \App\Support\Money::format($withdrawn) }} withdrawn</div>
    </div>
</div>
