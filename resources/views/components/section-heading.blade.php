@props(['title', 'reel' => null, 'href' => null])
<div {{ $attributes->merge(['class' => 'mb-5 flex items-end gap-3 sm:mb-6 sm:gap-4']) }}>
    <div>
        @if($reel)
            <div class="font-ticket text-[10px] tracking-[0.3em] text-brand-300 uppercase">Reel {{ $reel }}</div>
        @endif
        <h2 class="mt-1 font-display text-3xl leading-none tracking-wide uppercase sm:text-4xl">{{ $title }}</h2>
    </div>
    <span class="mb-2 h-px flex-1 bg-white/10"></span>
    {{ $slot }}
    @if($href)
        <a href="{{ $href }}" class="group mb-1 flex items-center gap-1.5 font-ticket text-[11px] tracking-[0.2em] whitespace-nowrap text-zinc-400 uppercase hover:text-white">
            See all <span class="transition group-hover:translate-x-1">→</span>
        </a>
    @endif
</div>
