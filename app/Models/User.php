<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Movies this user owns. */
    public function library(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class, 'purchases')->withTimestamps()->withPivot('order_id');
    }

    /** Buyers can watch what they bought; admins can watch every movie. */
    public function canWatch(Movie $movie): bool
    {
        return $this->is_admin || $this->owns($movie);
    }

    public function owns(Movie $movie): bool
    {
        return $this->library()->whereKey($movie->id)->exists();
    }
}
