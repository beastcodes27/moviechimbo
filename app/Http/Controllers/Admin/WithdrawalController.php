<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Support\Balance;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WithdrawalController extends Controller
{
    public function index()
    {
        return view('admin.withdrawals.index', [
            'collectedCents' => Balance::collectedCents(),
            'withdrawnCents' => Balance::withdrawnCents(),
            'availableCents' => Balance::availableCents(),
            'withdrawals' => Withdrawal::with('user')->latest('withdrawn_at')->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
            'withdrawn_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);
        $cents = Money::toCents($data['amount']);

        // Lock so two admins can't both withdraw the same money at once.
        return Cache::lock('withdrawals', 10)->block(5, function () use ($request, $data, $cents) {
            $available = Balance::availableCents();
            if ($cents > $available) {
                return back()->withInput()->withErrors(['amount' => 'That is more than the available balance ('.Money::format($available).').']);
            }

            Withdrawal::create([
                'user_id' => $request->user()->id,
                'amount_cents' => $cents,
                'currency' => config('shop.currency'),
                'method' => $data['method'] ?? null,
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'withdrawn_at' => $data['withdrawn_at'] ?? now(),
            ]);

            return back()->with('status', 'Withdrawal of '.Money::format($cents).' recorded.');
        });
    }

    /** For correcting a mistaken entry: the money goes back into the available balance. */
    public function destroy(Withdrawal $withdrawal)
    {
        $withdrawal->delete();

        return back()->with('status', "Withdrawal of {$withdrawal->amount} removed.");
    }
}
