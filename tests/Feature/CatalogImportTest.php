<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_movies_series_and_episodes_from_the_catalog(): void
    {
        $catalog = <<<'MD'
# NetAfrica Movies & Series — Public Google Drive Catalog

## Movies (3)

1. **movie name:** 100 Yards (2024)  
   **public video url:** https://drive.google.com/file/d/100yards111/view?usp=sharing

2. **movie name:** A Tiro Limpio (2026), BABU DJ  
   **public video url:** https://drive.google.com/file/d/atirolimpio22/view?usp=sharing

3. **movie name:** 12 Hours  
   **public video url:** https://drive.google.com/file/d/twelvehours3/view?usp=sharing

## Series & Multi-Part Movies (2)

### 1. 24 TV Series (2 episodes/parts)

- **series name/episode:** 24 TV Series - S01E01  
  **series no:** S01E01  
  **url:** https://drive.google.com/file/d/24episode01/view?usp=sharing

- **series name/episode:** 24 TV Series - S02E04  
  **series no:** S02E04  
  **url:** https://drive.google.com/file/d/24episode04/view?usp=sharing

### 2. Alienoid (2 episodes/parts)

- **series name/episode:** Alienoid Part 1  
  **series no:** Part 1  
  **url:** https://drive.google.com/file/d/alienoidpart1/view?usp=sharing

- **series name/episode:** Alienoid Part 2  
  **series no:** Part 2  
  **url:** https://drive.google.com/file/d/alienoidpart2/view?usp=sharing
MD;

        $path = tempnam(sys_get_temp_dir(), 'catalog');
        file_put_contents($path, $catalog);

        try {
            $this->artisan('catalog:import-drive', ['--file' => $path, '--no-thumbnails' => true])
                ->expectsOutputToContain('Movies: 3 created')
                ->expectsOutputToContain('Series: 2 created')
                ->expectsOutputToContain('Episodes: 4 created')
                ->assertSuccessful();

            $movie = Movie::where('title', '100 Yards')->firstOrFail();
            $this->assertSame(2024, $movie->release_year);
            $this->assertSame('https://drive.google.com/file/d/100yards111/view?usp=sharing', $movie->video_url);
            $this->assertSame('https://drive.google.com/file/d/100yards111/preview', $movie->video_source->src);

            $this->assertDatabaseHas('movies', ['title' => 'A Tiro Limpio, BABU DJ', 'release_year' => 2026]);
            $this->assertDatabaseHas('movies', ['title' => '12 Hours', 'release_year' => (int) now()->year]);

            $series = Movie::where('title', '24 TV Series')->firstOrFail();
            $this->assertTrue($series->isSeries());
            $this->assertSame(2, Episode::where('movie_id', $series->id)->count());
            $this->assertDatabaseHas('episodes', ['movie_id' => $series->id, 'season' => 2, 'number' => 4]);

            $alienoid = Movie::where('title', 'Alienoid')->firstOrFail();
            $this->assertDatabaseHas('episodes', ['movie_id' => $alienoid->id, 'season' => 1, 'number' => 2, 'title' => 'Part 2']);

            // Running it again updates episodes without duplicating anything.
            $this->artisan('catalog:import-drive', ['--file' => $path, '--no-thumbnails' => true])->assertSuccessful();

            $this->assertSame(3, Movie::where('type', 'movie')->count());
            $this->assertSame(2, Movie::where('type', 'series')->count());
            $this->assertSame(4, Episode::count());
        } finally {
            @unlink($path);
        }
    }

    public function test_it_fetches_drive_thumbnails_for_new_and_existing_titles(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://drive.google.com/thumbnail?id=100yards111&sz=w1000' => Http::response("\xFF\xD8\xFF\xE0fake-jpeg", 200, ['Content-Type' => 'image/jpeg']),
            'https://drive.google.com/thumbnail?id=existing222&sz=w1000' => Http::response("\xFF\xD8\xFF\xE0fake-jpeg", 200, ['Content-Type' => 'image/jpeg']),
            'https://drive.google.com/thumbnail?id=broken444&sz=w1000' => Http::response('not an image', 500),
            'https://drive.google.com/thumbnail?id=24episode01&sz=w1000' => Http::response("\x89PNG\r\n\x1A\nfake-png", 200, ['Content-Type' => 'image/png']),
            'https://drive.google.com/thumbnail?id=24episode02&sz=w1000' => Http::response("\xFF\xD8\xFF\xE0fake-jpeg-2", 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $existing = Movie::factory()->create(['title' => 'Existing Film', 'release_year' => 2025, 'poster_path' => null]);
        $manual = Movie::factory()->create(['title' => 'Manual Poster', 'release_year' => 2026, 'poster_path' => 'posters/custom.jpg']);

        $catalog = <<<'MD'
## Movies (4)

1. **movie name:** 100 Yards (2024)  
   **public video url:** https://drive.google.com/file/d/100yards111/view?usp=sharing

2. **movie name:** Existing Film (2025)  
   **public video url:** https://drive.google.com/file/d/existing222/view?usp=sharing

3. **movie name:** Manual Poster (2026)  
   **public video url:** https://drive.google.com/file/d/manual333/view?usp=sharing

4. **movie name:** Broken Thumb (2024)  
   **public video url:** https://drive.google.com/file/d/broken444/view?usp=sharing

## Series & Multi-Part Movies (1)

### 1. 24 TV Series (2 episodes/parts)

- **series name/episode:** 24 TV Series - S01E01  
  **series no:** S01E01  
  **url:** https://drive.google.com/file/d/24episode01/view?usp=sharing

- **series name/episode:** 24 TV Series - S01E02  
  **series no:** S01E02  
  **url:** https://drive.google.com/file/d/24episode02/view?usp=sharing
MD;

        $path = tempnam(sys_get_temp_dir(), 'catalog');
        file_put_contents($path, $catalog);

        try {
            $this->artisan('catalog:import-drive', ['--file' => $path])
                ->expectsOutputToContain('Thumbnails: 4 downloaded.')
                ->assertSuccessful();

            $movie = Movie::where('title', '100 Yards')->firstOrFail();
            $this->assertStringEndsWith('.jpg', $movie->poster_path);
            Storage::disk('public')->assertExists($movie->poster_path);

            $existing->refresh();
            $this->assertStringEndsWith('.jpg', $existing->poster_path);
            Storage::disk('public')->assertExists($existing->poster_path);

            $this->assertSame('posters/custom.jpg', $manual->fresh()->poster_path);
            $this->assertNull(Movie::where('title', 'Broken Thumb')->value('poster_path'));

            // Every episode gets its own still; the series poster reuses the first one instead of downloading it again.
            $series = Movie::where('title', '24 TV Series')->firstOrFail();
            [$ep1, $ep2] = $series->episodes()->orderBy('number')->get();
            $this->assertStringEndsWith('.png', $ep1->thumbnail_path);
            $this->assertStringEndsWith('.jpg', $ep2->thumbnail_path);
            Storage::disk('public')->assertExists([$ep1->thumbnail_path, $ep2->thumbnail_path]);
            $this->assertStringEndsWith('.png', $series->poster_path);
            $this->assertSame(Storage::disk('public')->get($ep1->thumbnail_path), Storage::disk('public')->get($series->poster_path));

            Http::assertSentCount(5);
            Http::assertNotSent(fn ($request) => str_contains($request->url(), 'manual333'));

            // Thumbnails show on the watch page.
            $this->actingAs(User::factory()->subscribed()->create())
                ->get(route('library.watch', [$series, 'episode' => $ep2->id]))
                ->assertSee($ep1->thumbnail_url)->assertSee($ep2->thumbnail_url);

            // Running again only retries what's still missing.
            $this->artisan('catalog:import-drive', ['--file' => $path])
                ->expectsOutputToContain('Thumbnails: 0 downloaded.')
                ->assertSuccessful();
            Http::assertSentCount(6); // just the broken one, again
        } finally {
            @unlink($path);
        }
    }
}
