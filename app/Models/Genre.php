<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug'])]
class Genre extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Genre $genre) {
            $genre->slug = Str::slug($genre->name);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class);
    }
}
