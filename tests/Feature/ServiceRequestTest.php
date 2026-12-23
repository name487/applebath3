<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceRequestStatus;
use App\Mail\ServiceRequestReceived;
use App\Mail\ServiceRequestUpdated;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['shop.notify_email' => 'orders@example.com', 'services.razorpay.key' => 'rzp_test_key', 'services.razorpay.secret' => 'test_secret']);
        $this->customer = Customer::factory()->create();
    }

    private function order(array $attributes = []): Order
    {
        return Order::factory()->for($this->customer)->create(['email' => 'asha@example.com', ...$attributes]);
    }

    private function ask(Order $order, array $data): TestResponse
    {
        return $this->actingAs($this->customer, 'customer')
            ->from(route('account.orders.show', $order->reference))
            ->post(route('account.orders.requests.store', $order->reference), $data);
    }

    public function test_a_customer_can_ask_to_cancel_before_the_courier_has_the_order(): void
    {
        $order = $this->order();

        $this->actingAs($this->customer, 'customer')->get(route('account.orders.show', $order->reference))
            ->assertSee('Need help with this order?')
            ->assertSee('Cancel the order')
            ->assertDontSee('Return and refund');

        $this->ask($order, ['type' => 'cancel', 'reason' => 'Ordered by mistake', 'details' => 'Wrong size.'])
            ->assertRedirect(route('account.orders.show', $order->reference))
            ->assertSessionHas('status');

        $request = ServiceRequest::sole();
        $this->assertSame(ServiceRequestStatus::Pending, $request->status);
        $this->assertTrue($request->customer->is($this->customer));
        Mail::assertSent(ServiceRequestReceived::class, fn (ServiceRequestReceived $mail): bool => $mail->hasTo('orders@example.com'));

        $this->get(route('account.orders.show', $order->reference))
            ->assertSee('Waiting for our team')
            ->assertSee('Withdraw request')
            ->assertDontSee('Send Request');
    }

    public function test_cancelling_is_not_offered_once_a_courier_has_the_order(): void
    {
        $order = $this->order(['awb_code' => 'AWB1']);

        $this->ask($order, ['type' => 'cancel', 'reason' => 'Ordered by mistake'])->assertSessionHasErrorsIn('service', 'type');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_returns_and_replacements_are_allowed_only_within_the_window_after_delivery(): void
    {
        $order = $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(3)]);

        $this->ask($order, [
            'type' => 'replacement',
            'reason' => 'Damaged on arrival',
            'details' => 'Crack near the drain.',
            'photos' => [UploadedFile::fake()->image('crack.jpg')],
        ])->assertSessionHasNoErrors();

        $request = ServiceRequest::sole();
        $this->assertCount(1, $request->photoPaths());
        Storage::disk('local')->assertExists($request->photoPaths()[0]);

        $late = $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(8)]);
        $this->ask($late, ['type' => 'return', 'reason' => 'Quality problem'])->assertSessionHasErrorsIn('service', 'type');
        $this->ask($late, ['type' => 'other', 'reason' => 'Warranty claim', 'details' => 'Jets stopped working.'])->assertSessionHasNoErrors();
    }

    public function test_requests_are_checked(): void
    {
        $order = $this->order();

        $this->ask($order, ['type' => 'cancel', 'reason' => 'Damaged on arrival'])->assertSessionHasErrorsIn('service', 'reason');
        $this->ask($order, ['type' => 'cancel', 'reason' => 'Other reason'])->assertSessionHasErrorsIn('service', 'details');
        $this->ask($order, [
            'type' => 'cancel', 'reason' => 'Changed my mind',
            'photos' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrorsIn('service', 'photos.0');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_only_one_request_can_be_open_and_it_can_be_withdrawn(): void
    {
        $order = $this->order();
        $this->ask($order, ['type' => 'cancel', 'reason' => 'Changed my mind']);
        $this->ask($order, ['type' => 'other', 'reason' => 'Installation help', 'details' => 'Hello'])->assertSessionHasErrorsIn('service', 'service');

        $request = ServiceRequest::sole();
        $this->delete(route('account.orders.requests.destroy', [$order->reference, $request]))->assertSessionHas('status', 'Your request was withdrawn.');

        $this->assertSame(ServiceRequestStatus::Withdrawn, $request->fresh()->status);
        $this->ask($order, ['type' => 'other', 'reason' => 'Installation help', 'details' => 'Hello'])->assertSessionHasNoErrors();
    }

    public function test_customers_cannot_touch_someone_elses_order(): void
    {
        $theirs = Order::factory()->for(Customer::factory())->create();
        $request = ServiceRequest::factory()->for($theirs)->create();

        $this->actingAs($this->customer, 'customer')
            ->post(route('account.orders.requests.store', $theirs->reference), ['type' => 'cancel', 'reason' => 'Changed my mind'])
            ->assertNotFound();
        $this->delete(route('account.orders.requests.destroy', [$theirs->reference, $request]))->assertNotFound();
    }

    public function test_approving_a_cancellation_cancels_the_order_and_emails_the_customer(): void
    {
        $order = $this->order();
        $request = ServiceRequest::factory()->for($order)->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.orders.show', $order))->assertSee('Returns &amp; cancellations', false)->assertSee('Approve (cancels the order)');
        $this->get(route('admin.requests.index'))->assertSee($order->reference);

        $this->put(route('admin.requests.update', $request), ['status' => 'approved', 'reply' => 'Done, no charge.', 'notify_customer' => '1'])
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(ServiceRequestStatus::Approved, $request->fresh()->status);
        Mail::assertSent(ServiceRequestUpdated::class, fn (ServiceRequestUpdated $mail): bool => $mail->hasTo('asha@example.com'));
        (new ServiceRequestUpdated($request->fresh()))->assertSeeInHtml('is approved')->assertSeeInHtml('Done, no charge.');
    }

    public function test_a_paid_online_order_can_be_refunded_through_razorpay(): void
    {
        Http::fake(['api.razorpay.com/v1/payments/pay_ABC/refund' => Http::response(['id' => 'rfnd_1', 'status' => 'processed'])]);
        $order = $this->order(['status' => OrderStatus::Delivered, 'payment_method' => 'razorpay', 'payment_status' => 'paid', 'razorpay_payment_id' => 'pay_ABC']);
        $request = ServiceRequest::factory()->for($order)->create(['type' => 'return', 'reason' => 'Damaged on arrival']);
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.requests.update', $request), [
            'status' => 'completed', 'refund_amount' => 118000, 'refund_via_razorpay' => '1', 'notify_customer' => '1',
        ])->assertSessionHas('status', 'Request updated and the refund was sent through Razorpay.');

        Http::assertSent(fn (Request $sent): bool => $sent['amount'] === 11800000 && $sent['notes']['reference'] === $order->reference);
        $this->assertSame('rfnd_1', $request->fresh()->razorpay_refund_id);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);

        $this->put(route('admin.requests.update', $request), ['status' => 'completed', 'refund_amount' => 100])->assertSessionHasErrors('refund_amount');
        Http::assertSentCount(1);
    }

    public function test_refunds_are_checked(): void
    {
        $cod = $this->order(['payment_status' => 'paid']);
        $request = ServiceRequest::factory()->for($cod)->create(['type' => 'return']);
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.requests.update', $request), ['status' => 'completed', 'refund_amount' => 999999])->assertSessionHasErrors('refund_amount');
        $this->put(route('admin.requests.update', $request), ['status' => 'completed', 'refund_amount' => 5000, 'refund_via_razorpay' => '1'])->assertSessionHasErrors('refund_amount');

        $this->put(route('admin.requests.update', $request), ['status' => 'completed', 'refund_amount' => 5000])->assertSessionHasNoErrors();
        $this->assertSame(5000, $request->fresh()->refund_amount);
        $this->assertSame(PaymentStatus::Paid, $cod->fresh()->payment_status);
        Http::assertNothingSent();
    }

    public function test_photos_are_private_to_staff(): void
    {
        Storage::disk('local')->put('service-requests/x/a.jpg', 'image');
        $request = ServiceRequest::factory()->create(['photos' => ['service-requests/x/a.jpg']]);

        $this->get(route('admin.requests.photo', [$request, 0]))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.requests.photo', [$request, 0]))->assertOk();
        $this->get(route('admin.requests.photo', [$request, 5]))->assertNotFound();
    }

    public function test_marking_an_order_delivered_starts_the_return_window(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create());

        $this->put(route('admin.orders.update', $order), ['status' => 'delivered']);

        $this->assertNotNull($order->fresh()->delivered_at);
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $order->fresh()->returnDeadline()->timestamp, 5);
    }
}
