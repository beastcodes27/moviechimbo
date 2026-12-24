<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="label" for="season">Season</label>
        <input id="season" name="season" type="number" min="1" value="{{ old('season', $episode->season) }}" class="input" required>
    </div>
    <div>
        <label class="label" for="number">Episode no.</label>
        <input id="number" name="number" type="number" min="1" value="{{ old('number', $episode->number) }}" class="input" required>
    </div>
    <div class="col-span-2">
        <label class="label" for="ep_title">Title <span class="font-normal text-zinc-500">(optional)</span></label>
        <input id="ep_title" name="title" value="{{ old('title', $episode->title) }}" class="input" placeholder="Episode {{ $episode->number }}">
    </div>
    <div>
        <label class="label" for="duration_minutes">Runtime (min)</label>
        <input id="duration_minutes" name="duration_minutes" type="number" min="1" value="{{ old('duration_minutes', $episode->duration_minutes) }}" class="input">
    </div>
</div>
