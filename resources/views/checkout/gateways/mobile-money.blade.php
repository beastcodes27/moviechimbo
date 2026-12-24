{{-- Phone number + payment method, shared by mobile money gateways (SonicPesa, FimiPay…). --}}
@php
    $methods = $gateway->checkoutMethods();
    $method = old('method', array_key_first($methods));
@endphp
@if($notice = $gateway->checkoutNotice())
    <div class="rounded-lg bg-amber-500/10 px-4 py-3 text-sm text-amber-200 ring-1 ring-amber-500/20">{{ $notice }}</div>
@endif
@if(count($methods) > 1)
    <fieldset>
        <legend class="label">Pay with</legend>
        <div class="grid gap-2 {{ count($methods) > 2 ? 'grid-cols-1 sm:grid-cols-3' : 'grid-cols-2' }}">
            @foreach($methods as $value => [$title, $sub])
                <label class="cursor-pointer">
                    <input type="radio" name="method" value="{{ $value }}" class="peer sr-only" @checked($method === $value)>
                    <span class="block h-full rounded-lg px-3 py-3 ring-1 ring-white/10 peer-checked:bg-brand-400/10 peer-checked:ring-2 peer-checked:ring-brand-400 peer-focus-visible:ring-2">
                        <span class="block text-sm font-semibold">{{ $title }}</span>
                        <span class="block text-xs text-zinc-500">{{ $sub }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>
@elseif($methods)
    <input type="hidden" name="method" value="{{ array_key_first($methods) }}">
@endif
<div>
    <label class="label" for="phone">Mobile number</label>
    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="07XX XXX XXX" class="input" required>
    @error('phone')<p class="mt-1 text-sm text-red-400">Enter a Tanzanian mobile number, e.g. 0712 345 678.</p>@enderror
    <p class="mt-1.5 text-xs text-zinc-500">For mobile money you'll get a prompt on this phone. Enter your PIN to approve.</p>
</div>
