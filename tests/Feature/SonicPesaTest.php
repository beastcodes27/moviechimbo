<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SonicPesaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private SubscriptionPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function configure(bool $activate = true): void
    {
        $this->actingAs($this->admin)->put(route('admin.payments.update', 'sonicpesa'), [
            'settings' => ['api_key' => 'key_123', 'api_secret' => 'secret_456', 'card_enabled' => '0'],
        ])->assertSessionHasNoErrors();

        if ($activate) {
            $this->post(route('admin.payments.activate', 'sonicpesa'))->assertSessionHasNoErrors();
        }
    }

    /** A fresh signed-in customer about to buy a TSh 3,500 weekly package; returns [customer, package]. */
    private function customerWithPackage(): array
    {
        $customer = User::factory()->create(['email' => 'amani@example.com', 'name' => 'Amani']);
        $this->package = SubscriptionPackage::create(['name' => 'Weekly', 'price_cents' => 350000, 'duration_days' => 7, 'is_active' => true]);
        $this->actingAs($customer);

        return [$customer, $this->package];
    }

    public function test_admin_must_fill_settings_before_activating_and_secret_is_kept_encrypted(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payments.activate', 'sonicpesa'))->assertSessionHasErrors('gateway');

        $this->configure();
        $config = PaymentGatewayConfig::firstWhere('key', 'sonicpesa');
        $this->assertTrue($config->is_active);
        $this->assertStringNotContainsString('secret_456', $config->getRawOriginal('credentials'));

        // Saving again with the secret left blank keeps the old one.
        $this->put(route('admin.payments.update', 'sonicpesa'), ['settings' => ['api_key' => 'key_789', 'api_secret' => '']]);
        $this->assertSame('secret_456', $config->fresh()->credentials['api_secret']);
        $this->assertSame('key_789', $config->fresh()->credentials['api_key']);

        $this->get(route('admin.payments.index'))->assertOk()->assertSee('Active: customers pay with this')->assertDontSee('secret_456');
        $this->actingAs(User::factory()->create())->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_mobile_money_checkout_sends_ussd_push_and_completes_on_status_check(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();

        Http::fake([
            'api.sonicpesa.com/api/v1/payment/create_order' => Http::response(['status' => 'success', 'data' => ['order_id' => 'sp_abc', 'status' => 'PENDING']]),
            'api.sonicpesa.com/api/v1/payment/order_status' => Http::sequence()
                ->push(['status' => 'success', 'data' => ['order_id' => 'sp_abc', 'payment_status' => 'PENDING', 'amount' => 3500]])
                ->push(['status' => 'success', 'data' => ['order_id' => 'sp_abc', 'payment_status' => 'SUCCESS', 'amount' => 3500, 'transid' => 'TXN987']]),
        ]);

        $this->get(route('subscriptions.checkout', $this->package))->assertSee('Mobile number');
        $response = $this->post(route('subscriptions.store', $this->package), ['phone' => '0712 345 678']);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('sp_abc', $order->gateway_order_id);
        $this->assertTrue($order->isPending());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payment/create_order')
            && $r->header('X-API-KEY') === ['key_123'] && $r->header('X-API-SECRET') === ['secret_456']
            && $r['buyer_phone'] === '255712345678' && $r['amount'] === 3500 && $r['currency'] === 'TZS'
            && $r['buyer_email'] === 'amani@example.com');

        // First poll: still waiting. Second (after the 5s throttle): paid.
        $this->getJson(route('orders.status', $order))->assertJson(['status' => 'pending']);
        $this->travel(6)->seconds();
        $this->getJson(route('orders.status', $order))->assertJson(['status' => 'paid']);

        $this->assertSame('TXN987', $order->fresh()->payment_reference);
        $this->assertTrue($customer->hasActiveSubscription());
    }

    public function test_signed_webhook_marks_order_paid_and_forged_one_is_rejected(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();
        Http::fake(['*/payment/create_order' => Http::response(['status' => 'success', 'data' => ['order_id' => 'sp_hook']])]);
        $this->post(route('subscriptions.store', $this->package), ['phone' => '255712345678']);
        $order = Order::firstOrFail();

        $body = json_encode(['event' => 'payment.success', 'order_id' => 'sp_hook', 'amount' => 3500, 'currency' => 'TZS', 'status' => 'SUCCESS', 'transid' => 'TXN555']);
        $send = fn (string $sig, string $payload) => $this->call('POST', route('payments.webhook', 'sonicpesa'), [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SONICPESA_SIGNATURE' => $sig], $payload);

        $send('forged', $body)->assertStatus(401);
        $this->assertTrue($order->fresh()->isPending());

        // Underpaying is refused even with a valid signature.
        $cheap = str_replace('"amount":3500', '"amount":100', $body);
        $send(hash_hmac('sha256', $cheap, 'secret_456'), $cheap)->assertOk();
        $this->assertSame(Order::FAILED, $order->fresh()->status);
        $order->update(['status' => Order::PENDING]);

        $send(hash_hmac('sha256', $body, 'secret_456'), $body)->assertOk()->assertJson(['status' => 'paid']);
        $this->assertSame('TXN555', $order->fresh()->payment_reference);
        $this->assertTrue($customer->hasActiveSubscription());
    }

    public function test_rejected_or_unreachable_payments_do_not_grant_access(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();

        Http::fake(['*/payment/create_order' => Http::response(['status' => 'error', 'message' => 'Invalid phone number'], 400)]);
        $this->from(route('subscriptions.checkout', $this->package))->post(route('subscriptions.store', $this->package), ['phone' => '0712345678'])
            ->assertRedirect(route('subscriptions.checkout', $this->package))->assertSessionHasErrors(['payment' => 'Invalid phone number']);
        $this->assertSame(Order::FAILED, Order::first()->status);

        $this->post(route('subscriptions.store', $this->package), ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->assertFalse($customer->hasActiveSubscription());
    }

    public function test_checkout_keeps_using_demo_until_another_gateway_is_activated(): void
    {
        $this->configure(activate: false);
        $this->customerWithPackage();

        $this->get(route('subscriptions.checkout', $this->package))->assertSee('Demo mode')->assertDontSee('Mobile number');
    }
}
