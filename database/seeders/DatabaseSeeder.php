<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@moviechimbo.test'], [
            'name' => 'Admin', 'password' => 'password', 'is_admin' => true,
        ]);
        User::updateOrCreate(['email' => 'customer@moviechimbo.test'], [
            'name' => 'Demo Customer', 'password' => 'password',
        ]);

        $genres = collect(['Action', 'Adventure', 'Animation', 'Comedy', 'Documentary', 'Drama', 'Horror', 'Romance', 'Sci-Fi', 'Thriller'])
            ->mapWithKeys(fn ($name) => [$name => Genre::firstOrCreate(['name' => $name])]);

        // Fictional catalog for development.
        $movies = [
            ['The Last Lighthouse', 'Some lights are meant to be found.', 2024, 118, 'PG-13', 4000, ['Drama', 'Thriller'], true],
            ['Neon Monsoon', 'The city never sleeps. Neither does the rain.', 2025, 132, 'R', 5000, ['Sci-Fi', 'Action'], true],
            ['Baobab Kids', 'Big tree. Bigger adventure.', 2023, 94, 'G', 2000, ['Animation', 'Adventure', 'Comedy'], true],
            ['Salt & Saffron', 'A recipe for second chances.', 2022, 106, 'PG', 3000, ['Romance', 'Comedy'], false],
            ['Deep Signal', 'Something answered.', 2026, 141, 'PG-13', 5000, ['Sci-Fi', 'Thriller'], true],
            ['The Kilimanjaro Line', 'Every summit has a price.', 2021, 124, 'PG-13', 2500, ['Adventure', 'Drama'], false],
            ['Hollow Creek', 'Don\'t go past the bridge.', 2024, 99, 'R', 3000, ['Horror', 'Thriller'], false],
            ['Midnight Dala Dala', 'One bus. Twelve strangers. No stops.', 2025, 102, 'PG-13', 3500, ['Comedy', 'Action'], true],
            ['Paper Planets', 'Dream bigger than the sky.', 2020, 88, 'G', 1500, ['Animation', 'Sci-Fi'], false],
            ['Iron Tide', 'The ocean is rising. So are they.', 2023, 137, 'PG-13', 4000, ['Action', 'Sci-Fi'], false],
            ['Letters to Zanzibar', 'Love, sealed and delayed.', 2019, 112, 'PG', 2000, ['Romance', 'Drama'], false],
            ['The Quiet Herd', 'A year among the giants.', 2022, 85, 'G', 1000, ['Documentary'], false],
            ['Ghost Market', 'Everything is for sale. Even you.', 2026, 109, 'R', 4500, ['Horror'], false],
            ['Run, Amani, Run', 'Speed is in her blood.', 2021, 115, 'PG', 2500, ['Drama', 'Adventure'], false],
            ['Clockwork Heist', 'Timing is everything.', 2024, 121, 'PG-13', 3500, ['Action', 'Thriller', 'Comedy'], false],
            ['Coral Kingdom', 'Beneath the surface, a world at risk.', 2025, 92, 'G', 1500, ['Documentary', 'Adventure'], false],
            ['Static Hearts', 'Two frequencies. One love song.', 2023, 104, 'PG-13', 2500, ['Romance', 'Sci-Fi'], false],
            ['The Cellar Door', 'Some doors should stay closed.', 2020, 96, 'R', 2000, ['Horror', 'Thriller'], false],
        ];

        foreach ($movies as [$title, $tagline, $year, $minutes, $rating, $price, $movieGenres, $featured]) {
            $movie = Movie::firstOrCreate(['title' => $title], [
                'tagline' => $tagline,
                'synopsis' => "{$tagline} ".fake()->paragraph(5),
                'release_year' => $year,
                'duration_minutes' => $minutes,
                'age_rating' => $rating,
                'rating' => fake()->randomFloat(1, 5.8, 9.2),
                'country' => fake()->randomElement(['US', 'GB', 'TZ', 'KE', 'NG', 'ZA', 'KR', 'IN']),
                'director' => fake()->name(),
                'cast' => implode(', ', [fake()->name(), fake()->name(), fake()->name()]),
                'price_cents' => $price * 100, // TSh -> minor units
                'is_published' => true,
                'is_featured' => $featured,
            ]);
            $movie->genres()->sync(collect($movieGenres)->map(fn ($g) => $genres[$g]->id));
        }

        // Fictional series. Episodes have no video yet: add links or uploads in Admin → Episodes.
        $series = [
            ['Kariakoo Nights', 'The market closes at dusk. The deals don\'t.', 2025, 4500, ['Drama', 'Thriller'], [6, 4]],
            ['Safari Squad', 'Five rangers. One very big park.', 2024, 3000, ['Adventure', 'Comedy'], [8]],
        ];
        foreach ($series as [$title, $tagline, $year, $price, $seriesGenres, $seasons]) {
            $show = Movie::firstOrCreate(['title' => $title], [
                'type' => 'series',
                'tagline' => $tagline,
                'synopsis' => "{$tagline} ".fake()->paragraph(5),
                'release_year' => $year,
                'duration_minutes' => 45,
                'age_rating' => 'PG-13',
                'rating' => fake()->randomFloat(1, 6.5, 9.0),
                'country' => 'TZ',
                'director' => fake()->name(),
                'cast' => implode(', ', [fake()->name(), fake()->name(), fake()->name()]),
                'price_cents' => $price * 100,
                'is_published' => true,
                'is_featured' => false,
            ]);
            $show->genres()->sync(collect($seriesGenres)->map(fn ($g) => $genres[$g]->id));
            foreach ($seasons as $i => $count) {
                foreach (range(1, $count) as $n) {
                    $show->episodes()->firstOrCreate(['season' => $i + 1, 'number' => $n], [
                        'title' => ucwords(fake()->words(rand(2, 4), true)),
                        'duration_minutes' => rand(38, 55),
                    ]);
                }
            }
        }
    }
}
