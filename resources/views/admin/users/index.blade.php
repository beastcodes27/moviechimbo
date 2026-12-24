@extends('layouts.admin')
@section('title', 'Users')

@section('admin')
    @php $sort = request('sort', 'newest'); @endphp
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Users</h1>
            <p class="mt-1 flex items-center gap-2 text-sm text-zinc-500">
                <span class="size-2 rounded-full bg-emerald-400"></span> {{ $onlineCount }} online now <span class="text-zinc-600">(last 15 min)</span>
            </p>
        </div>
        <form class="flex w-full flex-wrap gap-2 sm:w-auto">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email…" class="input min-w-0 flex-1 py-2 sm:w-64">
            <select name="sort" class="input w-auto py-2" onchange="this.form.submit()" aria-label="Sort">
                @foreach(\App\Http\Controllers\Admin\UserController::SORTS as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="scrollbar-none -mx-4 mt-5 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach(\App\Http\Controllers\Admin\UserController::FILTERS as $key => $label)
            <a href="{{ route('admin.users.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => request('q'), 'sort' => request('sort')])) }}"
               class="flex shrink-0 items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium whitespace-nowrap transition {{ $filter === $key ? 'bg-secondary text-brand-500' : 'bg-white/[0.06] text-zinc-300 hover:text-white' }}">
                {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $filter === $key ? 'bg-brand-500/15' : 'bg-white/10 text-zinc-400' }}">{{ number_format($counts[$key]) }}</span>
            </a>
        @endforeach
    </div>

    <div class="card mt-5 overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr>
                    <th class="px-4 py-3">User</th><th class="px-4 py-3">Joined</th><th class="px-4 py-3">Last seen</th>
                    <th class="px-4 py-3 text-right">Paid orders</th><th class="px-4 py-3 text-right">Titles</th><th class="px-4 py-3 text-right">Spent</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($users as $user)
                    @php $online = $user->last_seen_at?->gt(now()->subMinutes(15)); @endphp
                    <tr class="hover:bg-white/[0.02]">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.users.show', $user) }}" class="group flex items-center gap-3">
                                <span class="relative grid size-9 shrink-0 place-items-center rounded-full bg-white/10 font-semibold">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                    @if($online)<span class="absolute -right-0.5 -bottom-0.5 size-3 rounded-full bg-emerald-400 ring-2 ring-ink-900" title="Online"></span>@endif
                                </span>
                                <span class="min-w-0">
                                    <span class="flex items-center gap-2 font-medium group-hover:text-brand-300">
                                        {{ $user->name }}
                                        @if($user->is_admin)<span class="badge bg-brand-400/10 text-brand-300 ring-brand-400/30">Admin</span>@endif
                                    </span>
                                    <span class="block truncate text-xs text-zinc-500">{{ $user->email }}</span>
                                </span>
                            </a>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-zinc-400" title="{{ $user->created_at->format('d M Y, H:i') }}">{{ $user->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap {{ $online ? 'text-emerald-300' : 'text-zinc-400' }}" title="{{ $user->last_seen_at?->format('d M Y, H:i') }}">
                            {{ $online ? 'Online' : ($user->last_seen_at?->diffForHumans() ?? 'Never') }}
                        </td>
                        <td class="px-4 py-3 text-right">{{ $user->paid_orders_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $user->library_count }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ \App\Support\Money::format((int) $user->spent_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No users match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
@endsection
