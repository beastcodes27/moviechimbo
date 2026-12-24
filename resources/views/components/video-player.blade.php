{{-- Plays an App\Support\VideoSource: an iframe for YouTube/Vimeo/Drive, <video> for files. --}}
@props(['source', 'title', 'poster' => null])
@if($source->isEmbed())
    <iframe src="{{ $source->src }}" class="size-full" title="{{ $title }}" loading="lazy" allowfullscreen
            allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen"></iframe>
@else
    <video src="{{ $source->src }}" class="size-full bg-black" controls controlsList="nodownload" preload="metadata" playsinline
           @if($poster) poster="{{ $poster }}" @endif>
        Your browser does not support HTML5 video.
    </video>
@endif
