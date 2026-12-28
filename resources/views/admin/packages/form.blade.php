@extends('layouts.admin')
@section('title', $package->exists ? 'Edit '.$package->name : 'Add package')

@section('admin')
    <a href="{{ route('admin.packages.index') }}" class="text-sm text-zinc-400 hover:text-white">← Packages</a>
    <h1 class="mt-3 text-2xl font-bold">{{ $package->exists ? 'Edit '.$package->name : 'Add a package' }}</h1>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">
            <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="card mt-6 max-w-2xl space-y-5 p-6">
        @csrf
        @if($package->exists) @method('PUT') @endif

        <div>
            <label class="label" for="name">Package name</label>
            <input id="name" name="name" value="{{ old('name', $package->name) }}" class="input" placeholder="Monthly Pass" required>
        </div>

        <div>
            <label class="label" for="description">Description</label>
            <textarea id="description" name="description" rows="3" class="input" placeholder="What this package includes">{{ old('description', $package->description) }}</textarea>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="price">Price ({{ config('shop.currency') }})</label>
                <input id="price" name="price" type="number" step="{{ \App\Support\Money::decimals() ? '0.01' : '1' }}" min="0" value="{{ old('price', $package->exists ? number_format($package->price_cents / 100, \App\Support\Money::decimals(), '.', '') : '') }}" class="input" required>
            </div>
            <div>
                <label class="label" for="duration_days">Duration (days)</label>
                <input id="duration_days" name="duration_days" type="number" min="1" max="3650" value="{{ old('duration_days', $package->duration_days ?? 30) }}" class="input" required>
                <p class="mt-1.5 text-xs text-zinc-500">30 days shows as “1 month”, 7 as “1 week”.</p>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" class="rounded border-white/20 bg-ink-950 text-brand-400" @checked(old('is_active', $package->is_active ?? true))>
            Show this package to customers
        </label>

        <div class="flex gap-3">
            <button class="btn-primary">{{ $package->exists ? 'Save changes' : 'Create package' }}</button>
            <a href="{{ route('admin.packages.index') }}" class="btn-ghost">Cancel</a>
        </div>
    </form>
@endsection
