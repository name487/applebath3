<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\SuspiciousIp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FormProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * @return array<string, mixed>
     */
    private function enquiry(array $extra = []): array
    {
        return [
            'subject' => 'Website enquiry',
            'page' => '/contact',
            'fields' => ['Name' => 'Ravi Shah', 'Phone' => '9820012345', 'Email' => 'ravi@example.com', 'Message' => 'Do you deliver to Pune?'],
            'website_url' => '',
            'form_time' => Crypt::encryptString((string) now()->subSeconds(30)->timestamp),
            ...$extra,
        ];
    }

    public function test_every_public_form_carries_the_hidden_fields(): void
    {
        foreach (['contact', 'customize', 'professionals', 'steam', 'sauna', 'video-demo', 'checkout', 'login', 'register', 'password.request', 'admin.login'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('name="website_url"', false)->assertSee('name="form_time"', false);
        }
        $this->get(route('product', ['id' => 'rio']))->assertSee('<template id="formguard">', false);
    }

    public function test_a_person_gets_through_and_the_hidden_fields_are_not_saved(): void
    {
        $this->postJson(route('enquiries.store'), $this->enquiry())->assertCreated();

        $this->assertArrayNotHasKey('website_url', Enquiry::sole()->fields);
        $this->assertDatabaseCount('suspicious_ips', 0);
    }

    public function test_the_honeypot_field_catches_bots(): void
    {
        $this->postJson(route('enquiries.store'), $this->enquiry(['website_url' => 'http://spam.example']), ['REMOTE_ADDR' => '203.0.113.7'])
            ->assertUnprocessable()->assertJsonValidationErrors('form');

        $this->assertDatabaseCount('enquiries', 0);
        $ip = SuspiciousIp::sole();
        $this->assertSame(['203.0.113.7', 'honeypot', '/enquiries', 1], [$ip->ip, $ip->last_reason, $ip->last_path, $ip->hits]);
    }

    public function test_forms_sent_too_fast_or_altered_are_refused(): void
    {
        $this->postJson(route('enquiries.store'), $this->enquiry(['form_time' => Crypt::encryptString((string) now()->timestamp)]))->assertUnprocessable();
        $this->assertSame('too_fast', SuspiciousIp::sole()->last_reason);

        $this->postJson(route('enquiries.store'), $this->enquiry(['form_time' => '12345']))->assertUnprocessable();
        $this->assertSame('bad_token', SuspiciousIp::sole()->last_reason);
        $this->assertSame(2, SuspiciousIp::sole()->hits);
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_the_sign_in_honeypot_sends_the_visitor_back_with_a_message(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => 'a@example.com', 'password' => 'secret123', 'website_url' => 'x'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('form');
        $this->assertSame('/login', SuspiciousIp::sole()->last_path);
    }

    public function test_going_over_the_rate_limit_is_recorded(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('enquiries.store'), $this->enquiry())->assertCreated();
        }

        $this->postJson(route('enquiries.store'), $this->enquiry())->assertTooManyRequests();
        $this->assertSame('rate_limit', SuspiciousIp::sole()->last_reason);
    }

    public function test_repeat_offenders_are_blocked_and_staff_can_unblock_them(): void
    {
        for ($i = 0; $i < SuspiciousIp::BLOCK_AFTER; $i++) {
            $this->postJson(route('enquiries.store'), $this->enquiry(['website_url' => 'spam']));
        }

        $ip = SuspiciousIp::sole();
        $this->assertTrue($ip->isBlocked());
        $this->assertTrue($ip->blocked_until->between(now()->addHours(23), now()->addHours(25)));

        // a proper form from the blocked address is refused too
        $this->postJson(route('enquiries.store'), $this->enquiry())->assertTooManyRequests();
        $this->assertSame('blocked', $ip->fresh()->last_reason);
        // browsing still works
        $this->get(route('contact'))->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.security.index'))->assertOk()->assertSee('127.0.0.1')->assertSee('Blocked')->assertSee('Filled the hidden field');

        $this->post(route('admin.security.unblock', $ip));
        $this->assertFalse($ip->fresh()->isBlocked());
        $this->postJson(route('enquiries.store'), $this->enquiry())->assertCreated();

        $this->post(route('admin.security.block', $ip));
        $this->assertTrue($ip->fresh()->blocked_forever);
        $this->delete(route('admin.security.destroy', $ip));
        $this->assertDatabaseCount('suspicious_ips', 0);
    }
}
