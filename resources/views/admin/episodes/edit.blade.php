@extends('layouts.admin')
@section('title', 'Edit '.$episode->code.' · '.$movie->title)

@section('admin')
    <a href="{{ route('admin.movies.episodes.index', $movie) }}" class="text-sm text-zinc-400 hover:text-white">← {{ $movie->title }} episodes</a>
    <h1 class="mt-2 text-2xl font-bold">Edit {{ $episode->code }}</h1>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">
            <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.movies.episodes.update', [$movie, $episode]) }}" class="mt-6 grid max-w-3xl gap-6 md:grid-cols-2">
        @csrf @method('PUT')
        <div class="card space-y-4 p-5">@include('admin.episodes.fields')</div>
        <div class="space-y-4">
            <x-video-field name="video" label="Episode video" :path="$episode->video_path" :url="$episode->video_url"
                           max-size="4 GB" note="Stored privately. Only viewers with an active package can watch it." />
            <button class="btn-primary w-full">Save episode</button>
        </div>
    </form>
@endsection
