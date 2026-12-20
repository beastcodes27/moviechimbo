@extends('layouts.app')
@section('title', 'Log in')

@section('content')
<div class="mx-auto max-w-md px-4 py-16">
    <h1 class="text-center text-3xl font-bold tracking-tight">Welcome back</h1>
    <p class="mt-2 text-center text-sm text-zinc-400">Log in to buy and watch your movies.</p>

    <form method="POST" action="{{ route('login') }}" class="card mt-8 space-y-5 p-6">
        @csrf
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="username">
            @error('email')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input id="password" type="password" name="password" class="input" required autocomplete="current-password">
        </div>
        <label class="flex items-center gap-2 text-sm text-zinc-300">
            <input type="checkbox" name="remember" class="rounded border-zinc-600 bg-ink-800 text-brand-400"> Remember me
        </label>
        <button class="btn-primary w-full py-3">Log in</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-400">New here? <a href="{{ route('register') }}" class="text-brand-300 hover:underline">Create an account</a></p>
</div>
@endsection
