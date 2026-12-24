<?php

namespace Database\Factories;

use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Episode> */
class EpisodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'movie_id' => Movie::factory()->series(),
            'season' => 1,
            'number' => $this->faker->unique()->numberBetween(1, 500),
            'title' => ucwords($this->faker->words(3, true)),
            'duration_minutes' => $this->faker->numberBetween(20, 60),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ];
    }
}
