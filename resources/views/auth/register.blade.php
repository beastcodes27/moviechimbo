@extends('layouts.app')
@section('title', 'Create account')

@section('content')
<div class="mx-auto max-w-md px-4 py-16">
    <h1 class="text-center text-3xl font-bold tracking-tight">Create your account</h1>
    <p class="mt-2 text-center text-sm text-zinc-400">One package. Every movie and series.</p>

    <form method="POST" action="{{ route('register') }}" class="card mt-8 space-y-5 p-6">
        @csrf
        <div>
            <label class="label" for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" class="input" required autofocus autocomplete="name">
            @error('name')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autocomplete="username">
            @error('email')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input id="password" type="password" name="password" class="input" required autocomplete="new-password">
            @error('password')<p class="mt-1 text-sm text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
        </div>
        <button class="btn-primary w-full py-3">Create account</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-400">Already have an account? <a href="{{ route('login') }}" class="text-brand-300 hover:underline">Log in</a></p>
</div>
@endsection
