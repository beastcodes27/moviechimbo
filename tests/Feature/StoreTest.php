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
        $this->get(route('movies.show', $movie))->assertOk()->assertSee($movie->price);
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
        $this->post(route('cart.store', $movie))->assertNotFound();
    }

    public function test_checkout_requires_login(): void
    {
        $this->get(route('checkout.create'))->assertRedirect(route('login'));
    }

    public function test_full_purchase_flow_adds_movie_to_library(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['price_cents' => 1299]);

        $this->actingAs($user)->post(route('cart.store', $movie));
        $this->get(route('cart.index'))->assertSee($movie->title);

        $response = $this->post(route('checkout.store'), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame(1299, $order->total_cents);
        $this->assertTrue($user->owns($movie));
        $this->get(route('library.index'))->assertSee($movie->title);
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_declined_payment_does_not_grant_access(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($user)->post(route('cart.store', $movie));
        $this->from(route('checkout.create'))->post(route('checkout.store'), [
            'card_name' => 'Test User',
            'card_number' => '4000 0000 0000 0002',
        ])->assertSessionHasErrors('payment');

        $this->assertSame(Order::FAILED, Order::first()->status);
        $this->assertFalse($user->owns($movie));
    }

    public function test_price_comes_from_database_not_request(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['price_cents' => 1499]);

        $this->actingAs($user)->post(route('cart.store', $movie));
        $this->post(route('checkout.store'), [
            'card_name' => 'X', 'card_number' => '4242424242424242', 'total_cents' => 1,
        ]);

        $this->assertSame(1499, Order::first()->total_cents);
    }

    public function test_already_owned_movies_are_not_charged_again(): void
    {
        $user = User::factory()->create();
        [$owned, $new] = Movie::factory()->count(2)->create(['price_cents' => 1000]);
        $user->library()->attach($owned);

        $this->actingAs($user)->post(route('cart.store', $new));
        $this->withSession(['cart.movie_ids' => [$owned->id, $new->id]])
            ->post(route('checkout.store'), ['card_name' => 'X', 'card_number' => '4242424242424242']);

        $this->assertSame(1000, Order::first()->total_cents);
    }

    public function test_only_owners_can_stream_or_download(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/film.mp4', 'fake-video-bytes');
        $movie = Movie::factory()->create(['video_path' => 'videos/film.mp4']);
        $owner = User::factory()->create();
        $owner->library()->attach($movie);

        $this->actingAs(User::factory()->create())
            ->get(route('library.stream', $movie))->assertForbidden();
        $this->get(route('library.download', $movie))->assertForbidden();

        $this->actingAs($owner)->get(route('library.stream', $movie))->assertOk();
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
            'price' => '3500',
            'genres' => [$genre->id],
            'is_published' => '1',
            'poster' => UploadedFile::fake()->create('poster.jpg', 50, 'image/jpeg'),
            'video' => UploadedFile::fake()->create('film.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('admin.movies.index'));

        $movie = Movie::where('title', 'Brand New Film')->firstOrFail();
        $this->assertSame(350000, $movie->price_cents);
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
        $fields = $movie->only(['title', 'synopsis', 'release_year', 'duration_minutes', 'age_rating']) + ['price' => '3500', 'is_published' => '1'];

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
        $fields = $movie->only(['title', 'synopsis', 'release_year', 'duration_minutes', 'age_rating']) + ['price' => '3500', 'is_published' => '1'];

        $this->actingAs($admin)->put(route('admin.movies.update', $movie), $fields + [
            'trailer_source' => 'link', 'trailer_url' => 'https://vimeo.com/76979871',
            'video_source' => 'link', 'video_url' => 'https://cdn.example.com/films/full.mp4',
        ])->assertRedirect(route('admin.movies.index'));

        $movie->refresh();
        $this->assertNull($movie->video_path);
        Storage::disk('local')->assertMissing('videos/old.mp4');
        $this->get(route('movies.show', $movie))->assertSee('https://player.vimeo.com/video/76979871', false);

        $buyer = User::factory()->create();
        $buyer->library()->attach($movie);
        $this->actingAs($buyer)->get(route('library.watch', $movie))->assertSee('https://cdn.example.com/films/full.mp4', false);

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
            'release_year' => 2025, 'duration_minutes' => 45, 'age_rating' => 'PG', 'price' => '4500', 'is_published' => '1',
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

    public function test_buying_a_series_unlocks_every_episode(): void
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

        $buyer = User::factory()->create();
        $this->actingAs($buyer)->get(route('library.episodes.stream', [$series, $ep1]))->assertForbidden();

        $buyer->library()->attach($series);
        $this->get(route('library.watch', $series))->assertOk()->assertSee('Pilot Night')->assertSee('Next: S1 · E2');
        $this->get(route('library.watch', [$series, 'episode' => $ep2->id]))->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
        $this->get(route('library.episodes.stream', [$series, $ep1]))->assertOk();
        $this->get(route('library.episodes.download', [$series, $ep1]))->assertDownload();
        // An episode can't be reached through a series the buyer owns.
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

    public function test_ranking_orders_by_rating_and_sales(): void
    {
        $low = Movie::factory()->create(['title' => 'Low Rated', 'rating' => 5.1]);
        $high = Movie::factory()->create(['title' => 'High Rated', 'rating' => 9.4]);
        User::factory()->create()->library()->attach($low);

        $this->get('/ranking')->assertOk()->assertSeeInOrder(['High Rated', 'Low Rated']);
        $this->get('/ranking?tab=bestsellers')->assertOk()->assertSeeInOrder(['Low Rated', 'High Rated']);
        $this->get('/movies?sort=rating')->assertOk()->assertSeeInOrder(['High Rated', 'Low Rated']);
    }
}
