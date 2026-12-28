<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Order;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_pages_render(): void
    {
        $movie = Movie::factory()->create(['is_featured' => true]);
        $movie->genres()->attach(Genre::factory()->create());

        $this->get('/')->assertOk()->assertSee($movie->title);
        $this->get('/movies')->assertOk()->assertSee($movie->title);
        $this->get(route('movies.show', $movie))->assertOk()->assertSee('Get a package to watch')->assertDontSee('Buy ·');
    }

    public function test_search_and_genre_filter(): void
    {
        $scifi = Genre::factory()->create(['name' => 'Sci-Fi']);
        $a = Movie::factory()->create(['title' => 'Deep Signal']);
        $a->genres()->attach($scifi);
        Movie::factory()->create(['title' => 'Salt And Saffron']);

        $this->get('/movies?q=signal')->assertSee('Deep Signal')->assertDontSee('Salt And Saffron');
        $this->get('/movies?genre=sci-fi')->assertSee('Deep Signal')->assertDontSee('Salt And Saffron');
    }

    public function test_unpublished_movies_are_hidden(): void
    {
        $movie = Movie::factory()->unpublished()->create();

        $this->get('/movies')->assertDontSee($movie->title);
        $this->get(route('movies.show', $movie))->assertNotFound();
        // Even subscribers can't watch drafts.
        $this->actingAs(User::factory()->subscribed()->create())->get(route('library.watch', $movie))->assertForbidden();
    }

    public function test_single_title_purchase_is_gone(): void
    {
        $movie = Movie::factory()->create();

        $this->post('/cart/'.$movie->id)->assertNotFound();
        $this->get('/cart')->assertNotFound();
        $this->get('/checkout')->assertNotFound();
    }

    public function test_only_viewers_with_an_active_package_can_stream_or_download(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/film.mp4', 'fake-video-bytes');
        $movie = Movie::factory()->create(['video_path' => 'videos/film.mp4']);

        // No package: no access, even for someone who bought this title back when single sales existed.
        $oldBuyer = User::factory()->create();
        $oldBuyer->library()->attach($movie);
        $this->actingAs($oldBuyer)->get(route('library.stream', $movie))->assertForbidden();
        $this->get(route('library.download', $movie))->assertForbidden();
        $this->get(route('movies.show', $movie))->assertSee('Get a package to watch');

        $this->actingAs(User::factory()->subscribed()->create());
        $this->get(route('movies.show', $movie))->assertSee('Watch now')->assertSee('Package active');
        $this->get(route('library.stream', $movie))->assertOk();
        $this->get(route('library.download', $movie))->assertOk()->assertDownload();
    }

    public function test_customers_cannot_see_other_customers_orders(): void
    {
        $order = Order::create(['user_id' => User::factory()->create()->id, 'total_cents' => 100, 'currency' => 'USD']);

        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertNotFound();
    }

    public function test_admin_area_is_restricted(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_admin_can_create_movie_with_uploads(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $genre = Genre::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.movies.store'), [
            'title' => 'Brand New Film',
            'synopsis' => 'A story.',
            'release_year' => 2026,
            'duration_minutes' => 100,
            'age_rating' => 'PG',
            'genres' => [$genre->id],
            'is_published' => '1',
            'poster' => UploadedFile::fake()->create('poster.jpg', 50, 'image/jpeg'),
            'video' => UploadedFile::fake()->create('film.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('admin.movies.index'));

        $movie = Movie::where('title', 'Brand New Film')->firstOrFail();
        $this->assertSame('brand-new-film-2026', $movie->slug);
        $this->assertTrue($movie->genres->contains($genre));
        Storage::disk('public')->assertExists($movie->poster_path);
        Storage::disk('local')->assertExists($movie->video_path);
    }

    public function test_admin_can_upload_and_remove_a_trailer(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $movie = Movie::factory()->create(['trailer_url' => null]);
        $fields = $movie->only(['title', 'synopsis', 'release_year', 'duration_minutes', 'age_rating']) + ['is_published' => '1'];

        $this->get(route('movies.show', $movie))->assertDontSee('id="trailer"', false);

        $this->actingAs($admin)->put(route('admin.movies.update', $movie), $fields + [
            'trailer' => UploadedFile::fake()->create('trailer.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('admin.movies.index'));

        $path = $movie->fresh()->trailer_path;
        Storage::disk('public')->assertExists($path);
        $this->get(route('movies.show', $movie))->assertSee('id="trailer"', false)->assertSee($path);

        $this->actingAs($admin)->put(route('admin.movies.update', $movie), $fields + ['remove_trailer' => '1']);

        $this->assertNull($movie->fresh()->trailer_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_can_use_video_links_instead_of_uploads(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('local')->put('videos/old.mp4', 'bytes');
        $admin = User::factory()->admin()->create();
        $movie = Movie::factory()->create(['video_path' => 'videos/old.mp4']);
        $fields = $movie->only(['title', 'synopsis', 'release_year', 'duration_minutes', 'age_rating']) + ['is_published' => '1'];

        $this->actingAs($admin)->put(route('admin.movies.update', $movie), $fields + [
            'trailer_source' => 'link', 'trailer_url' => 'https://vimeo.com/76979871',
            'video_source' => 'link', 'video_url' => 'https://cdn.example.com/films/full.mp4',
        ])->assertRedirect(route('admin.movies.index'));

        $movie->refresh();
        $this->assertNull($movie->video_path);
        Storage::disk('local')->assertMissing('videos/old.mp4');
        $this->get(route('movies.show', $movie))->assertSee('https://player.vimeo.com/video/76979871', false);

        $this->actingAs(User::factory()->subscribed()->create())->get(route('library.watch', $movie))->assertSee('https://cdn.example.com/films/full.mp4', false);

        // A link we can't play is rejected.
        $this->actingAs($admin)->put(route('admin.movies.update', $movie), $fields + [
            'video_source' => 'link', 'video_url' => 'https://example.com/some-page',
        ])->assertSessionHasErrors('video_url');
    }

    public function test_admin_can_watch_every_movie_without_buying(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/film.mp4', 'fake-video-bytes');
        $movie = Movie::factory()->create(['video_path' => 'videos/film.mp4', 'is_published' => false]);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('library.index'))->assertSee($movie->title);
        $this->get(route('movies.show', $movie))->assertSee('Admin access');
        $this->get(route('library.stream', $movie))->assertOk();
        $this->get(route('library.download', $movie))->assertOk();
    }

    public function test_admin_can_create_a_series_and_add_episodes(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.movies.store'), [
            'type' => 'series', 'title' => 'Kariakoo Nights', 'synopsis' => 'Market drama.',
            'release_year' => 2025, 'duration_minutes' => 45, 'age_rating' => 'PG', 'is_published' => '1',
        ])->assertRedirect();
        $series = Movie::where('title', 'Kariakoo Nights')->firstOrFail();
        $this->assertTrue($series->isSeries());

        // One episode from an upload…
        $this->post(route('admin.movies.episodes.store', $series), [
            'season' => 1, 'number' => 1, 'title' => 'Opening Bell',
            'video' => UploadedFile::fake()->create('ep1.mp4', 100, 'video/mp4'),
        ])->assertSessionHasNoErrors();
        // …then many from links, numbered after it.
        $this->post(route('admin.movies.episodes.bulk', $series), [
            'season' => 1, 'links' => "https://youtu.be/dQw4w9WgXcQ\nhttps://vimeo.com/76979871",
        ])->assertSessionHasNoErrors();

        $episodes = $series->episodes()->get();
        $this->assertSame([1, 2, 3], $episodes->pluck('number')->all());
        Storage::disk('local')->assertExists($episodes[0]->video_path);
        $this->assertSame('https://vimeo.com/76979871', $episodes[2]->video_url);

        // Duplicate numbers and unplayable links are rejected.
        $this->post(route('admin.movies.episodes.store', $series), ['season' => 1, 'number' => 2, 'video_source' => 'link', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertSessionHasErrors('number');
        $this->post(route('admin.movies.episodes.bulk', $series), ['season' => 2, 'links' => 'https://example.com/nope'])
            ->assertSessionHasErrors('links');
        $this->assertSame(3, $series->episodes()->count());
    }

    public function test_a_package_unlocks_every_episode_of_a_series(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('episodes/e1.mp4', 'bytes');
        $series = Movie::factory()->series()->create();
        $ep1 = $series->episodes()->create(['season' => 1, 'number' => 1, 'title' => 'Pilot Night', 'video_path' => 'episodes/e1.mp4']);
        $ep2 = $series->episodes()->create(['season' => 1, 'number' => 2, 'title' => 'Second Wind', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
        $other = Movie::factory()->series()->create();
        $foreign = $other->episodes()->create(['season' => 1, 'number' => 1, 'video_path' => 'episodes/e1.mp4']);

        $this->get(route('movies.show', $series))->assertSee('Pilot Night')->assertSee('2 episodes');
        $this->get('/movies?type=series')->assertSee($series->title);
        $this->get('/movies?type=movie')->assertDontSee($series->title);

        $viewer = User::factory()->create();
        $this->actingAs($viewer)->get(route('library.episodes.stream', [$series, $ep1]))->assertForbidden();

        $viewer->subscriptions()->create(['package_name' => 'Weekly', 'starts_at' => now(), 'ends_at' => now()->addWeek()]);
        $this->get(route('library.watch', $series))->assertOk()->assertSee('Pilot Night')->assertSee('Next: S1 · E2');
        $this->get(route('library.watch', [$series, 'episode' => $ep2->id]))->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
        $this->get(route('library.episodes.stream', [$series, $ep1]))->assertOk();
        $this->get(route('library.episodes.download', [$series, $ep1]))->assertDownload();
        // An episode can't be reached through another series' URL.
        $this->get(route('library.episodes.stream', [$series, $foreign]))->assertNotFound();
    }

    public function test_dashboard_shows_available_and_collected_balance(): void
    {
        $admin = User::factory()->admin()->create();
        foreach ([[500000, Order::PAID], [300000, Order::PAID], [900000, Order::PENDING]] as [$cents, $status]) {
            Order::create(['user_id' => $admin->id, 'status' => $status, 'total_cents' => $cents, 'currency' => 'TZS']);
        }
        $this->actingAs($admin);

        // Collected = paid orders only (TSh 8,000); nothing withdrawn yet.
        $this->get(route('admin.dashboard'))->assertSeeInOrder(['Available balance', 'TSh 8,000', 'Total collected', 'TSh 8,000']);

        $this->post(route('admin.withdrawals.store'), ['amount' => '3000', 'method' => 'M-Pesa'])->assertSessionHasNoErrors();
        $this->get(route('admin.dashboard'))->assertSeeInOrder(['Available balance', 'TSh 5,000', 'Total collected', 'TSh 8,000', 'TSh 3,000 withdrawn']);

        // Can't take out more than is available.
        $this->post(route('admin.withdrawals.store'), ['amount' => '6000'])->assertSessionHasErrors('amount');
        $this->assertSame(1, Withdrawal::count());

        // Customers can't reach it.
        $this->actingAs(User::factory()->create())->get(route('admin.withdrawals.index'))->assertForbidden();
    }

    public function test_admin_can_quick_edit_movie_title_and_categories(): void
    {
        $admin = User::factory()->admin()->create();
        $movie = Movie::factory()->create(['title' => 'Old Title']);
        $old = Genre::factory()->create(['name' => 'Action']);
        $new = Genre::factory()->create(['name' => 'Drama']);
        $movie->genres()->attach($old);

        $this->actingAs($admin)->put(route('admin.movies.quick-update', $movie), [
            'title' => 'New Title',
            'genres' => [$new->id],
        ])->assertRedirect();

        $movie->refresh();
        $this->assertSame('New Title', $movie->title);
        $this->assertSame([$new->id], $movie->genres->pluck('id')->all());

        $this->get(route('admin.movies.index'))->assertOk()->assertSee('Quick edit')->assertSee('Categories');
        $this->get(route('admin.movies.index', ['genre' => $new->slug]))->assertSee('New Title');

        $this->actingAs(User::factory()->create())->put(route('admin.movies.quick-update', $movie), [
            'title' => 'Hacked',
        ])->assertForbidden();
    }

    public function test_deleting_a_purchased_movie_unpublishes_instead(): void
    {
        $movie = Movie::factory()->create();
        User::factory()->create()->library()->attach($movie);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.movies.destroy', $movie));

        $this->assertFalse($movie->fresh()->is_published);
    }

    public function test_register_and_login(): void
    {
        $this->post('/register', [
            'name' => 'Jane', 'email' => 'jane@example.com',
            'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123',
        ])->assertRedirect('/');
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'secret-pass-123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_ranking_orders_by_rating_and_views(): void
    {
        $low = Movie::factory()->create(['title' => 'Low Rated', 'rating' => 5.1]);
        $high = Movie::factory()->create(['title' => 'High Rated', 'rating' => 9.4]);

        // Opening the player counts a view, once per viewer every 6 hours.
        $viewer = User::factory()->subscribed()->create();
        $this->actingAs($viewer)->get(route('library.watch', $low));
        $this->get(route('library.watch', $low));
        $this->assertSame(1, $low->fresh()->views_count);
        $this->actingAs(User::factory()->subscribed()->create())->get(route('library.watch', $low));
        $this->assertSame(2, $low->fresh()->views_count);

        $this->get('/ranking')->assertOk()->assertSeeInOrder(['High Rated', 'Low Rated']);
        $this->get('/ranking?tab=popular')->assertOk()->assertSeeInOrder(['Low Rated', 'High Rated'])->assertSee('2 views');
        $this->get('/movies?sort=rating')->assertOk()->assertSeeInOrder(['High Rated', 'Low Rated']);
        $this->get('/movies?sort=popular')->assertOk()->assertSeeInOrder(['Low Rated', 'High Rated']);
    }
}
