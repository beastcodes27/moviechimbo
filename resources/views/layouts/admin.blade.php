@extends('layouts.app')

@section('content')
<div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:gap-8 sm:px-6 sm:py-8 lg:grid-cols-[200px_1fr]">
    <aside>
        <div class="mb-3 text-xs font-semibold tracking-wider text-zinc-500 uppercase">Admin</div>
        <nav class="scrollbar-none -mx-4 flex gap-1 overflow-x-auto px-4 text-sm lg:mx-0 lg:flex-col lg:px-0">
            @foreach([
                'admin.dashboard' => ['Dashboard', 'admin.dashboard'],
                'admin.movies.index' => ['Movies', 'admin.movies.*'],
                'admin.packages.index' => ['Packages', 'admin.packages.*'],
                'admin.subscriptions.index' => ['Subscriptions', 'admin.subscriptions.*'],
                'admin.genres.index' => ['Genres', 'admin.genres.*'],
                'admin.users.index' => ['Users', 'admin.users.*'],
                'admin.orders.index' => ['Orders', 'admin.orders.*'],
                'admin.withdrawals.index' => ['Balance', 'admin.withdrawals.*'],
                'admin.payments.index' => ['Payments', 'admin.payments.*'],
            ] as $route => [$label, $pattern])
                <a href="{{ route($route) }}"
                   class="rounded-lg px-3 py-2 whitespace-nowrap {{ request()->routeIs($pattern) ? 'bg-white/10 text-white' : 'text-zinc-400 hover:bg-white/5 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </aside>
    <div class="min-w-0">@yield('admin')</div>
</div>
@endsection
