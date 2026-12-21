@extends('layouts.admin')
@section('title', $movie->exists ? 'Edit '.$movie->title : 'Add movie')

@section('admin')
    <h1 class="text-2xl font-bold">{{ $movie->exists ? 'Edit movie' : 'Add movie' }}</h1>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-500/10 px-4 py-3 text-sm text-red-300 ring-1 ring-red-500/20">
            <ul class="list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $movie->exists ? route('admin.movies.update', $movie) : route('admin.movies.store') }}"
          class="mt-6 grid gap-6 lg:grid-cols-[1fr_260px]">
        @csrf
        @if($movie->exists) @method('PUT') @endif

        <div class="card space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title', $movie->title) }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="tagline">Tagline</label>
                    <input id="tagline" name="tagline" value="{{ old('tagline', $movie->tagline) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="synopsis">Synopsis</label>
                    <textarea id="synopsis" name="synopsis" rows="5" class="input" required>{{ old('synopsis', $movie->synopsis) }}</textarea>
                </div>
                <div>
                    <label class="label" for="price">Price ({{ config('shop.currency') }})</label>
                    <input id="price" name="price" type="number" step="{{ \App\Support\Money::decimals() ? '0.01' : '1' }}" min="0" value="{{ old('price', $movie->exists ? number_format($movie->price_cents / 100, \App\Support\Money::decimals(), '.', '') : '') }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="age_rating">Age rating</label>
                    <select id="age_rating" name="age_rating" class="input">
                        @foreach(['G', 'PG', 'PG-13', 'R', 'NC-17', '18'] as $r)
                            <option @selected(old('age_rating', $movie->age_rating ?? 'PG') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="release_year">Release year</label>
                    <input id="release_year" name="release_year" type="number" value="{{ old('release_year', $movie->release_year ?? date('Y')) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="duration_minutes">Runtime (minutes)</label>
                    <input id="duration_minutes" name="duration_minutes" type="number" value="{{ old('duration_minutes', $movie->duration_minutes) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="rating">Rating (0–10)</label>
                    <input id="rating" name="rating" type="number" step="0.1" min="0" max="10" value="{{ old('rating', $movie->rating) }}" class="input">
                </div>
                <div>
                    <label class="label" for="country">Country code</label>
                    <input id="country" name="country" maxlength="2" value="{{ old('country', $movie->country) }}" class="input uppercase" placeholder="US">
                </div>
                <div>
                    <label class="label" for="director">Director</label>
                    <input id="director" name="director" value="{{ old('director', $movie->director) }}" class="input">
                </div>
                <div>
                    <label class="label" for="cast">Cast</label>
                    <input id="cast" name="cast" value="{{ old('cast', $movie->cast) }}" class="input" placeholder="Comma separated">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="trailer_url">Trailer URL (YouTube)</label>
                    <input id="trailer_url" name="trailer_url" type="url" value="{{ old('trailer_url', $movie->trailer_url) }}" class="input">
                </div>
            </div>

            <fieldset>
                <legend class="label">Genres</legend>
                @php $selected = old('genres', $movie->genres?->pluck('id')->all() ?? []); @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($genres as $genre)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="genres[]" value="{{ $genre->id }}" class="peer sr-only" @checked(in_array($genre->id, $selected))>
                            <span class="badge px-3 py-1.5 text-sm text-zinc-400 ring-white/15 peer-checked:bg-brand-400/15 peer-checked:text-brand-300 peer-checked:ring-brand-400/40 peer-focus-visible:ring-2">{{ $genre->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div class="space-y-6">
            <div class="card space-y-4 p-5">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $movie->is_published))> Published
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $movie->is_featured))> Featured on home page
                </label>
                <button class="btn-primary w-full">{{ $movie->exists ? 'Save changes' : 'Create movie' }}</button>
                <a href="{{ route('admin.movies.index') }}" class="btn-ghost w-full">Cancel</a>
            </div>

            <div class="card space-y-3 p-5">
                <label class="label" for="poster">Poster image</label>
                @if($movie->exists)<x-poster :movie="$movie" class="w-32" />@endif
                <input id="poster" type="file" name="poster" accept="image/*" class="block w-full text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-zinc-200">
            </div>

            <div class="card space-y-3 p-5">
                <label class="label" for="video">Movie file (MP4/WebM)</label>
                @if($movie->video_path)<p class="text-xs text-emerald-400">✓ File uploaded. Choose a new one to replace it.</p>@endif
                <input id="video" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" class="block w-full text-sm text-zinc-400 file:mr-3 file:rounded-md file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-zinc-200">
                <p class="text-xs text-zinc-500">Stored privately. Only buyers can stream or download it.</p>
            </div>
        </div>
    </form>
@endsection
