<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function customer(array $attributes = []): Customer
    {
        return Customer::factory()->create(['name' => 'Asha Patel', 'email' => 'asha@example.com', ...$attributes]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function accountPages(): array
    {
        return [
            'dashboard' => ['account.dashboard'],
            'orders' => ['account.orders.index'],
            'enquiries' => ['account.enquiries.index'],
            'details' => ['account.profile.edit'],
            'password' => ['account.password.edit'],
        ];
    }

    #[DataProvider('accountPages')]
    public function test_guests_are_sent_to_the_customer_sign_in_page(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('accountPages')]
    public function test_customers_can_open_every_account_page(string $route): void
    {
        $customer = $this->customer();
        Order::factory()->for($customer)->create();
        Enquiry::factory()->for($customer)->create();

        $this->actingAs($customer, 'customer')->get(route($route))
            ->assertOk()
            ->assertSee('Asha Patel')
            ->assertSee('Sign out');
    }

    public function test_the_sign_in_pages_render_for_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Forgot your password?');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('password.request'))->assertOk()->assertSee('Reset your password');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'asha@example.com']))
            ->assertOk()->assertSee('asha@example.com');
    }

    public function test_a_shopper_can_create_an_account(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Asha Patel',
            'email' => ' Asha@Example.com ',
            'phone' => '+91 98200 12345',
            'password' => 'bathtime99',
            'password_confirmation' => 'bathtime99',
            'terms' => '1',
        ])->assertRedirect(route('account.dashboard'));

        $customer = Customer::sole();
        $this->assertSame('asha@example.com', $customer->email);
        $this->assertNull($customer->email_verified_at);
        $this->assertTrue(Hash::check('bathtime99', $customer->password));
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertGuest('web');
        Notification::assertSentTo($customer, VerifyEmail::class);

        $this->get(route('account.dashboard'))->assertSee('Please confirm your email address');
    }

    public function test_sign_up_is_validated(): void
    {
        $this->customer();

        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'asha@example.com',
            'phone' => '123',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'password', 'terms']);

        $this->assertSame(1, Customer::count());
        $this->assertGuest('customer');
    }

    public function test_customers_can_sign_in_and_out(): void
    {
        $customer = $this->customer();

        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('customer');

        $this->post(route('login.store'), ['email' => 'ASHA@example.com', 'password' => 'password'])
            ->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticatedAs($customer, 'customer');

        $this->get(route('login'))->assertRedirect(route('account.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest('customer');
    }

    public function test_signing_in_returns_to_the_page_the_customer_wanted(): void
    {
        $this->customer();

        $this->get(route('account.orders.index'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'password'])
            ->assertRedirect(route('account.orders.index'));
    }

    public function test_signing_in_from_a_wishlist_heart_returns_to_that_product(): void
    {
        $this->customer();

        $this->get(route('login', ['return' => '/product?id=kana']))->assertOk();

        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'password'])
            ->assertRedirect(url('/product?id=kana'));
    }

    public function test_creating_an_account_from_a_wishlist_heart_returns_to_that_product(): void
    {
        Notification::fake();

        $this->get(route('register', ['return' => '/products?cat=bathtubs']))->assertOk();

        $this->post(route('register.store'), [
            'name' => 'Asha Patel',
            'email' => 'asha@example.com',
            'phone' => '+91 98200 12345',
            'password' => 'bathtime99',
            'password_confirmation' => 'bathtime99',
            'terms' => '1',
        ])->assertRedirect(url('/products?cat=bathtubs'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function returnPagesOnOtherSites(): array
    {
        return [
            'full address' => ['https://evil.example.com/'],
            'protocol-relative' => ['//evil.example.com/'],
            'backslash trick' => ['/\\evil.example.com/'],
        ];
    }

    #[DataProvider('returnPagesOnOtherSites')]
    public function test_signing_in_never_returns_to_another_website(string $return): void
    {
        $this->customer();

        $this->get(route('login', ['return' => $return]))->assertOk();

        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'password'])
            ->assertRedirect(route('account.dashboard'));
    }

    public function test_the_header_tells_the_page_whether_a_customer_is_signed_in(): void
    {
        $this->get(route('home'))->assertSee('data-customer="0"', false);

        $this->actingAs($this->customer(), 'customer')->get(route('home'))->assertSee('data-customer="1"', false);
    }

    public function test_customer_and_staff_accounts_are_kept_apart(): void
    {
        $customer = $this->customer();
        User::factory()->create(['email' => 'staff@example.com']);

        $this->post(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post(route('admin.login.store'), ['email' => 'asha@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->actingAs($customer, 'customer')->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_a_customer_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $customer = $this->customer();

        $this->post(route('password.email'), ['email' => 'asha@example.com'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($customer, ResetPassword::class, function (ResetPassword $notification) use (&$token, $customer): bool {
            $token = $notification->token;

            return str_contains($notification->toMail($customer)->actionUrl, '/reset-password/');
        });

        $this->post(route('password.store'), [
            'token' => 'not-the-token',
            'email' => 'asha@example.com',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'asha@example.com',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpassword1', $customer->fresh()->password));
    }

    public function test_the_reset_form_does_not_say_whether_an_account_exists(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_confirming_the_email_brings_in_earlier_guest_orders_and_enquiries(): void
    {
        $customer = $this->customer(['email_verified_at' => null]);
        $guestOrder = Order::factory()->create(['email' => 'Asha@Example.com']);
        $someoneElse = Order::factory()->create(['email' => 'other@example.com']);
        $enquiry = Enquiry::factory()->create(['email' => 'asha@example.com']);

        $this->actingAs($customer, 'customer');
        $this->get(route('account.orders.index'))->assertDontSee($guestOrder->reference);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $customer->id,
            'hash' => sha1('wrong@example.com'),
        ]))->assertForbidden();

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $customer->id,
            'hash' => sha1('asha@example.com'),
        ]))->assertRedirect(route('account.dashboard'));

        $this->assertTrue($customer->fresh()->hasVerifiedEmail());
        $this->assertTrue($guestOrder->fresh()->customer->is($customer));
        $this->assertNull($someoneElse->fresh()->customer_id);
        $this->assertTrue($enquiry->fresh()->customer->is($customer));

        $this->get(route('account.orders.index'))->assertSee($guestOrder->reference)->assertDontSee($someoneElse->reference);
    }

    public function test_unconfirmed_accounts_do_not_see_guest_orders_for_their_email(): void
    {
        $order = Order::factory()->create(['email' => 'asha@example.com']);
        $this->customer(['email_verified_at' => null]);

        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'password']);

        $this->assertNull($order->fresh()->customer_id);
    }

    public function test_the_confirmation_email_can_be_sent_again(): void
    {
        Notification::fake();
        $customer = $this->customer(['email_verified_at' => null]);

        $this->actingAs($customer, 'customer')->post(route('verification.send'))->assertSessionHas('status');

        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_orders_placed_while_signed_in_are_saved_to_the_account(): void
    {
        Mail::fake();
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')->postJson(route('orders.store'), [
            'details' => [
                'name' => 'Asha Patel', 'phone' => '+91 98200 12345', 'email' => 'asha@example.com',
                'address' => '12 Juhu Lane', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pin' => '400058',
            ],
            'items' => [['id' => 'rio', 'name' => 'Rio', 'options' => 'Rio-I, A1', 'qty' => 1, 'price' => 117000]],
            'bill' => ['code' => ''],
        ])->assertCreated();

        $order = Order::sole();
        $this->assertTrue($order->customer->is($customer));

        $this->get(route('account.orders.show', $order->reference))
            ->assertOk()
            ->assertSee('Rio')
            ->assertSee('Quotation sent')
            ->assertSee('₹1,38,060');
    }

    public function test_enquiries_sent_while_signed_in_are_saved_to_the_account(): void
    {
        Mail::fake();
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')->postJson(route('enquiries.store'), [
            'subject' => 'Website enquiry',
            'fields' => ['Name' => 'Asha Patel', 'Phone' => '9820012345', 'Message' => 'Do you deliver to Pune?'],
        ])->assertCreated();

        $this->assertTrue(Enquiry::sole()->customer->is($customer));
        $this->get(route('account.enquiries.index'))->assertSee('Do you deliver to Pune?')->assertSee('Received');
    }

    public function test_customers_only_see_their_own_orders(): void
    {
        $customer = $this->customer();
        $mine = Order::factory()->for($customer)->create(['status' => OrderStatus::Confirmed, 'admin_notes' => 'Secret team note']);
        $theirs = Order::factory()->for(Customer::factory())->create();

        $this->actingAs($customer, 'customer');

        $this->get(route('account.orders.index'))->assertSee($mine->reference)->assertDontSee($theirs->reference);
        $this->get(route('account.orders.show', $mine->reference))
            ->assertOk()
            ->assertSee('Your order is confirmed')
            ->assertDontSee('Secret team note');
        $this->get(route('account.orders.show', $theirs->reference))->assertNotFound();
    }

    public function test_checkout_is_filled_in_from_the_account(): void
    {
        $customer = $this->customer(['company' => 'Patel Interiors', 'state' => 'Gujarat']);

        $this->get(route('checkout'))->assertSee('create an account');

        $this->actingAs($customer, 'customer')->get(route('checkout'))
            ->assertOk()
            ->assertDontSee('create an account')
            ->assertSee('value="Asha Patel"', false)
            ->assertSee('value="Patel Interiors"', false)
            ->assertSee('<option selected>Gujarat</option>', false);
    }

    public function test_the_header_links_to_the_account(): void
    {
        $this->get(route('home'))->assertSee(route('login'));

        $this->actingAs($this->customer(), 'customer')->get(route('home'))
            ->assertSee(route('account.dashboard'))
            ->assertSee('<span class="account-name">Asha</span>', false);
    }

    public function test_a_customer_can_update_their_details(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')->put(route('account.profile.update'), [
            'name' => 'Asha P. Patel',
            'email' => 'asha@example.com',
            'phone' => '9820012345',
            'company' => 'Patel Interiors',
            'gstin' => '27aapfu0939f1zv',
            'address' => '4 Linking Road',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pin' => '400050',
        ])->assertRedirect(route('account.profile.edit'));

        $customer->refresh();
        $this->assertSame('Asha P. Patel', $customer->name);
        $this->assertSame('27AAPFU0939F1ZV', $customer->gstin);
        $this->assertSame('400050', $customer->pin);
        $this->assertTrue($customer->hasVerifiedEmail());
    }

    public function test_a_new_email_address_has_to_be_confirmed_again(): void
    {
        Notification::fake();
        $customer = $this->customer();
        Customer::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($customer, 'customer')
            ->put(route('account.profile.update'), ['name' => 'Asha', 'email' => 'taken@example.com', 'phone' => '9820012345'])
            ->assertSessionHasErrors('email');

        $this->put(route('account.profile.update'), ['name' => 'Asha', 'email' => 'new@example.com', 'phone' => '9820012345', 'state' => 'Nowhere'])
            ->assertSessionHasErrors('state');

        $this->put(route('account.profile.update'), ['name' => 'Asha', 'email' => 'New@Example.com', 'phone' => '9820012345'])
            ->assertRedirect(route('account.profile.edit'));

        $customer->refresh();
        $this->assertSame('new@example.com', $customer->email);
        $this->assertFalse($customer->hasVerifiedEmail());
        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_a_customer_can_change_their_password(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer, 'customer');

        $this->put(route('account.password.update'), [
            'current_password' => 'wrong',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'newpassword1',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('account.password.edit'));

        $this->assertTrue(Hash::check('newpassword1', $customer->fresh()->password));
    }

    public function test_a_customer_can_delete_their_account_and_orders_stay_with_the_shop(): void
    {
        $customer = $this->customer();
        $order = Order::factory()->for($customer)->create();
        $this->actingAs($customer, 'customer');

        $this->delete(route('account.profile.destroy'), ['password' => 'wrong'])
            ->assertSessionHasErrorsIn('deleteAccount', 'password');
        $this->assertModelExists($customer);

        $this->delete(route('account.profile.destroy'), ['password' => 'password'])->assertRedirect(route('home'));

        $this->assertModelMissing($customer);
        $this->assertGuest('customer');
        $this->assertNull($order->fresh()->customer_id);
    }

    public function test_staff_can_see_customers_and_their_orders(): void
    {
        $customer = $this->customer(['phone' => '9820099999']);
        $order = Order::factory()->for($customer)->create();
        Customer::factory()->create(['name' => 'Ravi Shah']);

        $this->actingAs(User::factory()->create(), 'web');

        $this->get(route('admin.customers.index', ['q' => '98200999']))
            ->assertOk()->assertSee('Asha Patel')->assertDontSee('Ravi Shah');
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee($order->reference);
        $this->get(route('admin.orders.show', $order))->assertSee(route('admin.customers.show', $customer));
    }

    public function test_the_wishlist_is_saved_to_the_account(): void
    {
        Product::where('slug', 'cello')->update(['is_active' => false]);
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')
            ->putJson(route('account.wishlist.update'), ['ids' => ['rio', 'cello', 'no-such-tub', 'rio']])
            ->assertOk()
            ->assertExactJson(['ids' => ['rio']]);

        $this->assertSame(['rio'], $customer->fresh()->wishlistIds());

        $this->get(route('home'))
            ->assertSee('data-wishlist="[&quot;rio&quot;]"', false)
            ->assertSee('data-wishlist-url="'.route('account.wishlist.update').'"', false);

        $this->putJson(route('account.wishlist.update'), ['ids' => []])->assertOk();
        $this->assertSame([], $customer->fresh()->wishlistIds());
    }

    public function test_guests_cannot_save_a_wishlist(): void
    {
        $this->putJson(route('account.wishlist.update'), ['ids' => ['rio']])->assertUnauthorized();

        $this->get(route('home'))->assertSee('data-customer="0"', false)->assertDontSee('data-wishlist=', false);
    }

    public function test_the_page_after_signing_out_tells_the_browser_to_forget_the_account(): void
    {
        $this->actingAs($this->customer(), 'customer');

        $this->followingRedirects()->post(route('logout'))->assertSee('data-signed-out="1"', false);

        $this->get(route('home'))->assertDontSee('data-signed-out', false);
    }

    public function test_deleting_the_account_also_clears_the_browser(): void
    {
        $this->actingAs($this->customer(), 'customer');

        $this->followingRedirects()->delete(route('account.profile.destroy'), ['password' => 'password'])
            ->assertSee('data-signed-out="1"', false);
    }
}
