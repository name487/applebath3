<?php

namespace Tests\Feature;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_contact_page_enquiry_is_saved_and_emailed_to_the_shop(): void
    {
        Mail::fake();
        config(['shop.notify_email' => 'sales@example.com']);

        $this->postJson(route('enquiries.store'), [
            'subject' => 'Website enquiry',
            'page' => '/contact',
            'fields' => ['Name' => 'Ravi Shah', 'Phone' => '9820012345', 'Email' => 'ravi@example.com', 'City' => 'Pune', 'Message' => 'Do you deliver to Pune?', 'Company' => ''],
        ])->assertCreated();

        $enquiry = Enquiry::sole();
        $this->assertSame('Ravi Shah', $enquiry->name);
        $this->assertSame('9820012345', $enquiry->phone);
        $this->assertSame('Pune', $enquiry->city);
        $this->assertArrayNotHasKey('Company', $enquiry->fields);

        Mail::assertSent(EnquiryReceived::class, fn (EnquiryReceived $mail): bool => $mail->hasTo('sales@example.com')
            && $mail->hasReplyTo('ravi@example.com')
            && $mail->hasSubject('Website enquiry from Ravi Shah'));
    }

    public function test_the_professionals_form_uses_mobile_for_the_phone_number(): void
    {
        Mail::fake();

        $this->postJson(route('enquiries.store'), [
            'subject' => 'Trade account request',
            'fields' => ['Name' => 'Meera Rao', 'Firm' => 'Rao Interiors', 'Mobile' => '+91 98200 54321', 'City' => 'Mumbai'],
        ])->assertCreated();

        $this->assertSame('+91 98200 54321', Enquiry::sole()->phone);
        $this->assertNull(Enquiry::sole()->email);
    }

    public function test_the_enquiry_email_lists_every_field(): void
    {
        $enquiry = Enquiry::factory()->create([
            'fields' => ['Name' => 'Ravi', 'Feature' => 'Whirlpool, Heater', 'Message' => "Line one\nLine | two"],
        ]);

        $mail = new EnquiryReceived($enquiry);

        $mail->assertSeeInHtml('Whirlpool, Heater');
        $mail->assertSeeInHtml('Line one<br>Line | two', false);
    }

    public function test_an_enquiry_needs_a_name_and_a_phone_number(): void
    {
        Mail::fake();

        $this->postJson(route('enquiries.store'), [
            'subject' => 'Website enquiry',
            'fields' => ['Email' => 'nope', 'Message' => 'Hello'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['contact.name', 'contact.phone', 'contact.email']);

        $this->assertDatabaseCount('enquiries', 0);
        Mail::assertNothingSent();
    }

    public function test_field_values_must_be_text(): void
    {
        $this->postJson(route('enquiries.store'), [
            'subject' => 'Website enquiry',
            'fields' => ['Name' => 'Ravi', 'Phone' => '9820012345', 'Message' => ['nested' => 'array']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['fields.Message']);
    }
}
