<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            $this->artisan('catalog:import-drive', ['--file' => $path, '--price' => 3500])
                ->expectsOutputToContain('Movies: 3 created')
                ->expectsOutputToContain('Series: 2 created')
                ->expectsOutputToContain('Episodes: 4 created')
                ->assertSuccessful();

            $movie = Movie::where('title', '100 Yards')->firstOrFail();
            $this->assertSame(2024, $movie->release_year);
            $this->assertSame(350000, $movie->price_cents);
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
            $this->artisan('catalog:import-drive', ['--file' => $path])->assertSuccessful();

            $this->assertSame(3, Movie::where('type', 'movie')->count());
            $this->assertSame(2, Movie::where('type', 'series')->count());
            $this->assertSame(4, Episode::count());
        } finally {
            @unlink($path);
        }
    }
}
