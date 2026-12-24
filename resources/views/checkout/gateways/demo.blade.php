<div class="rounded-lg bg-brand-400/10 px-4 py-3 text-sm text-brand-300 ring-1 ring-brand-400/20">
    <strong>Demo mode:</strong> no real money is charged. Any card number works;
    use one ending in <code>0002</code> to simulate a decline. Don't enter a real card.
</div>
<div>
    <label class="label" for="card_name">Name on card</label>
    <input id="card_name" name="card_name" value="{{ old('card_name', auth()->user()->name) }}" class="input" required>
    @error('card_name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
</div>
<div>
    <label class="label" for="card_number">Card number</label>
    <input id="card_number" name="card_number" inputmode="numeric" placeholder="4242 4242 4242 4242" class="input" required>
    @error('card_number')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
</div>
