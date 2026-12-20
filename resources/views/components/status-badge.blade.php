@props(['status'])
@php
    $styles = [
        'paid' => 'bg-emerald-500/10 text-emerald-300 ring-emerald-500/30',
        'pending' => 'bg-yellow-500/10 text-yellow-300 ring-yellow-500/30',
        'failed' => 'bg-red-500/10 text-red-300 ring-red-500/30',
    ];
@endphp
<span class="badge {{ $styles[$status] ?? 'bg-white/5 text-zinc-300 ring-white/15' }}">{{ ucfirst($status) }}</span>
