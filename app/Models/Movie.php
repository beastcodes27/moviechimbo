<?php

namespace App\Models;

use App\Support\Money;
use App\Support\VideoSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'type', 'title', 'tagline', 'synopsis', 'release_year', 'duration_minutes', 'age_rating', 'rating', 'views_count', 'country',
    'director', 'cast', 'price_cents', 'poster_path', 'trailer_url', 'trailer_path', 'video_path', 'video_url',
    'is_published', 'is_featured',
])]
class Movie extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'price_cents' => 'integer',
            'rating' => 'decimal:1',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Movie $movie) {
            $base = Str::slug($movie->title.' '.$movie->release_year);
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $movie->slug = $slug;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('season')->orderBy('number');
    }

    public function isSeries(): bool
    {
        return $this->type === 'series';
    }

    public function scopeOfType(Builder $query, ?string $type): void
    {
        $query->when(in_array($type, ['movie', 'series'], true), fn ($q) => $q->where('type', $type));
    }

    /** "1h 42m" for a movie, "8 episodes" for a series (uses episodes_count when loaded). */
    public function getLengthLabelAttribute(): string
    {
        if (! $this->isSeries()) {
            return $this->runtime;
        }
        $count = $this->episodes_count ?? $this->episodes()->count();

        return $count.' '.Str::plural('episode', $count);
    }

    public function buyers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'purchases')->withTimestamps();
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function getPriceAttribute(): string
    {
        return Money::format($this->price_cents);
    }

    /** "2025 · US · Sci-Fi" (needs genres loaded for the genre part). */
    public function getMetaLineAttribute(): string
    {
        return collect([
            $this->release_year,
            $this->country,
            $this->relationLoaded('genres') ? $this->genres->first()?->name : null,
        ])->filter()->join(' · ');
    }

    public function getRuntimeAttribute(): string
    {
        $h = intdiv($this->duration_minutes, 60);
        $m = $this->duration_minutes % 60;

        return $h ? "{$h}h {$m}m" : "{$m}m";
    }

    public function getPosterUrlAttribute(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }

    /** Stable hue so each movie without a poster gets its own gradient. */
    public function getPosterHueAttribute(): int
    {
        return crc32($this->title) % 360;
    }

    /** What to play as the trailer: the uploaded file if there is one, else the pasted link. */
    public function getTrailerSourceAttribute(): ?VideoSource
    {
        return $this->trailer_path
            ? VideoSource::file(Storage::disk('public')->url($this->trailer_path))
            : VideoSource::fromUrl($this->trailer_url);
    }

    public function getHasTrailerAttribute(): bool
    {
        return $this->trailer_source !== null;
    }

    /**
     * What buyers play: the private uploaded file (streamed through the ownership check),
     * else the pasted link. Only render this on pages that already checked ownership.
     */
    public function getVideoSourceAttribute(): ?VideoSource
    {
        return $this->video_path
            ? VideoSource::file(route('library.stream', $this))
            : VideoSource::fromUrl($this->video_url);
    }

    public function getHasVideoAttribute(): bool
    {
        if ($this->isSeries()) {
            return ($this->episodes_count ?? $this->episodes()->count()) > 0;
        }

        return $this->video_path || VideoSource::fromUrl($this->video_url);
    }
}
