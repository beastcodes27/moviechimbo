@extends('layouts.admin')
@section('title', 'Packages')

@section('admin')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Subscription packages</h1>
            <p class="mt-1 text-sm text-zinc-400">Sell unlimited access to every published movie and series.</p>
        </div>
        <a href="{{ route('admin.packages.create') }}" class="btn-primary whitespace-nowrap">+ Add package</a>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[680px] text-sm [&_td]:whitespace-nowrap">
            <thead class="bg-white/5 text-left text-zinc-400">
                <tr><th class="px-4 py-3">Package</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Duration</th><th class="px-4 py-3">Subscribers</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                @forelse($packages as $package)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $package->name }}</div>
                            @if($package->description)<div class="max-w-md truncate text-xs text-zinc-500">{{ $package->description }}</div>@endif
                        </td>
                        <td class="px-4 py-3">{{ $package->price }}</td>
                        <td class="px-4 py-3">{{ $package->duration }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.subscriptions.index', ['package' => $package->id, 'status' => 'active']) }}" class="text-emerald-300 hover:underline">{{ $package->active_subscriptions_count }} active</a>
                            <span class="text-zinc-500">/ <a href="{{ route('admin.subscriptions.index', ['package' => $package->id]) }}" class="hover:text-brand-300">{{ $package->subscriptions_count }} total</a></span>
                        </td>
                        <td class="px-4 py-3">
                            @if($package->is_active)
                                <span class="badge bg-emerald-500/10 text-emerald-300 ring-emerald-500/30">Live</span>
                            @else
                                <span class="badge bg-zinc-500/10 text-zinc-400 ring-zinc-500/30">Hidden</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.packages.toggle', $package) }}" class="inline">
                                @csrf @method('PUT')
                                <button class="mr-3 text-zinc-300 hover:underline">{{ $package->is_active ? 'Hide' : 'Show' }}</button>
                            </form>
                            <a href="{{ route('admin.packages.edit', $package) }}" class="text-brand-300 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="inline" onsubmit="return confirm('Delete {{ addslashes($package->name) }}? Existing subscribers keep access until they expire.')">
                                @csrf @method('DELETE')
                                <button class="ml-3 text-red-400 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No packages yet. Add one so customers can subscribe.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
