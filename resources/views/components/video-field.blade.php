{{-- Admin input for a video that can be an uploaded file or a pasted link. --}}
@props(['name', 'label', 'path' => null, 'url' => null, 'preview' => null, 'maxSize', 'note'])
@php $source = old("{$name}_source", $url && ! $path ? 'link' : 'upload'); @endphp
<div class="card space-y-3 p-5" data-video-field>
    <div class="label mb-0">{{ $label }} <span class="font-normal text-zinc-500">(optional)</span></div>

    <div class="grid grid-cols-2 gap-1 rounded-lg bg-ink-950 p-1 text-xs font-semibold" role="radiogroup">
        @foreach(['upload' => 'Upload file', 'link' => 'Video link'] as $value => $text)
            <label class="cursor-pointer">
                <input type="radio" name="{{ $name }}_source" value="{{ $value }}" class="peer sr-only" @checked($source === $value)>
                <span class="block rounded-md py-1.5 text-center text-zinc-400 peer-checked:bg-white/10 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $text }}</span>
            </label>
        @endforeach
    </div>

    <div data-source="upload" class="space-y-3 {{ $source === 'upload' ? '' : 'hidden' }}">
        @if($path)
            @if($preview)
                <video src="{{ $preview }}" class="aspect-video w-full rounded-md bg-black" controls preload="metadata"></video>
            @else
                <p class="text-xs text-emerald-400">✓ File uploaded. Choose a new one to replace it.</p>
            @endif
            <label class="flex items-center gap-2 text-xs text-zinc-400">
                <input type="checkbox" name="remove_{{ $name }}" value="1"> Remove the uploaded file
            </label>
        @endif
        <input type="file" name="{{ $name }}" accept="video/mp4,video/webm,video/quicktime" aria-label="{{ $label }} file"
               class="block w-full text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-zinc-200">
        <p class="text-xs text-zinc-500">MP4/WebM, up to {{ $maxSize }}. {{ $note }}</p>
    </div>

    <div data-source="link" class="space-y-2 {{ $source === 'link' ? '' : 'hidden' }}">
        <input type="url" name="{{ $name }}_url" value="{{ old("{$name}_url", $url) }}" class="input" placeholder="https://youtube.com/watch?v=…" aria-label="{{ $label }} link">
        <p class="text-xs text-zinc-500">YouTube, Vimeo, Google Drive (shared "anyone with the link") or a direct .mp4/.webm URL.</p>
        @if($path)
            <p class="text-xs text-amber-300">Saving a link deletes the uploaded file.</p>
        @endif
    </div>
</div>
