<?php

namespace App\Models;

use App\Support\VideoSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['season', 'number', 'title', 'duration_minutes', 'video_path', 'video_url', 'thumbnail_path'])]
class Episode extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['season' => 'integer', 'number' => 'integer', 'duration_minutes' => 'integer'];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    /** "S1 · E3" */
    public function getCodeAttribute(): string
    {
        return "S{$this->season} · E{$this->number}";
    }

    /** "Episode 3" when the admin didn't give it a title. */
    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: "Episode {$this->number}";
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->thumbnail_path ? Storage::disk('public')->url($this->thumbnail_path) : null;
    }

    /** Only render on pages that already checked the viewer can watch the series. */
    public function getVideoSourceAttribute(): ?VideoSource
    {
        return $this->video_path
            ? VideoSource::file(route('library.episodes.stream', [$this->movie, $this]))
            : VideoSource::fromUrl($this->video_url);
    }
}
