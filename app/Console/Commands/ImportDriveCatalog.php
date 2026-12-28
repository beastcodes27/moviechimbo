<?php

namespace App\Console\Commands;

use App\Models\Movie;
use App\Support\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ImportDriveCatalog extends Command
{
    protected $signature = 'catalog:import-drive
        {--file= : Local path to the catalog markdown (instead of downloading)}
        {--url= : Catalog download URL}
        {--price=3500 : Price in shop currency for each title}
        {--no-thumbnails : Skip downloading thumbnails/posters from Google Drive}';

    protected $description = 'Import movies, series and episodes from the public NetAfrica Google Drive catalog';

    private const DEFAULT_URL = 'https://drive.google.com/uc?export=download&id=1SIoin8GahIDNfaLvhmA26AXpigvYqxaR';

    private int $thumbnails = 0;

    public function handle(): int
    {
        $markdown = $this->loadCatalog();
        if ($markdown === null) {
            return self::FAILURE;
        }

        $this->thumbnails = 0;
        $priceCents = Money::toCents((float) $this->option('price'));

        [$moviesSection, $seriesSection] = $this->splitSections($markdown);

        $movieStats = $this->importMovies($moviesSection, $priceCents);
        $seriesStats = $this->importSeries($seriesSection, $priceCents);

        $this->info("Movies: {$movieStats['created']} created, {$movieStats['existing']} already existed.");
        $this->info("Series: {$seriesStats['created']} created, {$seriesStats['existing']} already existed.");
        $this->info("Episodes: {$seriesStats['episodes_created']} created, {$seriesStats['episodes_updated']} updated.");
        $this->info("Thumbnails: {$this->thumbnails} downloaded.");

        return self::SUCCESS;
    }

    private function loadCatalog(): ?string
    {
        $file = $this->option('file');
        if ($file) {
            if (! is_file($file) || ! is_readable($file)) {
                $this->error("Cannot read catalog file [{$file}].");

                return null;
            }

            return (string) file_get_contents($file);
        }

        $url = $this->option('url') ?: self::DEFAULT_URL;
        $this->info("Downloading catalog from {$url}…");

        try {
            $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->timeout(120)
                ->get($url);
        } catch (\Throwable $e) {
            $this->error('Download failed: '.$e->getMessage());

            return null;
        }

        if (! $response->successful() || trim($response->body()) === '') {
            $this->error('Download failed with HTTP '.$response->status().'.');

            return null;
        }

        return $response->body();
    }

    /** @return array{0: string, 1: string} */
    private function splitSections(string $markdown): array
    {
        $moviesPos = strpos($markdown, '## Movies');
        $seriesPos = strpos($markdown, '## Series');

        $movies = $moviesPos === false ? '' : substr($markdown, $moviesPos, $seriesPos === false ? null : $seriesPos - $moviesPos);
        $series = $seriesPos === false ? '' : substr($markdown, $seriesPos);

        return [$movies, $series];
    }

    /** @return array{created: int, existing: int} */
    private function importMovies(string $section, int $priceCents): array
    {
        preg_match_all(
            '/\*\*movie name:\*\*\s*(.+?)\s*\n\s*\*\*public video url:\*\*\s*(\S+)/u',
            $section,
            $matches,
            PREG_SET_ORDER,
        );

        $stats = ['created' => 0, 'existing' => 0];

        foreach ($matches as [, $rawTitle, $url]) {
            [$title, $year] = $this->cleanTitle($rawTitle);

            $movie = Movie::firstOrCreate(
                ['type' => 'movie', 'title' => $title, 'release_year' => $year],
                [
                    'synopsis' => $this->synopsis($title),
                    'duration_minutes' => 100,
                    'age_rating' => 'PG',
                    'price_cents' => $priceCents,
                    'video_url' => trim($url),
                    'is_published' => true,
                    'is_featured' => false,
                ],
            );

            $movie->wasRecentlyCreated ? $stats['created']++ : $stats['existing']++;
            $this->syncThumbnail($movie, trim($url));
        }

        return $stats;
    }

    /** @return array{created: int, existing: int, episodes_created: int, episodes_updated: int} */
    private function importSeries(string $section, int $priceCents): array
    {
        $stats = ['created' => 0, 'existing' => 0, 'episodes_created' => 0, 'episodes_updated' => 0];
        $blocks = preg_split('/^###\s+/m', $section) ?: [];
        array_shift($blocks);

        foreach ($blocks as $block) {
            if (! preg_match('/^\d+\.\s+(.+?)\s+\((\d+)\s+episodes\/parts\)/u', $block, $heading)) {
                continue;
            }

            [$title, $year] = $this->cleanTitle($heading[1]);

            $series = Movie::firstOrCreate(
                ['type' => 'series', 'title' => $title, 'release_year' => $year],
                [
                    'synopsis' => $this->synopsis($title),
                    'duration_minutes' => 45,
                    'age_rating' => 'PG',
                    'price_cents' => $priceCents,
                    'is_published' => true,
                    'is_featured' => false,
                ],
            );

            $series->wasRecentlyCreated ? $stats['created']++ : $stats['existing']++;

            preg_match_all(
                '/\*\*series name\/episode:\*\*\s*(.+?)\s*\n\s*\*\*series no:\*\*\s*(.+?)\s*\n\s*\*\*url:\*\*\s*(\S+)/u',
                $block,
                $episodes,
                PREG_SET_ORDER,
            );

            $fallbackNumber = 1;
            $thumbnailUrl = null;
            foreach ($episodes as [, , $rawNo, $url]) {
                $thumbnailUrl ??= trim($url);
                [$season, $number, $episodeTitle] = $this->parseEpisodeNumber(trim($rawNo), $fallbackNumber++);

                $episode = $series->episodes()->updateOrCreate(
                    ['season' => $season, 'number' => $number],
                    ['title' => $episodeTitle, 'video_url' => trim($url)],
                );

                $episode->wasRecentlyCreated ? $stats['episodes_created']++ : $stats['episodes_updated']++;
            }

            $this->syncThumbnail($series, $thumbnailUrl);
        }

        return $stats;
    }

    /** Download a Google Drive video thumbnail once, keeping any poster an admin already uploaded. */
    private function syncThumbnail(Movie $movie, ?string $videoUrl): void
    {
        if ($this->option('no-thumbnails') || filled($movie->poster_path) || ! $videoUrl) {
            return;
        }

        $driveId = $this->driveFileId($videoUrl);
        if (! $driveId) {
            return;
        }

        $url = 'https://drive.google.com/thumbnail?id='.urlencode($driveId).'&sz=w1000';

        try {
            $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0'])->timeout(30)->get($url);
        } catch (\Throwable) {
            return;
        }

        if (! $response->successful()) {
            return;
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > 5 * 1024 * 1024) {
            return;
        }

        $extension = match (true) {
            str_starts_with($body, "\xFF\xD8\xFF") => 'jpg',
            str_starts_with($body, "\x89PNG\r\n\x1A\n") => 'png',
            str_starts_with($body, 'RIFF') && substr($body, 8, 4) === 'WEBP' => 'webp',
            default => null,
        };

        if (! $extension) {
            return;
        }

        $path = "posters/drive-{$movie->id}.{$extension}";
        Storage::disk('public')->put($path, $body);
        $movie->update(['poster_path' => $path]);
        $this->thumbnails++;
    }

    private function driveFileId(string $url): ?string
    {
        if (preg_match('~drive\.google\.com/file/d/([A-Za-z0-9_-]+)~', $url, $match)) {
            return $match[1];
        }

        if (preg_match('~drive\.google\.com/(?:open|uc)\?(?:[^#]*&)?id=([A-Za-z0-9_-]+)~', $url, $match)) {
            return $match[1];
        }

        return null;
    }

    /** @return array{0: string, 1: int} */
    private function cleanTitle(string $raw): array
    {
        $raw = trim($raw);
        $year = null;

        if (preg_match('/\((\d{4})\)/u', $raw, $m) && (int) $m[1] >= 1900) {
            $year = (int) $m[1];
            $raw = preg_replace('/\s*\(\d{4}\)\s*/u', ' ', $raw);
        }

        $title = preg_replace('/\s+/u', ' ', $raw);
        $title = preg_replace('/\s+,/u', ',', $title);
        $title = trim($title, " ,-\t\n\r\0\x0B");

        return [$title, $year ?? (int) now()->year];
    }

    /** @return array{0: int, 1: int, 2: ?string} */
    private function parseEpisodeNumber(string $raw, int $fallback): array
    {
        if (preg_match('/S(\d+)\s*E(\d+)/i', $raw, $m)) {
            return [(int) $m[1], (int) $m[2], null];
        }

        if (preg_match('/Part\s*(\d+)/i', $raw, $m)) {
            return [1, (int) $m[1], 'Part '.(int) $m[1]];
        }

        if (preg_match('/(\d+)/', $raw, $m)) {
            return [1, (int) $m[1], null];
        }

        return [1, $fallback, null];
    }

    private function synopsis(string $title): string
    {
        $shop = config('shop.name', 'MovieChimbo');

        return "Watch {$title} on {$shop}. Buy once and stream or download it from your library.";
    }
}
