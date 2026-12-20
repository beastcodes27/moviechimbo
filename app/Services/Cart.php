<?php

namespace App\Services;

use App\Models\Movie;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;

/**
 * Session cart. Movies are digital, so each one appears at most once.
 */
class Cart
{
    private const KEY = 'cart.movie_ids';

    public function __construct(private Session $session) {}

    /** @return array<int> */
    public function ids(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function add(Movie $movie): void
    {
        $ids = $this->ids();
        if (! in_array($movie->id, $ids, true)) {
            $ids[] = $movie->id;
            $this->session->put(self::KEY, $ids);
        }
    }

    public function remove(Movie $movie): void
    {
        $this->session->put(self::KEY, array_values(array_diff($this->ids(), [$movie->id])));
    }

    public function has(Movie $movie): bool
    {
        return in_array($movie->id, $this->ids(), true);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /** Published movies in the cart, skipping any the user already owns. */
    public function movies(?int $userId = null): Collection
    {
        $query = Movie::published()->whereIn('id', $this->ids());
        if ($userId) {
            $query->whereDoesntHave('buyers', fn ($q) => $q->whereKey($userId));
        }

        return $query->get();
    }
}
