@extends('layouts.admin')
@section('title', 'Payment gateways')

@section('admin')
    <h1 class="text-2xl font-bold">Payment gateways</h1>
    <p class="mt-1 text-sm text-zinc-500">Choose which gateway customers pay with. Settings are stored encrypted.</p>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 space-y-6">
        @foreach($gateways as $key => $gateway)
            @php
                $active = $key === $activeKey;
                $stored = $saved[$key]?->credentials ?? [];
                $fields = $gateway->settingsFields();
            @endphp
            <section class="card overflow-hidden {{ $active ? 'ring-2 ring-emerald-500/40' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold">{{ $gateway->label() }}</h2>
                            @if(method_exists($gateway, 'isTestMode') && $gateway->isTestMode())
                                <span class="badge bg-amber-500/10 text-amber-300 ring-amber-500/30">Test key</span>
                            @endif
                            @if($active)
                                <span class="badge bg-emerald-500/10 text-emerald-300 ring-emerald-500/30">● Active: customers pay with this</span>
                            @elseif($gateway->isConfigured())
                                <span class="badge bg-white/5 text-zinc-300 ring-white/15">Ready</span>
                            @else
                                <span class="badge bg-amber-500/10 text-amber-300 ring-amber-500/30">Needs settings</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-zinc-400">{{ $gateway->description() }}</p>
                    </div>
                    @unless($active)
                        <form method="POST" action="{{ route('admin.payments.activate', $key) }}"
                              onsubmit="return confirm('Switch checkout to {{ addslashes($gateway->label()) }}?')">
                            @csrf
                            <button class="btn-primary" @disabled(! $gateway->isConfigured())>Use this gateway</button>
                        </form>
                    @endunless
                </div>

                @if($fields)
                    <form method="POST" action="{{ route('admin.payments.update', $key) }}" class="space-y-4 border-t border-white/5 bg-black/10 p-5">
                        @csrf @method('PUT')
                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach($fields as $name => $field)
                                @php $id = "{$key}_{$name}"; @endphp
                                @if($field['type'] === 'checkbox')
                                    <label class="flex items-center gap-2 text-sm md:col-span-2">
                                        <input type="hidden" name="settings[{{ $name }}]" value="0">
                                        <input type="checkbox" name="settings[{{ $name }}]" value="1" @checked($stored[$name] ?? false)> {{ $field['label'] }}
                                    </label>
                                @else
                                    <div>
                                        <label class="label" for="{{ $id }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="text-brand-300">*</span>@endif</label>
                                        @if($field['type'] === 'select')
                                            <select id="{{ $id }}" name="settings[{{ $name }}]" class="input">
                                                @foreach($field['options'] as $value => $text)
                                                    <option value="{{ $value }}" @selected(($stored[$name] ?? array_key_first($field['options'])) === $value)>{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        @elseif($field['type'] === 'secret')
                                            <input id="{{ $id }}" type="password" name="settings[{{ $name }}]" autocomplete="new-password" class="input"
                                                   placeholder="{{ filled($stored[$name] ?? null) ? '•••••••• saved: leave blank to keep' : '' }}">
                                        @else
                                            <input id="{{ $id }}" name="settings[{{ $name }}]" value="{{ $stored[$name] ?? '' }}" class="input" autocomplete="off">
                                        @endif
                                        @isset($field['help'])<p class="mt-1 text-xs text-zinc-500">{{ $field['help'] }}</p>@endisset
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @if($key !== 'demo')
                            <div class="rounded-lg bg-white/5 px-3 py-2 text-xs text-zinc-400">
                                Webhook URL to set in the {{ $gateway->label() }} dashboard:
                                <code class="ml-1 break-all text-zinc-200 select-all">{{ route('payments.webhook', $key) }}</code>
                            </div>
                        @endif
                        <button class="btn-ghost">Save settings</button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>
@endsection
