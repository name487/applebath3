<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test_secret',
            'services.razorpay.webhook_secret' => 'hook_secret',
            'shop.notify_email' => 'orders@example.com',
        ]);
        Mail::fake();
        Http::preventStrayRequests();
    }

    /**
     * Two Rio tubs with the A1 package: ₹2,34,000 + 18% GST = ₹2,76,120.
     *
     * @return array<string, mixed>
     */
    private function payload(string $method = 'razorpay', array $items = []): array
    {
        return [
            'details' => [
                'name' => 'Asha Patel', 'phone' => '+91 98200 12345', 'email' => 'asha@example.com',
                'address' => '12 Juhu Lane', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pin' => '400058',
            ],
            'items' => $items ?: [['id' => 'rio', 'name' => 'Rio', 'options' => 'Rio-I, A1', 'qty' => 2, 'price' => 117000]],
            'bill' => ['code' => ''],
            'payment_method' => $method,
        ];
    }

    private function fakeRazorpay(string $orderId = 'order_TEST123'): void
    {
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => $orderId, 'status' => 'created'])]);
    }

    private function onlineOrder(): Order
    {
        $this->fakeRazorpay();
        $this->postJson(route('orders.store'), $this->payload())->assertCreated();

        return Order::sole();
    }

    private function signature(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId.'|'.$paymentId, 'test_secret');
    }

    public function test_cash_on_delivery_orders_are_emailed_straight_away(): void
    {
        $this->postJson(route('orders.store'), $this->payload('cod'))
            ->assertCreated()
            ->assertJsonPath('payment', null);

        $order = Order::sole();
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        Mail::assertSent(OrderReceived::class);
        Mail::assertSent(OrderConfirmation::class);
        Http::assertNothingSent();
    }

    public function test_orders_without_a_payment_choice_are_cash_on_delivery(): void
    {
        $payload = $this->payload();
        unset($payload['payment_method']);

        $this->postJson(route('orders.store'), $payload)->assertCreated();

        $this->assertSame(PaymentMethod::Cod, Order::sole()->payment_method);
    }

    public function test_an_online_order_creates_a_razorpay_order_and_waits_for_payment(): void
    {
        $this->fakeRazorpay();

        $response = $this->postJson(route('orders.store'), $this->payload())->assertCreated();

        $order = Order::sole();
        $this->assertSame('order_TEST123', $order->razorpay_order_id);
        $this->assertTrue($order->awaitsOnlinePayment());
        $response->assertJsonPath('payment.key', 'rzp_test_key')
            ->assertJsonPath('payment.order_id', 'order_TEST123')
            ->assertJsonPath('payment.amount', 27612000)
            ->assertJsonPath('payment.prefill.email', 'asha@example.com')
            ->assertJsonPath('payment_token', $order->payment_token);
        $this->assertSame(40, strlen($order->payment_token));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 27612000
            && $request['currency'] === 'INR'
            && $request['receipt'] === $order->reference
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('rzp_test_key:test_secret')));
        Mail::assertNothingSent();
    }

    public function test_online_payment_needs_a_price_and_razorpay_keys(): void
    {
        $priceOnRequest = [['id' => 'cello', 'name' => 'Cello', 'options' => '', 'qty' => 1, 'price' => 0]];
        $this->postJson(route('orders.store'), $this->payload(items: $priceOnRequest))
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        config(['services.razorpay.key' => null]);
        $this->postJson(route('orders.store'), $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_no_order_is_saved_when_razorpay_is_down(): void
    {
        Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'Down']], 500)]);

        $this->postJson(route('orders.store'), $this->payload())->assertStatus(503);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_signed_payment_marks_the_order_paid_and_sends_the_emails_once(): void
    {
        $order = $this->onlineOrder();
        $paid = [
            'payment_token' => $order->payment_token,
            'razorpay_order_id' => 'order_TEST123',
            'razorpay_payment_id' => 'pay_ABC',
            'razorpay_signature' => $this->signature('order_TEST123', 'pay_ABC'),
        ];

        $this->postJson(route('payments.verify', $order->reference), $paid)->assertOk()->assertJsonPath('paid', true);
        $this->postJson(route('payments.verify', $order->reference), $paid)->assertOk();

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('pay_ABC', $order->razorpay_payment_id);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->paid_at);
        Mail::assertSent(OrderConfirmation::class, 1);
        Mail::assertSent(OrderReceived::class, 1);
    }

    public function test_a_payment_with_a_wrong_signature_is_refused(): void
    {
        $order = $this->onlineOrder();

        $this->postJson(route('payments.verify', $order->reference), [
            'payment_token' => $order->payment_token,
            'razorpay_order_id' => 'order_TEST123',
            'razorpay_payment_id' => 'pay_ABC',
            'razorpay_signature' => $this->signature('order_TEST123', 'pay_OTHER'),
        ])->assertUnprocessable();

        $this->postJson(route('payments.verify', $order->reference), [
            'payment_token' => $order->payment_token,
            'razorpay_order_id' => 'order_SOMEONE_ELSE',
            'razorpay_payment_id' => 'pay_ABC',
            'razorpay_signature' => $this->signature('order_SOMEONE_ELSE', 'pay_ABC'),
        ])->assertUnprocessable();

        $this->assertTrue($order->fresh()->awaitsOnlinePayment());
        Mail::assertNothingSent();
    }

    public function test_only_the_buyer_can_report_a_payment(): void
    {
        $order = $this->onlineOrder();
        $paid = [
            'razorpay_order_id' => 'order_TEST123',
            'razorpay_payment_id' => 'pay_ABC',
            'razorpay_signature' => $this->signature('order_TEST123', 'pay_ABC'),
        ];

        $this->postJson(route('payments.verify', $order->reference), $paid)->assertNotFound();
        $this->postJson(route('payments.verify', $order->reference), [...$paid, 'payment_token' => 'wrong'])->assertNotFound();

        $customer = Customer::factory()->create();
        $order->update(['customer_id' => $customer->id]);
        $this->actingAs($customer, 'customer')->postJson(route('payments.verify', $order->reference), $paid)->assertOk();
    }

    public function test_an_unpaid_online_order_can_become_cash_on_delivery(): void
    {
        $order = $this->onlineOrder();

        $this->postJson(route('payments.cod', $order->reference), ['payment_token' => $order->payment_token])->assertOk();

        $this->assertSame(PaymentMethod::Cod, $order->fresh()->payment_method);
        Mail::assertSent(OrderConfirmation::class, 1);

        $this->postJson(route('payments.cod', $order->reference), ['payment_token' => $order->payment_token])->assertUnprocessable();
    }

    public function test_the_webhook_records_payments_the_browser_missed(): void
    {
        $order = $this->onlineOrder();
        $event = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_HOOK', 'order_id' => 'order_TEST123', 'amount' => 27612000]]],
        ]);

        $this->call('POST', route('razorpay.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'forged',
        ], $event)->assertStatus(400);
        $this->assertTrue($order->fresh()->awaitsOnlinePayment());

        $signed = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $event, 'hook_secret')];
        $this->call('POST', route('razorpay.webhook'), [], [], [], $signed, $event)->assertOk();
        $this->call('POST', route('razorpay.webhook'), [], [], [], $signed, $event)->assertOk();

        $this->assertSame('pay_HOOK', $order->fresh()->razorpay_payment_id);
        Mail::assertSent(OrderConfirmation::class, 1);
    }

    public function test_the_webhook_ignores_a_payment_for_the_wrong_amount(): void
    {
        $order = $this->onlineOrder();
        $event = json_encode([
            'event' => 'order.paid',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_LOW', 'order_id' => 'order_TEST123', 'amount' => 100]]],
        ]);

        $this->call('POST', route('razorpay.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $event, 'hook_secret'),
        ], $event)->assertOk();

        $this->assertTrue($order->fresh()->awaitsOnlinePayment());
    }

    public function test_a_customer_can_pay_later_from_their_account(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create(['total' => 118000]);
        $this->fakeRazorpay('order_LATER');
        $this->actingAs($customer, 'customer');

        $this->get(route('account.orders.show', $order->reference))->assertSee('Pay ₹1,18,000 now');

        $this->postJson(route('payments.start', $order->reference))
            ->assertOk()
            ->assertJsonPath('payment.order_id', 'order_LATER')
            ->assertJsonPath('payment.amount', 11800000);

        $this->postJson(route('payments.verify', $order->reference), [
            'razorpay_order_id' => 'order_LATER',
            'razorpay_payment_id' => 'pay_LATER',
            'razorpay_signature' => $this->signature('order_LATER', 'pay_LATER'),
        ])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        Mail::assertNothingSent();
        $this->get(route('account.orders.show', $order->reference))->assertDontSee('now</button>', false)->assertSee('Paid');
    }

    public function test_checkout_offers_online_payment_only_when_razorpay_is_set_up(): void
    {
        $this->get(route('checkout'))->assertSee('name="payment_method" value="razorpay"', false)->assertSee('name="payment_method" value="cod"', false);

        config(['services.razorpay.secret' => null]);
        $this->get(route('checkout'))->assertDontSee('name="payment_method" value="razorpay"', false)->assertSee('name="payment_method" value="cod"', false);
    }

    public function test_the_confirmation_email_says_how_the_order_is_paid(): void
    {
        $order = Order::factory()->create([
            'payment_method' => 'razorpay', 'payment_status' => 'paid', 'razorpay_payment_id' => 'pay_ABC',
        ]);

        $mail = new OrderConfirmation($order);
        $mail->assertSeeInHtml('your payment of');
        $mail->assertSeeInHtml('pay_ABC');

        (new OrderReceived($order))->assertSeeInHtml('Paid online (Razorpay), paid (Razorpay payment pay_ABC)', false);
    }
}
