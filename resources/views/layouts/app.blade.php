<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-ink-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-512.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#8f001a">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=anton:400|space-mono:400,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col bg-ink-950 pb-[calc(3.5rem+env(safe-area-inset-bottom))] font-sans text-zinc-100 antialiased md:pb-0">
    @php
        $nav = [
            ['Home', route('home'), request()->routeIs('home')],
            ['Movies', route('movies.index', ['type' => 'movie']), request()->routeIs('movies.index') && request('type') === 'movie'],
            ['Series', route('movies.index', ['type' => 'series']), request()->routeIs('movies.index') && request('type') === 'series'],
            ['Recently Added', route('movies.index', ['sort' => 'newest']), request('sort') === 'newest'],
            ['Ranking', route('ranking'), request()->routeIs('ranking')],
            ['Packages', route('subscriptions.index'), request()->routeIs('subscriptions.*')],
        ];
    @endphp

    <header class="sticky top-0 z-40 bg-ink-950/85 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-[1440px] items-center gap-3 px-4 sm:px-8">
            <button type="button" data-drawer-open class="-ml-2 rounded-lg p-2 text-zinc-300 hover:bg-white/5 hover:text-white" aria-label="Open menu">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-extrabold tracking-tight sm:text-xl" aria-label="{{ config('shop.name') }} home">
                <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-9 w-auto" width="469" height="346">
                <span class="hidden sm:inline">Movie<span class="text-brand-gradient">Chimbo</span></span>
            </a>

            <nav class="ml-6 hidden items-center gap-1 text-sm font-medium lg:flex">
                @foreach($nav as [$label, $href, $active])
                    <a href="{{ $href }}" class="rounded-full px-4 py-2 transition {{ $active ? 'bg-white/10 text-white' : 'text-zinc-400 hover:text-white' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <form action="{{ route('movies.index') }}" class="group relative hidden md:block">
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-zinc-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search movies"
                           class="w-48 rounded-full border-0 bg-white/[0.06] py-2 pr-4 pl-10 text-sm text-white ring-1 ring-white/10 transition-all placeholder:text-zinc-500 focus:w-72 focus:bg-ink-900 focus:ring-2 focus:ring-brand-400 focus:outline-none">
                </form>
                <a href="{{ route('movies.index') }}" class="rounded-lg p-2 text-zinc-300 hover:text-white md:hidden" aria-label="Search">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                </a>

                @auth
                    <a href="{{ route('library.index') }}" class="hidden items-center gap-1.5 rounded-full px-3 py-2 text-sm text-zinc-300 hover:text-white sm:flex">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3z" fill="currentColor"/></svg>
                        My Library
                    </a>
                @endauth

                <a href="{{ route('cart.index') }}" class="relative hidden rounded-lg p-2 text-zinc-300 hover:text-white md:block" aria-label="Cart">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                    @if($cartCount)
                        <span class="absolute -top-0.5 -right-0.5 grid size-5 place-items-center rounded-full bg-brand-gradient text-[11px] font-bold text-secondary">{{ $cartCount }}</span>
                    @endif
                </a>

                <span class="mx-1 hidden h-5 w-0.5 bg-white/10 sm:block"></span>

                @auth
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center rounded-full p-1 hover:bg-white/5">
                            <span class="grid size-8 place-items-center rounded-full bg-brand-gradient text-sm font-bold text-secondary">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl bg-ink-900 py-1 text-sm shadow-2xl ring-1 ring-white/10">
                            <div class="border-b border-white/5 px-4 py-3">
                                <div class="font-semibold">{{ auth()->user()->name }}</div>
                                <div class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</div>
                            </div>
                            <a href="{{ route('library.index') }}" class="block px-4 py-2 hover:bg-white/5">My Library</a>
                            <a href="{{ route('subscriptions.index') }}" class="block px-4 py-2 hover:bg-white/5">Packages</a>
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-white/5">Orders</a>
                            @if(auth()->user()->is_admin)
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-brand-300 hover:bg-white/5">Admin panel</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-white/5">
                                @csrf
                                <button class="w-full px-4 py-2 text-left text-zinc-400 hover:bg-white/5 hover:text-white">Log out</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-full bg-white/10 px-4 py-2 text-sm font-semibold whitespace-nowrap hover:bg-white/15 md:block">Sign in</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Side drawer --}}
    <div id="drawer" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" data-drawer-close></div>
        <aside class="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col overflow-y-auto bg-ink-900 shadow-2xl ring-1 ring-white/10">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-extrabold tracking-tight">
                    <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-8 w-auto" width="469" height="346">
                    <span>Movie<span class="text-brand-gradient">Chimbo</span></span>
                </a>
                <button type="button" data-drawer-close class="rounded-lg p-2 text-zinc-400 hover:bg-white/5 hover:text-white" aria-label="Close menu">✕</button>
            </div>
            <form action="{{ route('movies.index') }}" class="px-5 pb-4">
                <input type="search" name="q" placeholder="Search movies" class="input rounded-full">
            </form>
            <nav class="space-y-0.5 px-3 text-sm font-medium">
                @foreach($nav as [$label, $href, $active])
                    <a href="{{ $href }}" class="block rounded-lg px-3 py-2.5 {{ $active ? 'bg-white/10 text-white' : 'text-zinc-300 hover:bg-white/5' }}">{{ $label }}</a>
                @endforeach
                @auth
                    <a href="{{ route('library.index') }}" class="block rounded-lg px-3 py-2.5 text-zinc-300 hover:bg-white/5">My Library</a>
                    <a href="{{ route('orders.index') }}" class="block rounded-lg px-3 py-2.5 text-zinc-300 hover:bg-white/5">Orders</a>
                @endauth
            </nav>
            <div class="mt-6 px-6 text-xs font-semibold tracking-wider text-zinc-500 uppercase">Genres</div>
            <div class="flex flex-wrap gap-2 px-5 py-3">
                @foreach($navGenres as $genre)
                    <a href="{{ route('movies.index', ['genre' => $genre->slug]) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-sm text-zinc-300 ring-1 ring-white/10 hover:text-white hover:ring-brand-400/50">{{ $genre->name }}</a>
                @endforeach
            </div>
        </aside>
    </div>

    @if(session('status'))
        <div class="mx-auto mt-4 w-full max-w-[1440px] px-4 sm:px-8">
            <div class="rounded-xl bg-secondary/10 px-4 py-3 text-sm text-secondary ring-1 ring-secondary/20">{{ session('status') }}</div>
        </div>
    @endif

    <main class="flex-1 overflow-x-clip">
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-white/[0.06] bg-ink-900/40">
        <div class="mx-auto grid max-w-[1440px] gap-8 px-4 py-12 text-sm sm:grid-cols-2 sm:px-8 lg:grid-cols-4">
            <div>
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-extrabold tracking-tight">
                    <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-8 w-auto" width="469" height="346">
                    <span>Movie<span class="text-brand-gradient">Chimbo</span></span>
                </a>
                <p class="mt-3 text-zinc-500">Buy once, watch forever. Stream in HD or download to keep.</p>
            </div>
            <div>
                <h3 class="font-semibold">Browse</h3>
                <ul class="mt-3 space-y-2 text-zinc-500">
                    <li><a href="{{ route('movies.index') }}" class="hover:text-white">All movies</a></li>
                    <li><a href="{{ route('ranking') }}" class="hover:text-white">Ranking</a></li>
                    <li><a href="{{ route('movies.index', ['sort' => 'newest']) }}" class="hover:text-white">Recently added</a></li>
                    <li><a href="{{ route('subscriptions.index') }}" class="hover:text-white">Packages</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Genres</h3>
                <ul class="mt-3 grid grid-cols-2 gap-2 text-zinc-500">
                    @foreach($navGenres->take(8) as $genre)
                        <li><a href="{{ route('movies.index', ['genre' => $genre->slug]) }}" class="hover:text-white">{{ $genre->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Account</h3>
                <ul class="mt-3 space-y-2 text-zinc-500">
                    <li><a href="{{ route('library.index') }}" class="hover:text-white">My Library</a></li>
                    <li><a href="{{ route('subscriptions.index') }}" class="hover:text-white">Packages</a></li>
                    <li><a href="{{ route('orders.index') }}" class="hover:text-white">Orders</a></li>
                    <li><a href="{{ route('cart.index') }}" class="hover:text-white">Cart</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/[0.06] py-5 text-center text-xs text-zinc-600">© {{ date('Y') }} {{ config('shop.name') }} · Prices in {{ config('shop.currency') }}</div>
    </footer>

    {{-- Phone tab bar --}}
    @php
        $viewingSeries = request('type') === 'series' || request()->route('movie')?->isSeries();
        $tabs = [
            ['Home', route('home'), request()->routeIs('home'), '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>'],
            ['Movies', route('movies.index', ['type' => 'movie']), request()->routeIs('movies.*') && ! $viewingSeries, '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>'],
            ['Series', route('movies.index', ['type' => 'series']), request()->routeIs('movies.*') && $viewingSeries, '<rect x="3" y="7" width="18" height="13" rx="2"/><path stroke-linecap="round" d="m8 3 4 4 4-4"/>'],
            auth()->check()
                ? ['Library', route('library.index'), request()->routeIs('library.*'), '<path stroke-linecap="round" d="M5 4v16M10 4v16"/><path stroke-linejoin="round" d="m14 5 4-1 3 15-4 1z"/>']
                : ['Sign in', route('login'), request()->routeIs('login', 'register'), '<circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0 1 16 0"/>'],
            ['Cart', route('cart.index'), request()->routeIs('cart.*', 'checkout.*'), '<path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/>'],
        ];
    @endphp
    <nav class="tabbar fixed inset-x-0 bottom-0 z-40 flex border-t border-white/[0.08] bg-ink-950/95 backdrop-blur-md md:hidden" aria-label="Main">
        @foreach($tabs as [$label, $href, $active, $icon])
            <a href="{{ $href }}" class="tab {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">{!! $icon !!}</svg>
                {{ $label }}
                @if($label === 'Cart' && $cartCount)
                    <span class="absolute top-1 left-1/2 ml-1.5 grid min-w-4 place-items-center rounded-full bg-brand-gradient px-1 text-[10px] leading-4 font-bold text-secondary">{{ $cartCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</body>
</html>
