<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'title', 'tagline', 'synopsis', 'release_year', 'duration_minutes', 'age_rating', 'rating', 'country',
    'director', 'cast', 'price_cents', 'poster_path', 'trailer_url', 'video_path',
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

    /** Convert a YouTube watch/short link to an embeddable URL. */
    public function getTrailerEmbedUrlAttribute(): ?string
    {
        if (! $this->trailer_url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/)|youtu\.be/)([\w-]{11})~', $this->trailer_url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }

        return null;
    }
}
