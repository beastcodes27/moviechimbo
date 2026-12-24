@extends('layouts.admin')
@section('title', 'Balance & withdrawals')

@section('admin')
    <h1 class="text-2xl font-bold">Balance &amp; withdrawals</h1>
    <p class="mt-1 text-sm text-zinc-500">Record money you take out of the store's takings. The available balance is what's left.</p>

    <x-admin-balance :available="$availableCents" :collected="$collectedCents" :withdrawn="$withdrawnCents" class="mt-6" />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="card overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-white/5 text-left text-zinc-400">
                    <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Method / reference</th><th class="px-4 py-3">Recorded by</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($withdrawals as $w)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $w->withdrawn_at->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $w->amount }}</td>
                            <td class="px-4 py-3">
                                {{ $w->method ?: '—' }}@if($w->reference) · <span class="font-mono text-xs text-zinc-400">{{ $w->reference }}</span>@endif
                                @if($w->note)<div class="text-xs text-zinc-500">{{ $w->note }}</div>@endif
                            </td>
                            <td class="px-4 py-3 text-zinc-400">{{ $w->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.withdrawals.destroy', $w) }}" onsubmit="return confirm('Remove this withdrawal? The amount goes back into the available balance.')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-400 hover:underline">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">No withdrawals yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.withdrawals.store') }}" class="card space-y-4 self-start p-5">
            @csrf
            <h2 class="font-semibold">Record a withdrawal</h2>
            @if($errors->any())
                <div class="rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-300 ring-1 ring-red-500/20">{{ $errors->first() }}</div>
            @endif
            <div>
                <label class="label" for="amount">Amount ({{ config('shop.currency') }})</label>
                <input id="amount" name="amount" type="number" min="0" step="{{ \App\Support\Money::decimals() ? '0.01' : '1' }}" value="{{ old('amount') }}" class="input" required>
                <p class="mt-1 text-xs text-zinc-500">Up to {{ \App\Support\Money::format($availableCents) }}.</p>
            </div>
            <div>
                <label class="label" for="method">Method</label>
                <input id="method" name="method" value="{{ old('method') }}" class="input" list="methods" placeholder="M-Pesa, Bank transfer…">
                <datalist id="methods"><option>M-Pesa</option><option>Tigo Pesa</option><option>Airtel Money</option><option>Bank transfer</option><option>Cash</option></datalist>
            </div>
            <div>
                <label class="label" for="reference">Transaction reference <span class="font-normal text-zinc-500">(optional)</span></label>
                <input id="reference" name="reference" value="{{ old('reference') }}" class="input">
            </div>
            <div>
                <label class="label" for="note">Note <span class="font-normal text-zinc-500">(optional)</span></label>
                <input id="note" name="note" value="{{ old('note') }}" class="input">
            </div>
            <div>
                <label class="label" for="withdrawn_at">Date <span class="font-normal text-zinc-500">(defaults to now)</span></label>
                <input id="withdrawn_at" name="withdrawn_at" type="datetime-local" value="{{ old('withdrawn_at') }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="input">
            </div>
            <button class="btn-primary w-full" @disabled($availableCents <= 0)>Record withdrawal</button>
        </form>
    </div>

    <div class="mt-6">{{ $withdrawals->links() }}</div>
@endsection
