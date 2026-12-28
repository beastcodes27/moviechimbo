<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Order;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_subscription_packages(): void
    {
        $this->get(route('admin.packages.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.packages.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Subscription packages');

        $this->post(route('admin.packages.store'), [
            'name' => 'Monthly Pass',
            'description' => 'All titles for a month',
            'price' => '3500',
            'duration_days' => 30,
            'is_active' => '1',
        ])->assertRedirect(route('admin.packages.index'));

        $package = SubscriptionPackage::firstOrFail();
        $this->assertSame(350000, $package->price_cents);
        $this->assertTrue($package->is_active);
        $this->assertSame('1 month', $package->duration);

        $this->get(route('admin.packages.index'))
            ->assertSee('Monthly Pass')
            ->assertSee('TSh 3,500');

        $this->put(route('admin.packages.update', $package), [
            'name' => 'Weekly Pass',
            'description' => '',
            'price' => '1500',
            'duration_days' => 7,
        ])->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertSame('Weekly Pass', $package->name);
        $this->assertSame(150000, $package->price_cents);
        $this->assertSame('1 week', $package->duration);
        $this->assertFalse($package->is_active);

        $this->delete(route('admin.packages.destroy', $package))->assertRedirect();
        $this->assertDatabaseMissing('subscription_packages', ['id' => $package->id]);
    }

    public function test_admin_package_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => '',
            'price' => '-1',
            'duration_days' => 0,
        ])->assertSessionHasErrors(['name', 'price', 'duration_days']);
    }

    public function test_admin_can_toggle_package_visibility(): void
    {
        $admin = User::factory()->admin()->create();
        $package = $this->package();

        $this->actingAs($admin)->put(route('admin.packages.toggle', $package))->assertRedirect();
        $this->assertFalse($package->fresh()->is_active);
        $this->get(route('subscriptions.index'))->assertSee('No packages are available right now.');

        $this->actingAs($admin)->put(route('admin.packages.toggle', $package))->assertRedirect();
        $this->assertTrue($package->fresh()->is_active);
        $this->get(route('subscriptions.index'))->assertSee('Choose '.$package->name);
    }

    public function test_homepage_promotes_active_packages(): void
    {
        $active = $this->package();
        $hidden = SubscriptionPackage::create([
            'name' => 'Hidden Pass',
            'price_cents' => 100000,
            'duration_days' => 7,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Unlimited Access')
            ->assertSee('Choose '.$active->name)
            ->assertDontSee('Choose '.$hidden->name);

        $user = User::factory()->create();
        $user->subscriptions()->create([
            'package_name' => $active->name,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertSee($active->name.' is active until')
            ->assertSee('Watch now');
    }

    public function test_package_page_lists_only_active_packages(): void
    {
        $active = SubscriptionPackage::create([
            'name' => 'Monthly Pass',
            'price_cents' => 350000,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $hidden = SubscriptionPackage::create([
            'name' => 'Secret Package',
            'price_cents' => 100000,
            'duration_days' => 7,
            'is_active' => false,
        ]);

        $this->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($hidden->name);

        $this->get(route('subscriptions.checkout', $active))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('subscriptions.checkout', $hidden))->assertNotFound();
        $this->post(route('subscriptions.store', $hidden), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ])->assertNotFound();
    }

    public function test_customer_can_subscribe_and_watch_every_published_title(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/film.mp4', 'fake-video-bytes');

        $user = User::factory()->create();
        $package = $this->package();
        $included = Movie::factory()->create(['title' => 'Included Film', 'video_path' => 'videos/film.mp4']);
        $draft = Movie::factory()->unpublished()->create(['title' => 'Secret Draft']);
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('library.index'))
            ->assertOk()
            ->assertDontSee('Included Film');

        $this->actingAs($user)->get(route('subscriptions.checkout', $package))
            ->assertOk()
            ->assertSee($package->name)
            ->assertSee('TSh 3,500');

        $response = $this->post(route('subscriptions.store', $package), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame(350000, $order->total_cents);
        $this->assertSame($package->id, $order->subscription_package_id);
        $this->assertSame(30, $order->subscription_days);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'movie_id' => null,
            'title' => $package->name,
            'price_cents' => 350000,
        ]);

        $user = $user->fresh();
        $subscription = $user->activeSubscription();
        $this->assertNotNull($subscription);
        $this->assertSame($package->id, $subscription->subscription_package_id);
        $this->assertSame($package->name, $subscription->package_name);
        $this->assertTrue($subscription->ends_at->between(now()->addDays(29), now()->addDays(31)));

        $this->assertTrue($user->canWatch($included));
        $this->assertFalse($user->canWatch($draft));

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Your subscription is active')
            ->assertSee('Monthly Pass');
        $this->get(route('library.index'))
            ->assertOk()
            ->assertSee('Included Film')
            ->assertSee('Included in your package')
            ->assertDontSee('Secret Draft');
        $this->get(route('movies.show', $included))
            ->assertOk()
            ->assertSee('Package active');
        $this->get(route('library.stream', $included))->assertOk();
        $this->get(route('library.watch', $draft))->assertForbidden();
    }

    public function test_declined_subscription_payment_does_not_grant_access(): void
    {
        $user = User::factory()->create();
        $package = $this->package();
        $movie = Movie::factory()->create();

        $this->actingAs($user)
            ->from(route('subscriptions.checkout', $package))
            ->post(route('subscriptions.store', $package), [
                'card_name' => 'Test User',
                'card_number' => '4000 0000 0000 0002',
            ])
            ->assertSessionHasErrors('payment');

        $this->assertSame(Order::FAILED, Order::firstOrFail()->status);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertFalse($user->fresh()->canWatch($movie));
    }

    public function test_subscription_orders_are_labelled_for_customers_and_admins(): void
    {
        $user = User::factory()->create();
        $package = $this->package();

        $this->actingAs($user)->post(route('subscriptions.store', $package), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ]);
        $subscriptionOrder = Order::firstOrFail();

        $movie = Movie::factory()->create(['title' => 'Separate Film']);
        $movieOrder = Order::create([
            'user_id' => $user->id,
            'status' => Order::PAID,
            'total_cents' => $movie->price_cents,
            'currency' => 'TZS',
        ]);
        $movieOrder->items()->create([
            'movie_id' => $movie->id,
            'title' => $movie->title,
            'price_cents' => $movie->price_cents,
        ]);

        $this->actingAs($user)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Package</span>', false)
            ->assertSee($package->name)
            ->assertSee($subscriptionOrder->reference)
            ->assertSee($movieOrder->reference);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Package</span>', false)
            ->assertSee($package->name)
            ->assertSee($subscriptionOrder->reference)
            ->assertSee($movieOrder->reference);

        $this->get(route('admin.orders.index', ['type' => 'subscription']))
            ->assertSee($subscriptionOrder->reference)
            ->assertDontSee($movieOrder->reference);

        $this->get(route('admin.orders.index', ['type' => 'movie']))
            ->assertSee($movieOrder->reference)
            ->assertDontSee($subscriptionOrder->reference);

        $this->get(route('admin.orders.show', $subscriptionOrder))
            ->assertOk()
            ->assertSee('Package</dt>', false)
            ->assertSee($package->name)
            ->assertSee('access ends');
    }

    public function test_expired_package_loses_access_even_to_titles_bought_before(): void
    {
        $user = User::factory()->create();
        $included = Movie::factory()->create(['title' => 'Subscription Film']);
        $owned = Movie::factory()->create(['title' => 'Owned Film']);
        $user->library()->attach($owned); // a legacy single-title purchase
        $user->subscriptions()->create([
            'package_name' => 'Monthly Pass',
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDay(),
        ]);

        $user = $user->fresh();
        $this->assertFalse($user->hasActiveSubscription());
        $this->assertNull($user->activeSubscription());
        $this->assertFalse($user->canWatch($included));
        $this->assertFalse($user->canWatch($owned));

        $this->actingAs($user)->get(route('library.watch', $owned))->assertForbidden();
        $this->get(route('library.index'))
            ->assertOk()
            ->assertSee('You need an active package')
            ->assertDontSee('Owned Film');
    }

    public function test_renewal_extends_from_current_expiry(): void
    {
        $user = User::factory()->create();
        $package = $this->package();
        $existingEnd = now()->addDays(10)->startOfSecond();

        $existing = $user->subscriptions()->create([
            'package_name' => 'Monthly Pass',
            'starts_at' => now()->subDays(20),
            'ends_at' => $existingEnd,
        ]);

        $this->actingAs($user)->post(route('subscriptions.store', $package), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ]);

        $renewal = $user->subscriptions()->latest('id')->firstOrFail();
        $this->assertNotSame($existing->id, $renewal->id);
        $this->assertTrue($renewal->ends_at->equalTo($existingEnd->copy()->addDays(30)));
        $this->assertSame($renewal->id, $user->fresh()->activeSubscription()->id);
    }

    public function test_deleting_a_package_keeps_existing_subscriber_access(): void
    {
        $user = User::factory()->create();
        $package = $this->package();
        $movie = Movie::factory()->create();

        $this->actingAs($user)->post(route('subscriptions.store', $package), [
            'card_name' => 'Test User',
            'card_number' => '4242 4242 4242 4242',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.packages.destroy', $package));

        $subscription = $user->subscriptions()->firstOrFail();
        $this->assertNull($subscription->subscription_package_id);
        $this->assertSame('Monthly Pass', $subscription->package_name);
        $this->assertTrue($user->fresh()->canWatch($movie));
    }

    private function package(): SubscriptionPackage
    {
        return SubscriptionPackage::create([
            'name' => 'Monthly Pass',
            'description' => 'All titles for a month',
            'price_cents' => 350000,
            'duration_days' => 30,
            'is_active' => true,
        ]);
    }
}
