<?php

namespace Tests\Feature;

use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_filter_subscriptions(): void
    {
        $this->get(route('admin.subscriptions.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.subscriptions.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $monthly = SubscriptionPackage::create([
            'name' => 'Monthly Pass',
            'price_cents' => 350000,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $weekly = SubscriptionPackage::create([
            'name' => 'Weekly Pass',
            'price_cents' => 100000,
            'duration_days' => 7,
            'is_active' => true,
        ]);

        $activeUser = User::factory()->create(['name' => 'Active Amina', 'email' => 'amina@example.com']);
        $expiredUser = User::factory()->create(['name' => 'Expired Juma', 'email' => 'juma@example.com']);
        $weeklyUser = User::factory()->create(['name' => 'Weekly Neema', 'email' => 'neema@example.com']);

        $activeUser->subscriptions()->create([
            'subscription_package_id' => $monthly->id,
            'package_name' => $monthly->name,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(20),
        ]);
        $expiredUser->subscriptions()->create([
            'subscription_package_id' => $monthly->id,
            'package_name' => $monthly->name,
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDays(10),
        ]);
        $weeklyUser->subscriptions()->create([
            'subscription_package_id' => $weekly->id,
            'package_name' => $weekly->name,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(6),
        ]);

        $this->actingAs($admin)->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Active Amina')
            ->assertSee('Expired Juma')
            ->assertSee('Weekly Neema')
            ->assertSee('2 active')
            ->assertSee('1 expired')
            ->assertSee('3 total');

        $this->get(route('admin.subscriptions.index', ['status' => 'active']))
            ->assertSee('Active Amina')
            ->assertSee('Weekly Neema')
            ->assertDontSee('Expired Juma');

        $this->get(route('admin.subscriptions.index', ['status' => 'expired']))
            ->assertSee('Expired Juma')
            ->assertDontSee('Active Amina');

        $this->get(route('admin.subscriptions.index', ['q' => 'amina@example.com']))
            ->assertSee('Active Amina')
            ->assertDontSee('Expired Juma');

        $this->get(route('admin.subscriptions.index', ['package' => $monthly->id]))
            ->assertSee('Showing package:')
            ->assertSee('Active Amina')
            ->assertSee('Expired Juma')
            ->assertDontSee('Weekly Neema');

        $this->actingAs($admin)->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('admin/subscriptions?package='.$monthly->id, false);
    }

    public function test_dashboard_shows_active_subscriber_count(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([now()->addDays(5), now()->addDays(20), now()->subDay()] as $endsAt) {
            User::factory()->create()->subscriptions()->create([
                'package_name' => 'Monthly Pass',
                'starts_at' => $endsAt->copy()->subDays(30),
                'ends_at' => $endsAt,
            ]);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('activeSubscribers', 2)
            ->assertSee('Active subscribers')
            ->assertSee('admin/subscriptions?status=active', false);
    }
}
