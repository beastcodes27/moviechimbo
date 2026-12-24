@php $method = old('method', 'mobile_money'); @endphp
@if($gateway->cardEnabled())
    <fieldset>
        <legend class="label">Pay with</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach(['mobile_money' => ['Mobile money', 'M-Pesa · Tigo · Airtel · Halopesa'], 'card' => ['Card', 'Visa · Mastercard']] as $value => [$title, $sub])
                <label class="cursor-pointer">
                    <input type="radio" name="method" value="{{ $value }}" class="peer sr-only" @checked($method === $value)>
                    <span class="block rounded-lg px-3 py-3 ring-1 ring-white/10 peer-checked:bg-brand-400/10 peer-checked:ring-2 peer-checked:ring-brand-400 peer-focus-visible:ring-2">
                        <span class="block text-sm font-semibold">{{ $title }}</span>
                        <span class="block text-xs text-zinc-500">{{ $sub }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endif
<div>
    <label class="label" for="phone">Mobile number</label>
    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="07XX XXX XXX" class="input" required>
    @error('phone')<p class="mt-1 text-sm text-red-400">Enter a Tanzanian mobile number, e.g. 0712 345 678.</p>@enderror
    <p class="mt-1.5 text-xs text-zinc-500">For mobile money you'll get a prompt on this phone. Enter your PIN to approve.</p>
</div>
