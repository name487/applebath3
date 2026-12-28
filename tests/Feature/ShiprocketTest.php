<?php

namespace Tests\Feature;

use App\Mail\OrderShipped;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Shiprocket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShiprocketTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const BASE = 'https://apiv2.shiprocket.in/v1/external';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.shiprocket.email' => 'api@example.com',
            'services.shiprocket.password' => 'secret#pass',
            'services.shiprocket.pickup_location' => 'work',
        ]);
        Cache::flush();
        Mail::fake();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $responses
     */
    private function fakeShiprocket(array $responses = []): void
    {
        Http::fake([
            self::BASE.'/auth/login' => Http::response(['token' => 'TOKEN1']),
            ...$responses,
        ]);
    }

    private function order(array $attributes = []): Order
    {
        return Order::factory()->create([
            'name' => 'Asha Patel Shah',
            'phone' => '+91 98200 12345',
            'pin' => '400 058',
            ...$attributes,
        ]);
    }

    private function package(): array
    {
        return ['weight' => 45.5, 'length' => 180, 'breadth' => 90, 'height' => 70];
    }

    public function test_staff_can_send_a_cash_on_delivery_order_to_shiprocket(): void
    {
        $this->fakeShiprocket([self::BASE.'/orders/create/adhoc' => Http::response(['order_id' => 111, 'shipment_id' => 222, 'status' => 'NEW'])]);
        $order = $this->order();

        $this->post(route('admin.orders.shipment.store', $order), $this->package())
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status', 'The order was created in Shiprocket.');

        $order->refresh();
        $this->assertSame(111, $order->shiprocket_order_id);
        $this->assertSame(222, $order->shiprocket_shipment_id);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE.'/orders/create/adhoc'
            && $request->hasHeader('Authorization', 'Bearer TOKEN1')
            && $request['order_id'] === $order->reference
            && $request['pickup_location'] === 'work'
            && $request['payment_method'] === 'COD'
            && $request['sub_total'] === 118000
            && $request['billing_customer_name'] === 'Asha'
            && $request['billing_last_name'] === 'Patel Shah'
            && $request['billing_phone'] === '9820012345'
            && $request['billing_pincode'] === '400058'
            && $request['weight'] === 45.5
            && $request['order_items'][0]['units'] === 1
            && $request['order_items'][0]['selling_price'] === 100000);
    }

    public function test_a_paid_online_order_is_sent_as_prepaid(): void
    {
        $this->fakeShiprocket([self::BASE.'/orders/create/adhoc' => Http::response(['order_id' => 1, 'shipment_id' => 2])]);
        $order = $this->order(['payment_method' => 'razorpay', 'payment_status' => 'paid']);

        $this->post(route('admin.orders.shipment.store', $order), $this->package());

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'adhoc') && $request['payment_method'] === 'Prepaid');
    }

    public function test_an_order_waiting_for_online_payment_or_cancelled_is_not_sent(): void
    {
        $this->fakeShiprocket();

        $this->post(route('admin.orders.shipment.store', $this->order(['payment_method' => 'razorpay'])), $this->package())
            ->assertSessionHasErrorsIn('shiprocket', 'shiprocket');
        $this->post(route('admin.orders.shipment.store', $this->order(['status' => 'cancelled'])), $this->package())
            ->assertSessionHasErrorsIn('shiprocket', 'shiprocket');

        Http::assertNothingSent();
    }

    public function test_shiprocket_errors_are_shown_to_staff(): void
    {
        $this->fakeShiprocket([self::BASE.'/orders/create/adhoc' => Http::response([
            'message' => 'Oops! Invalid Data.',
            'errors' => ['billing_pincode' => ['Billing pincode is not valid.']],
        ], 422)]);
        $order = $this->order();

        $this->post(route('admin.orders.shipment.store', $order), $this->package())
            ->assertSessionHasErrorsIn('shiprocket', ['shiprocket' => 'Shiprocket: Billing pincode is not valid.']);

        $this->assertNull($order->fresh()->shiprocket_order_id);
    }

    public function test_a_wrong_login_is_explained(): void
    {
        Http::fake([self::BASE.'/auth/login' => Http::response(['message' => 'Invalid email and password combination'], 400)]);

        $this->post(route('admin.orders.shipment.store', $this->order()), $this->package())
            ->assertSessionHasErrorsIn('shiprocket', ['shiprocket' => 'Shiprocket sign-in failed: Invalid email and password combination.']);
    }

    public function test_assigning_a_courier_saves_the_tracking_number_and_emails_the_customer(): void
    {
        $this->fakeShiprocket([self::BASE.'/courier/assign/awb' => Http::response([
            'awb_assign_status' => 1,
            'response' => ['data' => ['awb_code' => 'AWB123', 'courier_name' => 'Delhivery Surface']],
        ])]);
        $order = $this->order(['shiprocket_order_id' => 111, 'shiprocket_shipment_id' => 222, 'email' => 'asha@example.com']);

        $this->post(route('admin.orders.shipment.courier', $order), ['notify_customer' => '1'])
            ->assertSessionHas('status', 'A courier was assigned and asha@example.com was emailed the tracking number.');

        $order->refresh();
        $this->assertSame('AWB123', $order->awb_code);
        $this->assertSame('Delhivery Surface', $order->courier_name);
        $this->assertSame('https://shiprocket.co/tracking/AWB123', $order->trackingUrl());
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE.'/courier/assign/awb' && $request['shipment_id'] === 222);
        Mail::assertSent(OrderShipped::class, fn (OrderShipped $mail): bool => $mail->hasTo('asha@example.com'));

        (new OrderShipped($order))->assertSeeInHtml('AWB123')->assertSeeInHtml('Please keep');
    }

    public function test_pickup_label_tracking_and_cancel(): void
    {
        $this->fakeShiprocket([
            self::BASE.'/courier/generate/pickup' => Http::response(['pickup_status' => 1]),
            self::BASE.'/courier/generate/label' => Http::response(['label_created' => 1, 'label_url' => 'https://labels.example.com/a.pdf']),
            self::BASE.'/courier/track/awb/AWB123' => Http::response(['tracking_data' => ['shipment_track' => [['current_status' => 'IN TRANSIT']]]]),
            self::BASE.'/orders/cancel' => Http::response([], 204),
        ]);
        $order = $this->order(['shiprocket_order_id' => 111, 'shiprocket_shipment_id' => 222, 'awb_code' => 'AWB123']);

        $this->post(route('admin.orders.shipment.pickup', $order))->assertSessionHas('status', 'The pickup was scheduled.');
        $this->post(route('admin.orders.shipment.label', $order))->assertRedirect('https://labels.example.com/a.pdf');
        $this->post(route('admin.orders.shipment.track', $order))->assertSessionHas('status', 'Tracking was updated.');
        $this->assertSame('IN TRANSIT', $order->fresh()->shipping_status);

        $this->delete(route('admin.orders.shipment.destroy', $order))->assertSessionHas('status', 'The order was cancelled in Shiprocket.');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE.'/orders/cancel' && $request['ids'] === [111]);

        $order->refresh();
        $this->assertNotNull($order->pickup_scheduled_at);
        $this->assertSame('https://labels.example.com/a.pdf', $order->label_url);
    }

    public function test_the_login_token_is_reused_and_renewed_when_it_expires(): void
    {
        Http::fake([
            self::BASE.'/auth/login' => Http::sequence()->push(['token' => 'OLD'])->push(['token' => 'NEW']),
            self::BASE.'/courier/track/*' => function (Request $request) {
                return $request->hasHeader('Authorization', 'Bearer OLD') && Cache::get('shiprocket.renewed')
                    ? Http::response(['message' => 'Token expired'], 401)
                    : Http::response(['tracking_data' => ['shipment_track' => [['current_status' => 'DELIVERED']]]]);
            },
        ]);
        $order = $this->order(['awb_code' => 'AWB1']);
        $shiprocket = app(Shiprocket::class);

        $shiprocket->refreshTracking($order);
        $shiprocket->refreshTracking($order);
        Http::assertSentCount(3);

        Cache::put('shiprocket.renewed', true);
        $shiprocket->refreshTracking($order);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'track') && $request->hasHeader('Authorization', 'Bearer NEW'));
        $this->assertSame('DELIVERED', $order->fresh()->shipping_status);
    }

    public function test_the_package_adds_up_the_products(): void
    {
        Product::where('slug', 'rio')->update(['ship_weight' => 50, 'ship_length' => 170, 'ship_breadth' => 80, 'ship_height' => 60]);
        $order = $this->order(['items' => [
            ['id' => 'rio', 'name' => 'Rio', 'options' => '', 'qty' => 2, 'price' => 100],
            ['id' => 'gone', 'name' => 'Old product', 'options' => '', 'qty' => 1, 'price' => 100],
        ]]);

        $this->assertSame(['weight' => 140.0, 'length' => 175, 'breadth' => 85, 'height' => 185], Shiprocket::packageFor($order));

        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Create Shiprocket order')->assertSee('value="140"', false);
    }

    public function test_staff_can_record_cash_received(): void
    {
        $order = $this->order();

        $this->post(route('admin.orders.paid', $order))->assertSessionHas('status', 'The order is marked as paid.');

        $this->assertSame('paid', $order->fresh()->payment_status->value);
    }

    public function test_the_check_command_finds_or_adds_the_pickup_address(): void
    {
        $this->fakeShiprocket([
            self::BASE.'/settings/company/pickup' => Http::response(['data' => ['shipping_address' => [
                ['pickup_location' => 'home', 'address' => '1 Road', 'city' => 'Thane', 'pin_code' => '400601'],
            ]]]),
            self::BASE.'/settings/company/addpickup' => Http::response(['success' => true]),
        ]);
        config(['services.shiprocket.warehouse' => [
            'address' => '1 Warehouse Road', 'city' => 'Dombivli', 'state' => 'Maharashtra', 'pincode' => '421204', 'phone' => '9000000000',
        ]]);

        $this->artisan('shiprocket:check')->expectsOutputToContain('There is no pickup address named "work"')->assertFailed();

        $this->artisan('shiprocket:check', ['--add-pickup' => true])->expectsOutputToContain('Saved the warehouse')->assertSuccessful();
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'addpickup')
            && $request['pickup_location'] === 'work' && $request['pin_code'] === '421204');
    }

    public function test_products_can_have_their_own_packed_size(): void
    {
        $product = Product::where('slug', 'rio')->first();

        $this->get(route('admin.products.edit', $product))->assertSee('Delivery and tax codes')->assertSee('HSN code')->assertSee('Packed size');
    }
}
