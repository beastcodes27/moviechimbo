@props(['movie'])
<div {{ $attributes->merge(['class' => 'relative aspect-[2/3] overflow-hidden rounded-lg bg-ink-800']) }}>
    @if($movie->poster_url)
        <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }} poster" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
    @else
        <div class="flex size-full flex-col justify-end p-3.5 transition duration-500 group-hover:scale-105"
             style="background: linear-gradient(165deg, hsl({{ $movie->poster_hue }} 60% 34%), hsl({{ ($movie->poster_hue + 50) % 360 }} 55% 10%) 75%);">
            <div class="absolute inset-0 opacity-25" style="background: radial-gradient(circle at 25% 15%, white, transparent 40%);"></div>
            <span class="relative text-[10px] font-semibold tracking-[0.2em] text-white/50 uppercase">{{ $movie->release_year }}</span>
            <span class="relative text-base leading-tight font-extrabold text-white drop-shadow-lg">{{ $movie->title }}</span>
        </div>
    @endif
    {{ $slot }}
</div>
