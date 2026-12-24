<?php

namespace Tests\Feature;

use App\Mail\EnquiryReceived;
use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Mail\OrderShipped;
use App\Mail\OrderStatusChanged;
use App\Mail\ServiceRequestReceived;
use App\Mail\ServiceRequestUpdated;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\ServiceRequest;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class MailDesignTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function order(): Order
    {
        return Order::factory()->create([
            'items' => [['id' => 'rio', 'name' => 'Rio', 'options' => 'A1', 'qty' => 1, 'price' => 100000, 'image' => 'images/avivo/rio.webp']],
            'awb_code' => 'AWB1',
            'courier_name' => 'Delhivery',
        ]);
    }

    /**
     * @return list<Mailable>
     */
    private function mailables(): array
    {
        $order = $this->order();
        $request = ServiceRequest::factory()->for($order)->create(['status' => 'approved', 'reply' => 'Collected Monday.']);

        return [
            new OrderConfirmation($order),
            new OrderReceived($order),
            new OrderStatusChanged($order),
            new OrderShipped($order),
            new ServiceRequestReceived($request),
            new ServiceRequestUpdated($request),
            new EnquiryReceived(Enquiry::factory()->create()),
        ];
    }

    public function test_every_email_uses_the_avivo_design_with_the_logo_attached(): void
    {
        $this->assertFileExists(public_path('images/avivo/rio.webp'));

        foreach ($this->mailables() as $mailable) {
            $html = $mailable->render();

            $this->assertStringNotContainsString('laravel.com/img/notification-logo', $html, $mailable::class);
            $this->assertStringContainsString('alt="AVIVO"', $html, $mailable::class);
            $this->assertMatchesRegularExpression('#<img src="data:image/png;base64,[^"]+" width="96" alt="AVIVO"#', $html, $mailable::class);
            $this->assertStringContainsString('All rights reserved.', $html, $mailable::class);
        }
    }

    public function test_order_emails_show_the_product_picture(): void
    {
        $html = (new OrderConfirmation($this->order()))->render();

        $this->assertMatchesRegularExpression('#<img src="data:image/jpeg;base64,[^"]+" width="72" height="56"#', $html);
        $this->assertStringContainsString('Rio (A1)', $html);
    }

    public function test_the_account_emails_use_the_avivo_design(): void
    {
        $customer = Customer::factory()->create(['name' => 'Asha']);

        $verify = (new VerifyEmail)->toMail($customer);
        $this->assertSame('mail.account.action', $verify->view);
        $this->assertSame('Confirm your email address', $verify->subject);
        $this->assertStringContainsString('/verify-email/', $verify->actionUrl);

        $reset = (new ResetPassword('token123'))->toMail($customer);
        $this->assertSame('mail.account.action', $reset->view);
        $this->assertStringContainsString('/reset-password/token123', $reset->actionUrl);

        $html = app('mailer')->render($reset->view, $reset->data());
        $this->assertStringContainsString('Hello Asha, we received a request to reset the password', $html);
        $this->assertStringContainsString('alt="AVIVO"', $html);
    }
}
