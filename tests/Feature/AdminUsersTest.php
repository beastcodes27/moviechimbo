<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_browsing_are_tracked(): void
    {
        $user = User::factory()->create(['email' => 'track@example.com']);
        $this->assertNull($user->last_login_at);

        $this->post('/login', ['email' => 'track@example.com', 'password' => 'password']);
        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $firstSeen = $user->last_seen_at;

        // Seen again within 5 minutes: no extra write. After 5 minutes: updated.
        $this->travel(2)->minutes();
        $this->get('/');
        $this->assertEquals($firstSeen, $user->fresh()->last_seen_at);
        $this->travel(4)->minutes();
        $this->get('/');
        $this->assertTrue($user->fresh()->last_seen_at->gt($firstSeen));
    }

    public function test_admin_can_filter_search_and_open_users(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Boss']);
        $buyer = User::factory()->create(['name' => 'Paying Pendo', 'last_seen_at' => now()]);
        $waiting = User::factory()->create(['name' => 'Waiting Wambui', 'last_seen_at' => now()->subDays(40), 'created_at' => now()->subDays(60)]);
        $browser = User::factory()->create(['name' => 'Browsing Baraka']);

        $movie = Movie::factory()->create(['title' => 'Kilimanjaro Nights']);
        $paid = Order::create(['user_id' => $buyer->id, 'status' => Order::PENDING, 'total_cents' => 350000, 'currency' => 'TZS']);
        $paid->items()->create(['movie_id' => $movie->id, 'title' => $movie->title, 'price_cents' => 350000]);
        $paid->markPaid('T1');
        Order::create(['user_id' => $waiting->id, 'status' => Order::PENDING, 'total_cents' => 200000, 'currency' => 'TZS']);

        $this->actingAs($admin);
        $this->get(route('admin.users.index', ['filter' => 'customers']))
            ->assertOk()->assertSee('Paying Pendo')->assertSee('TSh 3,500')->assertDontSee('Waiting Wambui')->assertDontSee('Browsing Baraka');
        $this->get(route('admin.users.index', ['filter' => 'no_purchases']))
            ->assertSee('Waiting Wambui')->assertSee('Browsing Baraka')->assertDontSee('Paying Pendo');
        $this->get(route('admin.users.index', ['filter' => 'pending']))->assertSee('Waiting Wambui')->assertDontSee('Browsing Baraka');
        $this->get(route('admin.users.index', ['filter' => 'inactive']))->assertSee('Waiting Wambui')->assertDontSee('Paying Pendo');
        $this->get(route('admin.users.index', ['q' => 'baraka']))->assertSee('Browsing Baraka')->assertDontSee('Paying Pendo');
        $this->get(route('admin.users.index', ['sort' => 'top_spenders']))->assertSeeInOrder(['Paying Pendo', 'Waiting Wambui']);

        $this->get(route('admin.users.show', $buyer))->assertOk()->assertSee('Kilimanjaro Nights')->assertSee($paid->reference)->assertSee('TSh 3,500');

        $this->actingAs($browser)->get(route('admin.users.index'))->assertForbidden();
    }
}
