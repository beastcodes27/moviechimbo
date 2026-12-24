<?php

namespace Database\Factories;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Movie> */
class MovieFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucwords($this->faker->unique()->words(rand(1, 3), true)),
            'tagline' => $this->faker->sentence(5),
            'synopsis' => $this->faker->paragraph(4),
            'release_year' => $this->faker->numberBetween(1990, 2026),
            'duration_minutes' => $this->faker->numberBetween(80, 170),
            'age_rating' => $this->faker->randomElement(['G', 'PG', 'PG-13', 'R']),
            'rating' => $this->faker->randomFloat(1, 5, 9.5),
            'country' => $this->faker->randomElement(['US', 'GB', 'TZ', 'NG', 'KR']),
            'director' => $this->faker->name(),
            'cast' => implode(', ', [$this->faker->name(), $this->faker->name()]),
            'price_cents' => $this->faker->randomElement([100000, 150000, 200000, 300000, 400000, 500000]),
            'is_published' => true,
            'is_featured' => false,
        ];
    }

    public function series(): static
    {
        return $this->state(['type' => 'series', 'duration_minutes' => 45]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
