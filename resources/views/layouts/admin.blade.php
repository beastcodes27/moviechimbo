@extends('layouts.app')

@section('content')
<div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[200px_1fr]">
    <aside>
        <div class="mb-3 text-xs font-semibold tracking-wider text-zinc-500 uppercase">Admin</div>
        <nav class="flex gap-1 overflow-x-auto text-sm lg:flex-col">
            @foreach([
                'admin.dashboard' => ['Dashboard', 'admin.dashboard'],
                'admin.movies.index' => ['Movies', 'admin.movies.*'],
                'admin.genres.index' => ['Genres', 'admin.genres.*'],
                'admin.orders.index' => ['Orders', 'admin.orders.*'],
            ] as $route => [$label, $pattern])
                <a href="{{ route($route) }}"
                   class="rounded-lg px-3 py-2 whitespace-nowrap {{ request()->routeIs($pattern) ? 'bg-white/10 text-white' : 'text-zinc-400 hover:bg-white/5 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </aside>
    <div class="min-w-0">@yield('admin')</div>
</div>
@endsection
