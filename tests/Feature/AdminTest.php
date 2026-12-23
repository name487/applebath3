<?php

namespace Tests\Feature;

use App\Mail\OrderStatusChanged;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Models\User;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function staff(): User
    {
        return User::factory()->create(['email' => 'staff@example.com']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['admin.dashboard'],
            'orders' => ['admin.orders.index'],
            'enquiries' => ['admin.enquiries.index'],
            'products' => ['admin.products.index'],
            'new product' => ['admin.products.create'],
            'categories' => ['admin.categories.index'],
            'new category' => ['admin.categories.create'],
            'new sub-category' => ['admin.subcategories.create'],
            'coupons' => ['admin.coupons.index'],
            'new coupon' => ['admin.coupons.create'],
            'settings' => ['admin.settings.edit'],
            'staff' => ['admin.users.index'],
            'new staff' => ['admin.users.create'],
            'account' => ['admin.account.edit'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_sent_to_the_login_page(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('admin.login'));
    }

    #[DataProvider('adminPages')]
    public function test_staff_can_open_every_admin_page(string $route): void
    {
        Order::factory()->create();
        Enquiry::factory()->create();

        $this->actingAs($this->staff())->get(route($route))->assertOk()->assertSee('Admin panel');
    }

    public function test_staff_can_sign_in_and_out(): void
    {
        $this->staff();

        $this->post(route('admin.login.store'), ['email' => 'staff@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.store'), ['email' => 'staff@example.com', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_the_order_list_can_be_searched_and_filtered(): void
    {
        Order::factory()->create(['name' => 'Asha Patel', 'reference' => 'ABT-20261221-AAAA']);
        Order::factory()->create(['name' => 'Ravi Shah', 'reference' => 'ABT-20261221-BBBB', 'status' => 'quoted']);

        $this->actingAs($this->staff());

        $this->get(route('admin.orders.index', ['q' => 'asha']))->assertSee('ABT-20261221-AAAA')->assertDontSee('ABT-20261221-BBBB');
        $this->get(route('admin.orders.index', ['status' => 'quoted']))->assertSee('ABT-20261221-BBBB')->assertDontSee('ABT-20261221-AAAA');
    }

    public function test_staff_can_update_an_orders_status_and_notes(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->staff())
            ->get(route('admin.orders.show', $order))->assertOk()->assertSee($order->reference)->assertSee('₹1,18,000');

        $this->put(route('admin.orders.update', $order), ['status' => 'quoted', 'admin_notes' => 'Quote sent on WhatsApp'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('quoted', $order->fresh()->status->value);
        $this->assertSame('Quote sent on WhatsApp', $order->fresh()->admin_notes);

        $this->put(route('admin.orders.update', $order), ['status' => 'lost'])->assertSessionHasErrors('status');
    }

    public function test_orders_export_as_csv_without_running_formulas(): void
    {
        Order::factory()->create(['name' => '=HYPERLINK("http://evil")', 'reference' => 'ABT-20261221-CSV1']);

        $response = $this->actingAs($this->staff())->get(route('admin.orders.export'));

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('ABT-20261221-CSV1', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_staff_can_follow_up_an_enquiry_and_export_enquiries(): void
    {
        $enquiry = Enquiry::factory()->create(['name' => 'Ravi', 'subject' => 'Steam enquiry', 'fields' => ['Name' => 'Ravi', 'Phone' => '9820012345', 'Room size' => '6 x 4']]);

        $this->actingAs($this->staff())
            ->get(route('admin.enquiries.show', $enquiry))->assertOk()->assertSee('Room size')->assertSee('6 x 4');

        $this->put(route('admin.enquiries.update', $enquiry), ['status' => 'contacted', 'admin_notes' => 'Called back'])->assertRedirect();
        $this->assertSame('contacted', $enquiry->fresh()->status->value);

        $this->get(route('admin.enquiries.index', ['subject' => 'Steam enquiry']))->assertSee('Ravi');
        $this->assertStringContainsString('Room size: 6 x 4', $this->get(route('admin.enquiries.export'))->streamedContent());
    }

    public function test_staff_can_add_a_product_with_images(): void
    {
        Storage::fake('site_images');
        $bathtubs = Category::where('slug', 'bathtubs')->first();
        $clawfoot = Subcategory::where('slug', 'clawfoot')->first();

        $this->actingAs($this->staff())->post(route('admin.products.store'), [
            'name' => 'Nova Free Standing',
            'slug' => '',
            'category_id' => $bathtubs->id,
            'shape' => 'free-standing',
            'description' => 'A new tub.',
            'prices_text' => '₹1,25,000',
            'sizes_text' => "1700 x 800 x 600 | 5.5' x 2.5' | Nova-I\n1800 x 850 x 600",
            'specs_text' => "Material: Acrylic\nColour: White",
            'tags_text' => 'nova, oval',
            'series' => [],
            'subcategories' => [$clawfoot->id],
            'new_images' => [UploadedFile::fake()->image('nova.jpg'), UploadedFile::fake()->image('nova-size.png')],
            'drawing_count' => 1,
            'position' => 99,
            'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::where('slug', 'nova-free-standing')->sole();
        $this->assertSame([125000], $product->prices);
        $this->assertSame([['mm' => '1700 x 800 x 600', 'ft' => "5.5' x 2.5'", 'label' => 'Nova-I'], ['mm' => '1800 x 850 x 600']], $product->sizes);
        $this->assertSame(['Material' => 'Acrylic', 'Colour' => 'White'], $product->specs);
        $this->assertSame(['nova', 'oval'], $product->tags);
        $this->assertCount(2, $product->images);
        $this->assertStringStartsWith('images/uploads/products/nova-free-standing-', $product->images[0]);
        Storage::disk('site_images')->assertExists(substr($product->images[0], strlen('images/uploads/')));
        $this->assertSame(1, $product->drawing_count);

        $this->assertMatchesRegularExpression('/"clawfoot":\{"ids":\[[^\]]*"nova-free-standing"/', Catalogue::script());
        $this->assertStringContainsString('"nova-free-standing":125000', Catalogue::script());
    }

    public function test_editing_a_product_keeps_or_removes_its_images(): void
    {
        Storage::fake('site_images');
        $product = Product::where('slug', 'rio')->first();
        [$main, $drawing] = $product->images;

        $this->actingAs($this->staff())->put(route('admin.products.update', $product), [
            'name' => 'Rio',
            'slug' => 'rio',
            'category_id' => $product->category_id,
            'shape' => 'built-in',
            'prices_text' => '17100, 117000, 144000, 194400, 223800',
            'sizes_text' => '1380 x 770 x 385',
            'specs_text' => '',
            'series' => ['a-series'],
            'images' => [$main, $drawing, 'images/not/the/products.webp'],
            'remove_images' => [$drawing],
            'drawing_count' => 1,
            'position' => 0,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();
        $this->assertSame([$main], $product->images);
        $this->assertSame([17100, 117000, 144000, 194400, 223800], $product->prices);
        $this->assertSame([], $product->specs);
    }

    public function test_product_form_errors_are_explained(): void
    {
        $this->actingAs($this->staff())->post(route('admin.products.store'), [
            'name' => 'Rio',
            'category_id' => 999,
            'shape' => 'built-in',
            'specs_text' => 'no colon here',
            'sizes_text' => '| 5 ft',
            'drawing_count' => 0,
            'position' => 0,
        ])->assertSessionHasErrors(['slug', 'category_id', 'bad_specs', 'sizes.0.mm']);
    }

    public function test_a_product_can_be_hidden_or_deleted(): void
    {
        $product = Product::where('slug', 'opal')->first();
        $this->actingAs($this->staff());

        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        $this->assertStringNotContainsString('"id":"opal"', Catalogue::script());
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $bathtubs = Category::where('slug', 'bathtubs')->first();
        $this->actingAs($this->staff());

        $this->delete(route('admin.categories.destroy', $bathtubs))->assertSessionHasErrors('category');
        $this->assertModelExists($bathtubs);

        $this->post(route('admin.categories.store'), ['name' => 'Wash Basins', 'position' => 9])->assertRedirect();
        $basins = Category::where('slug', 'wash-basins')->sole();
        $this->delete(route('admin.categories.destroy', $basins))->assertRedirect();
        $this->assertModelMissing($basins);
    }

    public function test_staff_can_set_which_products_a_sub_category_lists(): void
    {
        $bathtubs = Category::where('slug', 'bathtubs')->first();
        $this->actingAs($this->staff());

        $this->post(route('admin.subcategories.store'), [
            'category_id' => $bathtubs->id,
            'name' => 'Corner Bathtubs',
            'position' => 20,
            'match_shapes' => ['corner'],
            'match_series' => ['bogus'],
        ])->assertSessionHasErrors('match_series.0');

        $this->post(route('admin.subcategories.store'), [
            'category_id' => $bathtubs->id,
            'name' => 'Corner Bathtubs',
            'position' => 20,
            'match_shapes' => ['corner'],
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertStringContainsString('"corner-bathtubs":{"sub":["corner"]}', Catalogue::script());
        $this->get('/')->assertSee(route('products', ['cat' => 'bathtubs', 'sub' => 'corner-bathtubs']));
    }

    public function test_staff_can_manage_coupons(): void
    {
        $this->actingAs($this->staff());

        $this->post(route('admin.coupons.store'), ['code' => 'diwali10', 'type' => 'percent', 'amount' => 10, 'min_subtotal' => 50000, 'is_active' => '1'])
            ->assertRedirect(route('admin.coupons.index'));
        $this->assertDatabaseHas('coupons', ['code' => 'DIWALI10', 'amount' => 10]);
        $this->assertStringContainsString('"DIWALI10":{"percent":10,"min":50000}', Catalogue::script());

        $this->post(route('admin.coupons.store'), ['code' => 'BIG', 'type' => 'percent', 'amount' => 150, 'min_subtotal' => 0])
            ->assertSessionHasErrors('amount');

        $coupon = Coupon::where('code', 'WELCOME5')->first();
        $this->put(route('admin.coupons.update', $coupon), ['code' => 'WELCOME5', 'type' => 'percent', 'amount' => 5, 'min_subtotal' => 0])
            ->assertRedirect();
        $this->assertFalse($coupon->fresh()->is_active);
        $this->assertStringNotContainsString('"WELCOME5"', Catalogue::script());
    }

    public function test_staff_can_change_the_company_details_and_tax(): void
    {
        $this->actingAs($this->staff())->put(route('admin.settings.update'), [
            'brand' => 'AVIVO',
            'company' => 'Apple Thermo Sanitation Pvt Ltd',
            'email' => 'sales@applebath.com',
            'phone' => '+91 22 2620 0000',
            'whatsapp' => '+91 98200 12345',
            'salesOffice' => 'Andheri (W), Mumbai',
            'regdOffice' => '',
            'facebook' => 'https://facebook.com/avivo',
            'instagram' => 'javascript:alert(1)',
            'youtube' => '',
            'gst_rate' => 12,
            'gst_included' => '1',
        ])->assertSessionHasErrors('instagram');

        $this->put(route('admin.settings.update'), [
            'brand' => 'AVIVO',
            'company' => 'Apple Thermo Sanitation Pvt Ltd',
            'email' => 'sales@applebath.com',
            'phone' => '+91 22 2620 0000',
            'whatsapp' => '+91 98200 12345',
            'salesOffice' => 'Andheri (W), Mumbai',
            'regdOffice' => '',
            'facebook' => 'https://facebook.com/avivo',
            'instagram' => '',
            'youtube' => '',
            'gst_rate' => 12,
            'gst_included' => '1',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('919820012345', Setting::group('site')['whatsapp']);
        $this->assertSame(['gst_rate' => 12, 'gst_included' => true, 'return_days' => 7], Setting::group('shop'));
        $this->get('/contact')->assertSee('sales@applebath.com')->assertSee('https://facebook.com/avivo', false);
        $this->assertStringContainsString('window.SHOP_CONFIG = {"gst":12,"gstIncluded":true', Catalogue::script());
    }

    public function test_staff_can_add_and_remove_other_staff_but_not_themselves(): void
    {
        $me = $this->staff();
        $this->actingAs($me);

        $this->post(route('admin.users.store'), ['name' => 'Meera', 'email' => 'Meera@Example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect(route('admin.users.index'));
        $meera = User::where('email', 'meera@example.com')->sole();
        $this->assertTrue(Hash::check('secret123', $meera->password));

        $this->delete(route('admin.users.destroy', $me))->assertSessionHasErrors('user');
        $this->delete(route('admin.users.destroy', $meera))->assertRedirect();
        $this->assertModelMissing($meera);
    }

    public function test_changing_my_password_needs_the_current_one(): void
    {
        $me = $this->staff();
        $this->actingAs($me);

        $this->put(route('admin.account.update'), ['name' => 'Staff', 'email' => 'staff@example.com', 'current_password' => 'nope', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('admin.account.update'), ['name' => 'Staff', 'email' => 'staff@example.com', 'current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('admin.account.edit'));
        $this->assertTrue(Hash::check('newpass123', $me->fresh()->password));
    }

    public function test_the_admin_create_command_makes_a_staff_account(): void
    {
        $this->artisan('admin:create', ['email' => 'Owner@Example.com', '--name' => 'Owner'])
            ->expectsQuestion('Password (at least 8 characters)', 'longpassword')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('longpassword', User::where('email', 'owner@example.com')->sole()->password));

        $this->artisan('admin:create', ['email' => 'short@example.com', '--name' => 'Short'])
            ->expectsQuestion('Password (at least 8 characters)', 'short')
            ->assertFailed();
    }

    public function test_the_customer_is_emailed_when_staff_change_the_status(): void
    {
        Mail::fake();
        $order = Order::factory()->create(['email' => 'asha@example.com']);
        $this->actingAs($this->staff());

        $this->put(route('admin.orders.update', $order), ['status' => 'quoted', 'notify_customer' => '1'])
            ->assertSessionHas('status', 'Order updated. asha@example.com was emailed about the change.');
        Mail::assertSent(OrderStatusChanged::class, fn (OrderStatusChanged $mail): bool => $mail->hasTo('asha@example.com')
            && $mail->order->is($order));

        $this->put(route('admin.orders.update', $order), ['status' => 'quoted', 'admin_notes' => 'Called', 'notify_customer' => '1']);
        $this->put(route('admin.orders.update', $order), ['status' => 'confirmed', 'notify_customer' => '0'])
            ->assertSessionHas('status', 'Order updated.');
        $this->put(route('admin.orders.update', $order), ['status' => 'new', 'notify_customer' => '1']);

        Mail::assertSentCount(1);
    }

    public function test_the_status_email_explains_the_new_status(): void
    {
        $order = Order::factory()->create(['status' => 'quoted']);

        $mail = new OrderStatusChanged($order);
        $mail->assertHasSubject("Your quotation for order {$order->reference}");
        $mail->assertSeeInHtml('We have prepared the quotation');
        $mail->assertSeeInHtml('Quotation sent');

        $order->status = 'delivered';
        (new OrderStatusChanged($order))->assertHasSubject("Order {$order->reference} has been delivered");
    }

    public function test_the_customer_page_shows_their_wishlist(): void
    {
        $customer = Customer::factory()->create(['wishlist' => ['rio']]);

        $this->actingAs($this->staff())->get(route('admin.customers.show', $customer))->assertSee('Rio');
    }
}
