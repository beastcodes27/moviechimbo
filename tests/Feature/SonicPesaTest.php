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

    private function configure(bool $activate = true, array $settings = []): void
    {
        $this->actingAs($this->admin)->put(route('admin.payments.update', 'sonicpesa'), [
            'settings' => array_merge([
                'api_key' => 'key_123',
                'business_id' => 'biz_1',
                'webhook_secret' => 'whsec_456',
                'card_enabled' => '0',
            ], $settings),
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

    private function webhook(array $payload, string $secret = 'whsec_456', ?int $timestamp = null, ?string $signature = null)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp ??= now()->timestamp;
        $header = $signature ?? 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return $this->call('POST', route('payments.webhook', 'sonicpesa'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SILICONIE_EVENT' => $payload['event'] ?? '',
            'HTTP_X_SILICONIE_SIGNATURE' => $header,
        ], $body);
    }

    public function test_admin_must_fill_settings_before_activating_and_secrets_are_kept_encrypted(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payments.activate', 'sonicpesa'))->assertSessionHasErrors('gateway');

        $this->configure();
        $config = PaymentGatewayConfig::firstWhere('key', 'sonicpesa');
        $this->assertTrue($config->is_active);
        $this->assertStringNotContainsString('key_123', $config->getRawOriginal('credentials'));
        $this->assertStringNotContainsString('whsec_456', $config->getRawOriginal('credentials'));

        // Saving again with the secrets left blank keeps the old ones.
        $this->put(route('admin.payments.update', 'sonicpesa'), ['settings' => [
            'api_key' => '', 'business_id' => 'biz_2', 'webhook_secret' => '', 'card_enabled' => '0',
        ]])->assertSessionHasNoErrors();
        $fresh = $config->fresh();
        $this->assertSame('key_123', $fresh->credentials['api_key']);
        $this->assertSame('whsec_456', $fresh->credentials['webhook_secret']);
        $this->assertSame('biz_2', $fresh->credentials['business_id']);

        $this->get(route('admin.payments.index'))->assertOk()
            ->assertSee('Active: customers pay with this')
            ->assertDontSee('key_123')
            ->assertDontSee('whsec_456');
        $this->actingAs(User::factory()->create())->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_mobile_money_checkout_sends_ussd_push_and_completes_on_status_check(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();

        Http::fake([
            '*/gateway.payment.collect' => Http::response([
                'data' => ['id' => 'txn_1', 'reference' => 'order-1', 'status' => 'sent', 'amount' => '3500.00', 'currency' => 'TZS', 'next_url' => ''],
                'request_id' => 'req_1',
            ]),
            '*/gateway.payment.check' => Http::sequence()
                ->push(['data' => ['id' => 'txn_1', 'reference' => 'order-1', 'status' => 'sent', 'amount' => '3500.00']])
                ->push(['data' => ['id' => 'txn_1', 'reference' => 'order-1', 'status' => 'succeeded', 'amount' => '3500.00', 'payment' => 'pay_987']]),
        ]);

        $this->get(route('subscriptions.checkout', $this->package))->assertSee('Mobile number');
        $response = $this->post(route('subscriptions.store', $this->package), ['phone' => '0712 345 678']);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame($order->reference, $order->gateway_order_id);
        $this->assertTrue($order->isPending());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/v1/gateway/gateway.payment.collect')
            && $r->hasHeader('Authorization', 'Key key_123')
            && $r->hasHeader('Siliconie-Container', 'biz_1')
            && $r['reference'] === $order->reference
            && $r['amount'] === '3500'
            && $r['currency'] === 'TZS'
            && $r['phone'] === '255712345678'
            && $r['description'] === 'MovieChimbo order '.$order->reference
            && ! isset($r['method']));

        // First poll: still waiting. Second (after the 5s throttle): paid.
        $this->getJson(route('orders.status', $order))->assertJson(['status' => 'pending']);
        $this->travel(6)->seconds();
        $this->getJson(route('orders.status', $order))->assertJson(['status' => 'paid']);

        $this->assertSame('pay_987', $order->fresh()->payment_reference);
        $this->assertTrue($customer->hasActiveSubscription());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/v1/gateway/gateway.payment.check')
            && $r['reference'] === $order->reference);
    }

    public function test_card_checkout_redirects_to_hosted_page_and_stores_reference(): void
    {
        $this->configure(settings: ['card_enabled' => '1']);
        [$customer] = $this->customerWithPackage();
        Http::fake(['*/gateway.payment.collect' => Http::response([
            'data' => ['id' => 'txn_card', 'reference' => 'order-card', 'status' => 'sent', 'amount' => '3500.00',
                'currency' => 'TZS', 'next_url' => 'https://checkout.sonicpesa.com/c/abc'],
        ])]);

        $this->get(route('subscriptions.checkout', $this->package))->assertSee('Card');
        $response = $this->post(route('subscriptions.store', $this->package), ['phone' => '0712 345 678', 'method' => 'card']);

        $order = Order::firstOrFail();
        $response->assertRedirect('https://checkout.sonicpesa.com/c/abc');
        $this->assertSame($order->reference, $order->gateway_order_id);
        $this->assertTrue($order->isPending());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/v1/gateway/gateway.payment.collect')
            && $r['method'] === 'card'
            && $r['email'] === 'amani@example.com'
            && $r['phone'] === '255712345678'
            && $r['payer'] === ['name' => 'Amani']
            && $r['return_url'] === route('orders.show', $order)
            && $r['amount'] === '3500');
        $this->assertFalse($customer->hasActiveSubscription());
    }

    public function test_signed_webhook_marks_order_paid_and_forged_or_stale_ones_are_rejected(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();
        Http::fake(['*/gateway.payment.collect' => Http::response(['data' => ['status' => 'sent', 'amount' => '3500.00']])]);
        $this->post(route('subscriptions.store', $this->package), ['phone' => '255712345678']);
        $order = Order::firstOrFail();

        $payload = [
            'id' => 'evt_555',
            'event' => 'payment.succeeded',
            'created_at' => '2026-12-23T09:14:25Z',
            'transaction' => [
                'id' => 'txn_1',
                'reference' => $order->reference,
                'kind' => 'collect',
                'status' => 'succeeded',
                'amount' => '3500.00',
                'currency' => 'TZS',
                'payment' => 'pay_555',
            ],
        ];

        $this->webhook($payload, secret: 'wrong')->assertStatus(401);
        $this->webhook($payload, signature: 't='.now()->timestamp.',v1=forged')->assertStatus(401);
        $this->webhook($payload, timestamp: now()->timestamp - 301)->assertStatus(401);
        $this->assertTrue($order->fresh()->isPending());

        // Underpaying is refused even with a valid signature.
        $cheap = $payload;
        $cheap['transaction']['amount'] = '100.00';
        $this->webhook($cheap)->assertOk();
        $this->assertSame(Order::FAILED, $order->fresh()->status);
        $order->update(['status' => Order::PENDING]);

        $this->webhook($payload)->assertOk()->assertJson(['status' => 'paid']);
        $this->assertSame('pay_555', $order->fresh()->payment_reference);
        $this->assertTrue($customer->hasActiveSubscription());
    }

    public function test_rejected_or_unreachable_payments_do_not_grant_access(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();

        Http::fake(['*/gateway.payment.collect' => Http::response([
            'error' => ['code' => 'invalid', 'status' => 422, 'message' => 'Invalid phone number'],
        ], 422)]);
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
