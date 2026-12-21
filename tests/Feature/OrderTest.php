<?php

namespace Tests\Feature;

use App\Mail\OrderReceived;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $details = []): array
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
            'items' => [
                ['id' => 'rio', 'name' => 'Rio', 'options' => 'Rio-I, A1', 'qty' => 2, 'price' => 100000, 'image' => 'images/avivo/rio.webp'],
                ['id' => 'cello', 'name' => 'Cello', 'options' => '', 'qty' => 1, 'price' => 0],
            ],
            'bill' => ['subtotal' => 200000, 'code' => 'WELCOME5', 'discount' => 10000, 'rate' => 18, 'included' => false, 'gst' => 34200, 'total' => 224200],
        ];
    }

    public function test_an_order_request_is_saved_and_emailed_to_the_shop(): void
    {
        Mail::fake();
        config(['shop.notify_email' => 'orders@example.com']);

        $response = $this->postJson(route('orders.store'), $this->payload());

        $response->assertCreated()->assertJsonStructure(['reference']);
        $order = Order::sole();
        $this->assertSame($response->json('reference'), $order->reference);
        $this->assertMatchesRegularExpression('/^ABT-\d{8}-[A-Z0-9]{4}$/', $order->reference);
        $this->assertSame('Asha Patel', $order->name);
        $this->assertSame('Yes', $order->details['install']);
        $this->assertCount(2, $order->items);
        $this->assertSame(224200, $order->total);

        Mail::assertSent(OrderReceived::class, fn (OrderReceived $mail): bool => $mail->hasTo('orders@example.com')
            && $mail->hasReplyTo('asha@example.com')
            && $mail->order->is($order));
    }

    public function test_the_order_email_lists_the_products_and_customer_details(): void
    {
        $order = Order::factory()->create([
            'details' => [...$this->payload()['details'], 'notes' => "Ivory <b>please</b>\nThird floor | no lift"],
            'items' => $this->payload()['items'],
            'bill' => $this->payload()['bill'],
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
}
