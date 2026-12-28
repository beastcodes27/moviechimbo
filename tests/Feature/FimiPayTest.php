<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FimiPayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private SubscriptionPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function configure(string $key = 'sk_test_abc', array $extra = []): void
    {
        $this->actingAs($this->admin)->put(route('admin.payments.update', 'fimipay'), [
            'settings' => ['secret_key' => $key, 'webhook_secret' => 'whsec_1', 'test_outcome' => 'pending'] + $extra,
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.payments.activate', 'fimipay'))->assertSessionHasNoErrors();
    }

    /** A fresh signed-in customer about to buy a TSh 2,500 weekly package; returns [customer, package]. */
    private function customerWithPackage(): array
    {
        $customer = User::factory()->create(['name' => 'Neema 🎬 Mushi', 'email' => 'neema@example.com']);
        $this->package = SubscriptionPackage::create(['name' => 'Weekly', 'price_cents' => 250000, 'duration_days' => 7, 'is_active' => true]);
        $this->actingAs($customer);

        return [$customer, $this->package];
    }

    private function webhook(array $payload, ?string $secret = 'whsec_1')
    {
        $body = json_encode($payload);

        return $this->call('POST', route('payments.webhook', 'fimipay'), [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FIMIPAY_SIGNATURE' => $secret ? hash_hmac('sha256', $body, $secret) : 'bad'], $body);
    }

    public function test_test_key_mobile_checkout_uses_our_reference_and_completes_by_webhook(): void
    {
        $this->configure();
        $this->get(route('admin.payments.index'))->assertSee('Test key');
        [$customer] = $this->customerWithPackage();
        Http::fake(['fimipay.com/api/v1/payment/create_order' => Http::response(['status' => 'success', 'data' => ['order_id' => 'x', 'payment_status' => 'PENDING', 'simulated' => true]])]);

        $this->get(route('subscriptions.checkout', $this->package))->assertSee('Test mode: payments are simulated');
        $this->post(route('subscriptions.store', $this->package), ['phone' => '0682 812 345']);

        $order = Order::firstOrFail();
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer sk_test_abc')
            && $r['order_id'] === $order->reference && $r['buyer_phone'] === '255682812345'
            && $r['amount'] === 2500 && $r['payment_method'] === 'mobile' && $r['test_outcome'] === 'pending'
            && $r['buyer_name'] === 'Neema Mushi' && ! isset($r['redirect_url']));
        $this->assertSame('x', $order->fresh()->gateway_order_id);

        $this->webhook(['event' => 'payment.success', 'order_id' => 'x', 'payment_status' => 'COMPLETED', 'amount' => 2500, 'transid' => 'T1'], 'wrong')->assertStatus(401);
        $this->webhook(['event' => 'payment.success', 'order_id' => 'x', 'payment_status' => 'COMPLETED', 'amount' => 2500, 'transid' => 'T1'])->assertOk();
        // Webhooks can arrive twice.
        $this->webhook(['event' => 'payment.success', 'order_id' => 'x', 'payment_status' => 'COMPLETED', 'amount' => 2500, 'transid' => 'T1'])->assertOk();

        $this->assertTrue($order->fresh()->isPaid());
        $this->assertTrue($customer->hasActiveSubscription());
        $this->assertSame(1, $customer->subscriptions()->count());
    }

    public function test_live_key_never_sends_test_outcome_and_card_goes_to_hosted_page(): void
    {
        $this->configure('sk_live_xyz', ['card_enabled' => '1']);
        [$customer] = $this->customerWithPackage();
        Http::fake(['*/payment/create_order' => Http::response(['status' => 'success', 'data' => [
            'order_id' => 'fp_card', 'payment_status' => 'PENDING', 'payment_gateway_url' => 'https://pay.fimipay.com/checkout/abc',
        ]])]);

        $this->get(route('subscriptions.checkout', $this->package))->assertDontSee('Test mode')->assertSee('Visa · Mastercard');
        $this->post(route('subscriptions.store', $this->package), ['phone' => '0712345678', 'method' => 'card'])
            ->assertRedirect('https://pay.fimipay.com/checkout/abc');

        $order = Order::firstOrFail();
        Http::assertSent(fn ($r) => $r['payment_method'] === 'card' && ! isset($r['test_outcome'])
            && $r['redirect_url'] === route('orders.show', $order) && $r['buyer_email'] === 'neema@example.com');
    }

    public function test_cancelled_payment_shows_reason_then_late_payment_still_delivers(): void
    {
        $this->configure();
        [$customer] = $this->customerWithPackage();
        Http::fake([
            '*/payment/create_order' => Http::response(['status' => 'success', 'data' => ['order_id' => 'fp_late', 'payment_status' => 'PENDING']]),
            '*/payment/order_status' => Http::sequence()
                ->push(['status' => 'success', 'data' => ['order_id' => 'fp_late', 'payment_status' => 'CANCELLED',
                    'reason' => ['code' => 'insufficient_balance', 'message' => 'Salio la M-Pesa halitoshi.']]])
                ->push(['status' => 'success', 'data' => ['order_id' => 'fp_late', 'payment_status' => 'COMPLETED', 'amount' => 2500, 'transid' => 'T9', 'previous_status' => 'CANCELLED']]),
        ]);
        $this->post(route('subscriptions.store', $this->package), ['phone' => '0712345678']);
        $order = Order::firstOrFail();

        $this->getJson(route('orders.status', $order))->assertJson(['status' => 'failed']);
        $this->assertFalse($customer->hasActiveSubscription());

        // Customer pays late: the order page re-checks and delivers.
        $this->travel(6)->seconds();
        $this->get(route('orders.show', $order))->assertOk();
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertTrue($customer->hasActiveSubscription());
    }

    public function test_refusal_message_is_shown_and_underpaid_webhook_is_refused(): void
    {
        $this->configure();
        $this->customerWithPackage();

        Http::fake(['*/payment/create_order' => Http::sequence()
            ->push(['status' => 'error', 'error' => 'insufficient_balance', 'message' => 'Salio halitoshi. Ongeza salio kisha ujaribu tena.'], 400)
            ->push(['status' => 'success', 'data' => ['order_id' => 'fp_2', 'payment_status' => 'PENDING']])]);

        $this->from(route('subscriptions.checkout', $this->package))->post(route('subscriptions.store', $this->package), ['phone' => '0712345678'])
            ->assertSessionHasErrors(['payment' => 'Salio halitoshi. Ongeza salio kisha ujaribu tena.']);

        $this->post(route('subscriptions.store', $this->package), ['phone' => '0712345678']);
        $order = Order::where('gateway_order_id', 'fp_2')->firstOrFail();
        $this->webhook(['event' => 'payment.success', 'order_id' => 'fp_2', 'payment_status' => 'COMPLETED', 'amount' => 10]);
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_admin_can_switch_between_gateways(): void
    {
        $this->configure();
        $this->actingAs($this->admin)->put(route('admin.payments.update', 'sonicpesa'), ['settings' => [
            'api_key' => 'k', 'business_id' => 'b', 'webhook_secret' => 's',
        ]]);
        $this->post(route('admin.payments.activate', 'sonicpesa'));

        $this->assertSame(['sonicpesa'], PaymentGatewayConfig::where('is_active', true)->pluck('key')->all());
        $this->post(route('admin.payments.activate', 'demo'));
        $this->assertSame(['demo'], PaymentGatewayConfig::where('is_active', true)->pluck('key')->all());
    }
}
