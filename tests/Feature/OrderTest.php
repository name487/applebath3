<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * Two Rio tubs with the A1 package (₹1,17,000 each) and the WELCOME5 coupon.
     *
     * @return array<string, mixed>
     */
    private function payload(array $details = [], array $items = []): array
    {
        return [
            'details' => [
                'name' => 'Asha Patel',
                'phone' => '+91 98200 12345',
                'email' => 'asha@example.com',
                'address' => '12 Juhu Lane',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pin' => '400058',
                'install' => 'Yes',
                'notes' => "Ivory colour please.\nThird floor | no lift",
                'day' => 'Mon, 28 Dec 2026',
                'slot' => 'Morning, 9 to 1',
                ...$details,
            ],
            'items' => $items ?: [
                ['id' => 'rio', 'name' => 'Rio', 'options' => 'Rio-I, A1', 'qty' => 2, 'price' => 117000, 'image' => 'images/avivo/rio.webp'],
            ],
            'bill' => ['subtotal' => 234000, 'code' => 'WELCOME5', 'discount' => 11700, 'rate' => 18, 'included' => false, 'gst' => 40014, 'total' => 262314],
        ];
    }

    public function test_an_order_request_is_saved_and_emailed_to_the_shop(): void
    {
        Mail::fake();
        config(['shop.notify_email' => 'orders@example.com']);

        $response = $this->postJson(route('orders.store'), $this->payload());

        $response->assertCreated()->assertJsonPath('bill.total', 262314);
        $order = Order::sole();
        $this->assertSame($response->json('reference'), $order->reference);
        $this->assertMatchesRegularExpression('/^ABT-\d{8}-[A-Z0-9]{4}$/', $order->reference);
        $this->assertSame('Asha Patel', $order->name);
        $this->assertSame('Yes', $order->details['install']);
        $this->assertSame('new', $order->status->value);
        $this->assertSame(['subtotal' => 234000, 'code' => 'WELCOME5', 'discount' => 11700, 'rate' => 18, 'included' => false, 'gst' => 40014, 'total' => 262314], $order->bill);
        $this->assertSame(262314, $order->total);

        Mail::assertSent(OrderReceived::class, fn (OrderReceived $mail): bool => $mail->hasTo('orders@example.com')
            && $mail->hasReplyTo('asha@example.com')
            && $mail->order->is($order));
    }

    public function test_the_bill_is_worked_out_on_the_server_not_taken_from_the_browser(): void
    {
        Mail::fake();
        $payload = $this->payload();
        $payload['bill'] = ['subtotal' => 1, 'code' => 'WELCOME5', 'discount' => 999999, 'rate' => 0, 'included' => true, 'gst' => 0, 'total' => 1];
        $payload['items'][0]['name'] = 'Something else';
        $payload['items'][0]['image'] = 'https://evil.example/x.png';

        $this->postJson(route('orders.store'), $payload)->assertCreated();

        $order = Order::sole();
        $this->assertSame(262314, $order->total);
        $this->assertSame('Rio', $order->items[0]['name']);
        $this->assertSame('images/variations/rio-a1.jpg', $order->items[0]['image'], 'the picture of the A1 package the customer chose');
    }

    public function test_coupons_and_gst_follow_the_admin_settings(): void
    {
        Mail::fake();
        Coupon::where('code', 'WELCOME5')->update(['is_active' => false]);
        Setting::put('shop', ['gst_rate' => 18, 'gst_included' => true]);

        $this->postJson(route('orders.store'), $this->payload())->assertCreated()
            ->assertJsonPath('bill.code', '')
            ->assertJsonPath('bill.discount', 0)
            ->assertJsonPath('bill.gst', 35695)
            ->assertJsonPath('bill.total', 234000);
    }

    public function test_a_coupon_below_its_minimum_order_is_not_applied(): void
    {
        Mail::fake();
        $payload = $this->payload(items: [['id' => 'rio', 'name' => 'Rio', 'options' => 'Plain Bathtub A', 'qty' => 1, 'price' => 17100]]);
        $payload['bill']['code'] = 'AVIVO1000';
        Coupon::where('code', 'AVIVO1000')->update(['min_subtotal' => 20000]);

        $this->postJson(route('orders.store'), $payload)->assertCreated()
            ->assertJsonPath('bill.code', '')
            ->assertJsonPath('bill.total', 20178);
    }

    public function test_a_price_on_request_line_leaves_the_order_without_a_total(): void
    {
        Mail::fake();
        Product::where('slug', 'cello')->update(['prices' => []]);

        $this->postJson(route('orders.store'), $this->payload(items: [
            ['id' => 'rio', 'name' => 'Rio', 'options' => 'A1', 'qty' => 1, 'price' => 117000],
            ['id' => 'cello', 'name' => 'Cello', 'options' => '', 'qty' => 1, 'price' => 0],
        ]))->assertCreated()->assertJsonPath('bill.subtotal', 0)->assertJsonPath('bill.total', 0);
    }

    public function test_a_price_that_is_not_on_the_price_list_is_refused(): void
    {
        $payload = $this->payload();
        $payload['items'][0]['price'] = 1000;

        $this->postJson(route('orders.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.price' => 'The price of Rio has changed. Please review your cart.']);
    }

    public function test_a_product_that_is_hidden_or_missing_cannot_be_ordered(): void
    {
        Product::where('slug', 'rio')->update(['is_active' => false]);

        $this->postJson(route('orders.store'), $this->payload(items: [
            ['id' => 'rio', 'name' => 'Rio', 'qty' => 1, 'price' => 117000],
            ['id' => 'no-such-tub', 'name' => 'Ghost', 'qty' => 1, 'price' => 0],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['items.0.id', 'items.1.id']);
    }

    public function test_the_order_email_lists_the_products_and_customer_details(): void
    {
        $order = Order::factory()->create([
            'details' => [...$this->payload()['details'], 'notes' => "Ivory <b>please</b>\nThird floor | no lift"],
            'items' => [
                ['id' => 'rio', 'name' => 'Rio', 'options' => 'Rio-I, A1', 'qty' => 2, 'price' => 100000],
                ['id' => 'cello', 'name' => 'Cello', 'options' => '', 'qty' => 1, 'price' => 0],
            ],
            'bill' => ['subtotal' => 200000, 'code' => 'WELCOME5', 'discount' => 10000, 'rate' => 18, 'included' => false, 'gst' => 34200, 'total' => 224200],
        ]);

        $mail = new OrderReceived($order);

        $mail->assertHasSubject("New order request {$order->reference} from {$order->name}");
        $mail->assertSeeInHtml('Rio (Rio-I, A1)');
        $mail->assertSeeInHtml('₹2,00,000');
        $mail->assertSeeInHtml('₹2,24,200');
        $mail->assertSeeInHtml('Price on Request');
        $mail->assertSeeInHtml('Coupon WELCOME5');
        $mail->assertSeeInHtml('Ivory &lt;b&gt;please&lt;/b&gt;<br>Third floor | no lift', false);
        $mail->assertDontSeeInHtml('<b>please</b>', false);
    }

    public function test_unknown_detail_fields_are_not_stored(): void
    {
        Mail::fake();

        $this->postJson(route('orders.store'), $this->payload(['is_admin' => 'yes']))->assertCreated();

        $this->assertArrayNotHasKey('is_admin', Order::sole()->details);
    }

    public function test_an_order_needs_contact_details_and_at_least_one_product(): void
    {
        Mail::fake();

        $this->postJson(route('orders.store'), ['details' => ['name' => ''], 'items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.name', 'details.phone', 'details.email', 'details.address', 'details.city', 'details.state', 'details.pin', 'items']);

        $this->assertDatabaseCount('orders', 0);
        Mail::assertNothingSent();
    }

    public function test_quantities_and_formats_are_checked(): void
    {
        $payload = $this->payload(['phone' => '12', 'email' => 'not-an-email', 'gstin' => 'short']);
        $payload['items'][0]['qty'] = 1000;

        $this->postJson(route('orders.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.phone', 'details.email', 'details.gstin', 'items.0.qty']);
    }

    public function test_the_order_is_kept_when_the_email_cannot_be_sent(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP is down'));

        $this->postJson(route('orders.store'), $this->payload())->assertCreated();

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_order_requests_are_rate_limited(): void
    {
        Mail::fake();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('orders.store'), $this->payload())->assertCreated();
        }

        $this->postJson(route('orders.store'), $this->payload())->assertTooManyRequests();
    }

    public function test_the_customer_gets_a_confirmation_email(): void
    {
        Mail::fake();
        config(['shop.notify_email' => 'orders@example.com']);

        $this->postJson(route('orders.store'), $this->payload())->assertCreated();

        $order = Order::sole();
        Mail::assertSent(OrderConfirmation::class, fn (OrderConfirmation $mail): bool => $mail->hasTo('asha@example.com')
            && $mail->hasReplyTo('orders@example.com')
            && $mail->order->is($order));
        Mail::assertSentCount(2);
    }

    public function test_the_confirmation_email_shows_the_order_and_what_happens_next(): void
    {
        $guestOrder = Order::factory()->create(['name' => 'Asha Patel']);

        $mail = new OrderConfirmation($guestOrder);
        $mail->assertHasSubject("We have your order request {$guestOrder->reference}");
        $mail->assertSeeInHtml('Thank you, Asha Patel');
        $mail->assertSeeInHtml('Rio (A1)');
        $mail->assertSeeInHtml('₹1,18,000');
        $mail->assertSeeInHtml('You will pay');
        $mail->assertSeeInHtml('Cash on delivery');
        $mail->assertSeeInHtml(route('register'));

        $accountOrder = Order::factory()->for(Customer::factory())->create();
        (new OrderConfirmation($accountOrder))->assertSeeInHtml(route('account.orders.show', $accountOrder->reference));
    }

    public function test_a_coupon_shows_in_the_admin_order_list_and_the_checkout_has_a_coupon_box(): void
    {
        $this->get(route('checkout'))->assertOk()->assertSee('id="applyCoupon"', false);

        $this->actingAs(User::factory()->create());
        Order::factory()->create(['bill' => ['subtotal' => 17100, 'code' => 'WELCOME5', 'discount' => 855, 'rate' => 18, 'included' => false, 'gst' => 2924, 'total' => 19169], 'total' => 19169]);

        $this->get(route('admin.orders.index'))->assertOk()->assertSee('Coupon WELCOME5: − ₹855');
    }
}
