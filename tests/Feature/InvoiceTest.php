<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Setting::put('invoice', [...Setting::group('invoice'), 'seller_gstin' => '27AAKFI0604C1ZW', 'seller_state' => 'Maharashtra']);
    }

    public function test_staff_can_download_an_invoice_pdf_with_a_lasting_number(): void
    {
        $first = Order::factory()->create();
        $second = Order::factory()->create();

        $this->get(route('admin.orders.show', $first))->assertSee('Download invoice');

        $response = $this->get(route('admin.orders.invoice', $first))->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('invoice-AV-0001.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $first->refresh();
        $this->assertSame(1, $first->invoice_number);
        $issuedAt = $first->invoiced_at;

        $this->travel(2)->days();
        $this->get(route('admin.orders.invoice', $first))->assertOk();
        $this->get(route('admin.orders.invoice', $second))->assertOk();

        $this->assertSame(1, $first->fresh()->invoice_number);
        $this->assertTrue($issuedAt->equalTo($first->fresh()->invoiced_at));
        $this->assertSame('AV-0002', $second->fresh()->invoiceLabel());
        $this->get(route('admin.orders.show', $first))->assertSee('Download invoice AV-0001');
    }

    public function test_orders_without_a_total_or_cancelled_get_no_invoice_number(): void
    {
        $priceOnRequest = Order::factory()->create(['total' => 0, 'bill' => ['subtotal' => 0, 'code' => '', 'discount' => 0, 'rate' => 18, 'included' => false, 'gst' => 0, 'total' => 0]]);
        $cancelled = Order::factory()->create(['status' => 'cancelled']);

        $this->get(route('admin.orders.invoice', $priceOnRequest))->assertRedirect()->assertSessionHasErrors('invoice');
        $this->get(route('admin.orders.invoice', $cancelled))->assertRedirect()->assertSessionHasErrors('invoice');

        $this->assertNull($priceOnRequest->fresh()->invoice_number);
        $this->assertNull($cancelled->fresh()->invoice_number);
        $this->get(route('admin.orders.show', $priceOnRequest))->assertDontSee('Download invoice');
    }

    public function test_a_buyer_in_the_sellers_state_pays_cgst_and_sgst(): void
    {
        $order = Order::factory()->create(['state' => 'Maharashtra']);

        $invoice = Invoice::for($order);

        $this->assertSame([
            ['label' => 'CGST (9%)', 'amount' => 9000],
            ['label' => 'SGST (9%)', 'amount' => 9000],
        ], $invoice['taxes']);
        $this->assertSame(100000, $invoice['taxable']);
        $this->assertSame(118000, $invoice['total']);
        $this->assertSame('Rupees One Lakh Eighteen Thousand Only', $invoice['words']);
    }

    public function test_a_buyer_in_another_state_pays_igst(): void
    {
        $order = Order::factory()->create(['state' => 'Goa']);

        $this->assertSame([['label' => 'IGST (18%)', 'amount' => 18000]], Invoice::for($order)['taxes']);
    }

    public function test_discounts_and_prices_that_include_gst_give_the_right_taxable_value(): void
    {
        $order = Order::factory()->create([
            'state' => 'Goa',
            'bill' => ['subtotal' => 118000, 'code' => 'WELCOME5', 'discount' => 5900, 'rate' => 18, 'included' => true, 'gst' => 17100, 'total' => 112100],
            'total' => 112100,
        ]);

        $invoice = Invoice::for($order);

        $this->assertSame(95000, $invoice['taxable']);
        $this->assertSame(5900, $invoice['discount']);
        $this->assertSame(17100, $invoice['taxes'][0]['amount']);
    }

    public function test_the_invoice_shows_both_parties_and_the_figures(): void
    {
        $order = Order::factory()->create(['company' => 'Pranav Enterprises', 'gstin' => '30abcde1234f1z5', 'state' => 'Goa']);
        $order->issueInvoiceNumber();

        $this->view('admin.orders.invoice', ['order' => $order, 'invoice' => Invoice::for($order)])
            ->assertSee('Tax Invoice #AV-0001')
            ->assertSee('27AAKFI0604C1ZW')
            ->assertSee('Pranav Enterprises')
            ->assertSee('GSTIN: 30ABCDE1234F1Z5')
            ->assertSee('IGST (18%)')
            ->assertSee('₹1,00,000.00')
            ->assertSee('₹1,18,000.00')
            ->assertSee('Rupees One Lakh Eighteen Thousand Only');
    }

    public function test_staff_can_set_the_invoice_details(): void
    {
        $settings = [
            'brand' => 'AVIVO', 'company' => 'Apple Thermo Sanitation Pvt Ltd', 'email' => 'info@example.com', 'gst_rate' => 18,
            'seller_name' => 'Indus Sourcing Solutions', 'seller_address' => '42 A, Regency Estate, Dombivli East',
            'seller_gstin' => '27aakfi0604c1zw', 'seller_state' => 'Maharashtra', 'invoice_prefix' => 'ISS/26-27/',
            'invoice_footer' => 'Thank you!',
        ];

        $this->put(route('admin.settings.update'), [...$settings, 'seller_gstin' => 'short'])->assertSessionHasErrors('seller_gstin');
        $this->put(route('admin.settings.update'), $settings)->assertSessionHasNoErrors();

        $invoice = Setting::group('invoice');
        $this->assertSame('Indus Sourcing Solutions', $invoice['seller_name']);
        $this->assertSame('27AAKFI0604C1ZW', $invoice['seller_gstin']);

        $order = Order::factory()->create();
        $order->issueInvoiceNumber();
        $this->assertSame('ISS/26-27/0001', $order->invoiceLabel());
        $this->get(route('admin.settings.edit'))->assertSee('Invoice number prefix');
    }

    public function test_amounts_are_written_in_indian_words(): void
    {
        $this->assertSame('Rupees Two Lakh Seventy-Six Thousand One Hundred Twenty Only', Invoice::words(276120));
        $this->assertSame('Rupees Twelve Crore Thirty-Four Lakh Fifty-Six Thousand Seven Hundred Eighty-Nine Only', Invoice::words(123456789));
        $this->assertSame('Rupees Ten Lakh One Only', Invoice::words(1000001));
    }

    public function test_the_admin_order_page_splits_gst_by_the_buyers_state(): void
    {
        $maharashtra = Order::factory()->create(['state' => 'Maharashtra']);
        $goa = Order::factory()->create(['state' => 'Goa']);

        $this->get(route('admin.orders.show', $maharashtra))
            ->assertSeeInOrder(['CGST (9%)', '₹9,000', 'SGST (9%)', '₹9,000', '₹1,18,000'])
            ->assertDontSee('IGST');

        $this->get(route('admin.orders.show', $goa))
            ->assertSeeInOrder(['IGST (18%)', '₹18,000'])
            ->assertDontSee('CGST');
    }

    public function test_the_customer_order_page_and_emails_split_gst_too(): void
    {
        $customer = Customer::factory()->create();
        $maharashtra = Order::factory()->for($customer)->create(['state' => 'Maharashtra']);
        $goa = Order::factory()->for($customer)->create(['state' => 'Goa', 'status' => 'cancelled']);

        $this->actingAs($customer, 'customer');
        $this->get(route('account.orders.show', $maharashtra->reference))
            ->assertSeeInOrder(['CGST (9%)', '₹9,000', 'SGST (9%)', '₹9,000'])
            ->assertDontSee('GST 18%')
            ->assertDontSee('written quotation');
        $this->get(route('account.orders.show', $goa->reference))
            ->assertSee('IGST (18%)')
            ->assertSee('Nothing to pay (order cancelled)');

        (new OrderConfirmation($maharashtra))->assertSeeInHtml('CGST (9%)')->assertSeeInHtml('SGST (9%)');
        (new OrderReceived($goa))->assertSeeInHtml('IGST (18%)');
    }

    public function test_the_seller_state_reaches_the_checkout_script(): void
    {
        $this->get(route('catalogue.script'))->assertSee('"sellerState":"Maharashtra"', false);
    }
}
