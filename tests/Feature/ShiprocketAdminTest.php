<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShiprocketLog;
use App\Models\User;
use App\Support\ShiprocketSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShiprocketAdminTest extends TestCase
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
            'services.shiprocket.pickup_pincode' => '400058',
        ]);
        Cache::flush();
        Mail::fake();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $responses
     */
    private function fake(array $responses = []): void
    {
        Http::fake([self::BASE.'/auth/login' => Http::response(['token' => 'TOKEN1']), ...$responses]);
    }

    private function shipped(array $attributes = []): Order
    {
        return Order::factory()->create(['shiprocket_order_id' => 111, 'shiprocket_shipment_id' => 222, 'pin' => '110001', ...$attributes]);
    }

    public function test_settings_are_saved_in_the_admin_panel_with_the_password_encrypted(): void
    {
        $this->fake([self::BASE.'/settings/company/pickup' => Http::response(['data' => ['shipping_address' => []]])]);
        $this->get(route('admin.shipping.settings'))->assertOk()->assertSee('API user email')->assertSee(route('shipping.webhook'));

        $this->put(route('admin.shipping.settings.update'), [
            'enabled' => '1', 'email' => 'new-api@example.com', 'password' => 'n3w-pass', 'pickup_location' => 'Andheri',
            'pickup_pincode' => '400 053', 'channel_id' => '4321', 'cod_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $stored = Setting::find('shiprocket')->value;
        $this->assertNotSame('n3w-pass', $stored['password']);
        $settings = ShiprocketSettings::all();
        $this->assertSame(['new-api@example.com', 'n3w-pass', 'Andheri', '400053', '4321'], [$settings['email'], $settings['password'], $settings['pickup_location'], $settings['pickup_pincode'], $settings['channel_id']]);

        // an empty password keeps the saved one
        $this->put(route('admin.shipping.settings.update'), ['enabled' => '1', 'email' => 'new-api@example.com', 'password' => '', 'pickup_location' => 'Andheri', 'cod_enabled' => '1']);
        $this->assertSame('n3w-pass', ShiprocketSettings::all()['password']);

        $this->fake();
        $this->post(route('admin.shipping.settings.test'))->assertSessionHas('status', fn (string $status): bool => str_starts_with($status, 'Signed in to Shiprocket.'));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'auth/login') && $request['email'] === 'new-api@example.com' && $request['password'] === 'n3w-pass');
        $this->assertStringNotContainsString('n3w-pass', ShiprocketLog::all()->toJson());
        $this->assertSame(['email' => 'new-api@example.com'], ShiprocketLog::where('endpoint', 'auth/login')->latest('id')->first()->request);
    }

    public function test_turning_shiprocket_off_hides_it_and_stops_calls(): void
    {
        ShiprocketSettings::save(['enabled' => false]);
        $order = Order::factory()->create();

        $this->get(route('admin.orders.show', $order))->assertSee('Shiprocket is turned off');
        $this->post(route('admin.orders.shipment.store', $order), ['weight' => 40, 'length' => 175, 'breadth' => 85, 'height' => 65])
            ->assertSessionHasErrors('shiprocket', null, 'shiprocket');
        Http::assertNothingSent();
    }

    public function test_cash_on_delivery_can_be_turned_off_only_with_online_payment(): void
    {
        // without Razorpay, whatever the .env on this computer says
        config(['services.razorpay.key' => null, 'services.razorpay.secret' => null]);
        $this->put(route('admin.shipping.settings.update'), ['pickup_location' => 'work', 'cod_enabled' => '0'])->assertSessionHasErrors('cod_enabled');

        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'secret']);
        $this->put(route('admin.shipping.settings.update'), ['pickup_location' => 'work', 'cod_enabled' => '0'])->assertSessionHasNoErrors();

        $this->get(route('checkout'))->assertSee('data-off hidden', false);
        $this->postJson(route('orders.store'), [
            'items' => [['id' => 'rio', 'name' => 'Rio', 'options' => 'A1', 'qty' => 1, 'price' => Product::where('slug', 'rio')->value('prices')[1]]],
            'details' => ['name' => 'A', 'phone' => '9820012345', 'email' => 'a@example.com', 'address' => '1 Road', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pin' => '400058'],
            'payment_method' => 'cod',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_pickup_addresses_are_listed_added_and_chosen(): void
    {
        $this->fake([
            self::BASE.'/settings/company/pickup' => Http::response(['data' => ['shipping_address' => [['pickup_location' => 'work', 'name' => 'Apple Thermo', 'pin_code' => '400058', 'phone_verified' => 1]]]]),
            self::BASE.'/settings/company/addpickup' => Http::response(['success' => true]),
        ]);

        $this->get(route('admin.shipping.settings'))->assertSee('Apple Thermo')->assertSee('In use');

        $this->post(route('admin.shipping.settings.pickup'), [
            'nickname' => 'Bhiwandi', 'name' => 'Store Manager', 'email' => 'store@example.com', 'phone' => '+91 98200 11111',
            'address' => 'Gala 12, Shree Complex, NH 3', 'city' => 'Bhiwandi', 'state' => 'Maharashtra', 'pincode' => '421302', 'make_default' => '1',
        ])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'addpickup') && $request['pickup_location'] === 'Bhiwandi' && $request['phone'] === '9820011111' && $request['pin_code'] === '421302');
        $this->assertSame('Bhiwandi', ShiprocketSettings::all()['pickup_location']);

        $this->post(route('admin.shipping.settings.pickup.use'), ['nickname' => 'work', 'pincode' => '400058']);
        $this->assertSame(['work', '400058'], [ShiprocketSettings::all()['pickup_location'], ShiprocketSettings::all()['pickup_pincode']]);
    }

    public function test_the_order_sent_has_sku_hsn_discount_channel_and_delivery_address(): void
    {
        ShiprocketSettings::save(['channel_id' => '777']);
        Product::where('slug', 'rio')->update(['sku' => 'AV-RIO', 'hsn_code' => '3922', 'gst_rate' => 18]);
        $this->fake([self::BASE.'/orders/create/adhoc' => Http::response(['order_id' => 1, 'shipment_id' => 2])]);
        $order = Order::factory()->create([
            'items' => [['id' => 'rio', 'name' => 'Rio', 'options' => 'Ivory, A1', 'qty' => 2, 'price' => 50000]],
            'bill' => ['subtotal' => 100000, 'code' => 'AVIVO1000', 'discount' => 1000, 'rate' => 18, 'included' => false, 'gst' => 17820, 'total' => 116820],
            'total' => 116820,
            'delivery_address' => ['name' => 'Ravi Kumar', 'phone' => '9876500000', 'address' => 'Flat 4, Sea View', 'city' => 'Pune', 'state' => 'Maharashtra', 'pin' => '411001'],
        ]);

        $this->post(route('admin.orders.shipment.store', $order), ['weight' => 40, 'length' => 175, 'breadth' => 85, 'height' => 65])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'adhoc')
            && $request['channel_id'] === '777'
            && $request['shipping_is_billing'] === false
            && $request['shipping_customer_name'] === 'Ravi' && $request['shipping_pincode'] === '411001' && $request['shipping_phone'] === '9876500000'
            && $request['total_discount'] === 1000
            && $request['order_items'][0]['sku'] === 'AV-RIO-ivory-a1'
            && $request['order_items'][0]['hsn'] === '3922'
            && $request['order_items'][0]['tax'] === '18'
            && $request['order_items'][0]['discount'] === 1000);
    }

    public function test_staff_compare_couriers_and_pick_one(): void
    {
        $this->fake([
            self::BASE.'/courier/serviceability/*' => Http::response(['data' => ['recommended_courier_company_id' => 10, 'available_courier_companies' => [
                ['courier_company_id' => 10, 'courier_name' => 'Delhivery Surface', 'rate' => 2450.5, 'estimated_delivery_days' => '5', 'etd' => 'Jan 05, 2027', 'cod' => 1, 'rating' => 4.2],
                ['courier_company_id' => 20, 'courier_name' => 'Xpressbees Cargo', 'rate' => 1980, 'estimated_delivery_days' => '7', 'etd' => 'Jan 07, 2027', 'cod' => 1, 'rating' => 3.9],
            ]]]),
            self::BASE.'/courier/assign/awb' => Http::response(['awb_assign_status' => 1, 'response' => ['data' => ['awb_code' => 'AWB777', 'courier_name' => 'Xpressbees Cargo', 'courier_company_id' => 20]]]),
        ]);
        $order = $this->shipped();

        $this->post(route('admin.orders.shipment.rates', $order))->assertSessionHas("shiprocket_rates.{$order->id}");
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'courier/serviceability')
            && $request['pickup_postcode'] === '400058' && $request['delivery_postcode'] === '110001' && (int) $request['cod'] === 1 && (int) $request['declared_value'] === 118000);

        $this->followingRedirects()->post(route('admin.orders.shipment.rates', $order))
            ->assertSeeInOrder(['Xpressbees Cargo', '₹1,980', 'Delhivery Surface', 'Recommended'])->assertSee('Choose');

        $this->post(route('admin.orders.shipment.courier', $order), ['courier_id' => 20, 'rate' => 1980, 'notify_customer' => '0'])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'assign/awb') && $request['courier_id'] === 20);
        $order->refresh();
        $this->assertSame(['AWB777', 20, 1980.0], [$order->awb_code, $order->courier_id, $order->shipping_charge]);
    }

    public function test_pickup_date_documents_tracking_history_and_delivery(): void
    {
        $this->fake([
            self::BASE.'/courier/generate/pickup' => Http::response(['pickup_status' => 1, 'response' => ['pickup_scheduled_date' => '2027-01-03 11:00:00']]),
            self::BASE.'/orders/print/invoice' => Http::response(['is_invoice_created' => true, 'invoice_url' => 'https://sr.example/invoice.pdf']),
            self::BASE.'/manifests/generate' => Http::response(['status' => 1, 'manifest_url' => 'https://sr.example/manifest.pdf']),
            self::BASE.'/courier/track/awb/*' => Http::response(['tracking_data' => [
                'etd' => '2027-01-06', 'shipment_track' => [['current_status' => 'Delivered']],
                'shipment_track_activities' => [
                    ['date' => '2027-01-06 14:00', 'activity' => 'Delivered', 'location' => 'Delhi'],
                    ['date' => '2027-01-04 09:10', 'activity' => 'In transit', 'location' => 'Mumbai hub'],
                ],
            ]]),
        ]);
        $order = $this->shipped(['awb_code' => 'AWB1', 'status' => 'confirmed']);

        $this->post(route('admin.orders.shipment.pickup', $order));
        $this->assertSame('2027-01-03', $order->fresh()->pickup_scheduled_at->timezone(config('shop.timezone'))->format('Y-m-d'));

        $this->post(route('admin.orders.shipment.invoice', $order))->assertRedirect('https://sr.example/invoice.pdf');
        $this->post(route('admin.orders.shipment.manifest', $order))->assertRedirect('https://sr.example/manifest.pdf');

        $this->post(route('admin.orders.shipment.track', $order));
        $order->refresh();
        $this->assertSame('Delivered', $order->shipping_status);
        $this->assertSame('delivered', $order->status->value);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame('2027-01-06', $order->estimated_delivery);
        $this->assertSame(['Delivered', 'In transit'], array_column($order->tracking_history, 'activity'));
        $this->assertSame(['https://sr.example/invoice.pdf', 'https://sr.example/manifest.pdf'], [$order->invoice_url, $order->manifest_url]);

        $this->get(route('admin.orders.show', $order))->assertSee('Tracking history')->assertSee('Mumbai hub');
    }

    public function test_a_shipment_can_be_cancelled_on_its_own_and_the_address_changed(): void
    {
        $this->fake([
            self::BASE.'/orders/cancel/shipment/awbs' => Http::response(['message' => 'ok']),
            self::BASE.'/orders/address/update' => Http::response(['message' => 'Address updated']),
        ]);
        $order = $this->shipped(['awb_code' => 'AWB1', 'courier_name' => 'Delhivery']);
        $address = ['name' => 'Ravi Kumar', 'phone' => '98765 00000', 'address' => 'Flat 4, Sea View', 'city' => 'Pune', 'state' => 'Maharashtra', 'pin' => '411 001'];

        $this->put(route('admin.orders.shipment.address', $order), $address)->assertSessionHasErrors('shiprocket', null, 'shiprocket');

        $this->post(route('admin.orders.shipment.cancel-shipment', $order));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'cancel/shipment/awbs') && $request['awbs'] === ['AWB1']);
        $this->assertNull($order->fresh()->awb_code);
        $this->assertSame(222, $order->fresh()->shiprocket_shipment_id);

        $this->put(route('admin.orders.shipment.address', $order), $address)->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'address/update') && $request['order_id'] === 111 && $request['shipping_pincode'] === '411001');
        $this->assertSame('411001', $order->fresh()->delivery_address['pin']);
    }

    public function test_a_return_is_created_and_given_a_courier(): void
    {
        $this->fake([
            self::BASE.'/settings/company/pickup' => Http::response(['data' => ['shipping_address' => [['pickup_location' => 'work', 'name' => 'Apple Thermo', 'address' => 'Shop 6-7, Green Court', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pin_code' => '400058', 'phone' => '9820000000', 'email' => 'w@example.com']]]]),
            self::BASE.'/orders/create/return' => Http::response(['order_id' => 900, 'shipment_id' => 901, 'status' => 'RETURN PENDING']),
            self::BASE.'/courier/assign/awb' => Http::response(['awb_assign_status' => 1, 'response' => ['data' => ['awb_code' => 'RET1']]]),
        ]);
        $order = $this->shipped(['awb_code' => 'AWB1', 'status' => 'delivered', 'delivered_at' => now()]);

        $this->get(route('admin.orders.show', $order))->assertSee('Create return in Shiprocket');
        $this->post(route('admin.orders.shipment.return', $order), ['reason' => 'Damaged in transit'])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'create/return')
            && $request['order_id'] === $order->reference.'-R1'
            && $request['pickup_pincode'] === '110001'
            && $request['shipping_pincode'] === '400058'
            && $request['payment_method'] === 'PREPAID');
        $this->assertSame([900, 901], [$order->fresh()->return_shiprocket_order_id, $order->fresh()->return_shipment_id]);

        $this->post(route('admin.orders.shipment.return.courier', $order));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'assign/awb') && $request['shipment_id'] === 901 && $request['is_return'] === 1);
        $this->assertSame('RET1', $order->fresh()->return_awb_code);
    }

    public function test_failed_deliveries_are_listed_and_answered(): void
    {
        $order = $this->shipped(['awb_code' => 'AWB9']);
        $this->fake([
            self::BASE.'/ndr/all' => Http::response(['data' => [['awb_code' => 'AWB9', 'channel_order_id' => $order->reference, 'reason' => 'Customer not available', 'attempts' => 2]]]),
            self::BASE.'/ndr/AWB9/action' => Http::response(['message' => 'ok']),
        ]);

        $this->get(route('admin.shipping.ndr'))->assertOk()->assertSee('Customer not available')->assertSee($order->reference)->assertSee('Deliver again');

        $this->post(route('admin.shipping.ndr.answer', 'AWB9'), ['action' => 'return', 'comments' => 'Refused'])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'ndr/AWB9/action') && $request['action'] === 'return' && $request['comments'] === 'Refused');
        $this->assertSame('RTO requested', $order->fresh()->shipping_status);
    }

    public function test_the_webhook_needs_the_token_and_updates_tracking(): void
    {
        $order = $this->shipped(['awb_code' => 'AWB5']);
        $token = ShiprocketSettings::webhookToken();
        $payload = ['awb' => 'AWB5', 'current_status' => 'OUT FOR DELIVERY', 'etd' => '2027-01-08', 'scans' => [['date' => '2027-01-08 08:00', 'activity' => 'Out for delivery', 'location' => 'Delhi']]];

        $this->postJson(route('shipping.webhook'), $payload)->assertUnauthorized();
        $this->postJson(route('shipping.webhook'), $payload, ['x-api-key' => 'wrong'])->assertUnauthorized();

        $this->postJson(route('shipping.webhook'), $payload, ['x-api-key' => $token])->assertOk()->assertJson(['message' => 'Updated']);
        $order->refresh();
        $this->assertSame(['OUT FOR DELIVERY', '2027-01-08', 'Out for delivery'], [$order->shipping_status, $order->estimated_delivery, $order->tracking_history[0]['activity']]);
        $this->assertSame('in', ShiprocketLog::latest('id')->first()->direction);

        $this->postJson(route('shipping.webhook'), ['awb' => 'UNKNOWN', 'current_status' => 'Delivered'], ['x-api-key' => $token])->assertOk()->assertJson(['message' => 'Ignored']);
    }

    public function test_the_overview_and_api_log_pages(): void
    {
        $this->shipped(['awb_code' => 'A1', 'shipping_status' => 'In Transit', 'shipping_charge' => 1500]);
        $this->shipped(['awb_code' => 'A2', 'shipping_status' => 'RTO Delivered', 'shipping_charge' => 900]);
        $this->shipped(['awb_code' => 'A3', 'shipping_status' => 'Delivered', 'status' => 'delivered', 'shipping_charge' => 1000]);
        ShiprocketLog::create(['method' => 'POST', 'endpoint' => 'orders/create/adhoc', 'request' => ['order_id' => 'X'], 'status' => 422, 'response' => '{"message":"Invalid pincode"}']);

        $this->get(route('admin.shipping.report'))->assertOk()
            ->assertSee('Returned to us (RTO)')->assertSee('₹3,400')->assertSee('RTO Delivered');
        $this->get(route('admin.shipping.logs', ['errors' => 1]))->assertOk()->assertSee('orders/create/adhoc')->assertSee('Invalid pincode');
    }
}
