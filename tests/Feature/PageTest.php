<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return collect([
            '/', 'about', 'cart', 'certificates', 'checkout', 'contact', 'customize', 'find-your-fit', 'hydrotherapy',
            'news', 'our-story', 'plumbing-guide', 'privacy-policy', 'product', 'product-care', 'products',
            'professionals', 'projects', 'sauna', 'steam', 'terms-and-conditions', 'thank-you', 'video-demo', 'warranty', 'wishlist',
        ])->mapWithKeys(fn (string $path): array => [$path => [$path]])->all();
    }

    #[DataProvider('pages')]
    public function test_every_page_renders_with_the_shared_header_and_footer(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee('id="site-header"', false)
            ->assertSee('id="site-footer"', false)
            ->assertSee('name="csrf-token"', false)
            ->assertSee(route('catalogue.script', ['v' => Catalogue::version()]), false)
            ->assertDontSee('.php"', false);
    }

    public function test_the_menu_and_footer_list_the_categories_from_the_database(): void
    {
        $this->get('/')
            ->assertSee('Drop-in Acrylic Bathtubs')
            ->assertSee(route('products', ['cat' => 'bathtubs', 'sub' => 'drop-in']))
            ->assertSee('Sauna Rooms')
            ->assertSee('Jamuna Vihar, Ground Floor');
    }

    public function test_old_php_addresses_redirect_permanently_and_keep_the_query_string(): void
    {
        $this->get('/products.php?cat=bathtubs&sub=drop-in')
            ->assertMovedPermanently()
            ->assertRedirect(url('products').'?cat=bathtubs&sub=drop-in');

        $this->get('/about.php')->assertRedirect(url('about'));
    }

    public function test_unknown_php_addresses_are_not_found(): void
    {
        $this->get('/wp-login.php')->assertNotFound();
    }

    public function test_checkout_offers_working_days_after_the_lead_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00', 'Asia/Kolkata'));
        config(['shop.holidays' => ['2026-12-29']]);

        $response = $this->get('checkout')->assertOk();

        $response->assertSeeInOrder([
            'value="Mon, 28 Dec 2026"',
            'value="Wed, 30 Dec 2026"',
            'value="Thu, 31 Dec 2026"',
            'value="Fri, 1 Jan 2027"',
            'value="Sat, 2 Jan 2027"',
            'value="Mon, 4 Jan 2027"',
        ], false);
        $response->assertDontSee('value="Tue, 29 Dec 2026"', false);
        $response->assertDontSee('value="Sun, 3 Jan 2027"', false);
    }

    public function test_an_unknown_address_shows_the_404_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee("We couldn't find that page", false)
            ->assertSee('name="q"', false)
            ->assertSee('Bathtubs')
            ->assertSee('id="site-header"', false);

        $this->get('/products/rio/extra')->assertNotFound()->assertSee('Page not found');
        $this->get('/contact.php')->assertRedirect(route('contact'));
    }

    public function test_a_missing_record_shows_the_404_page_too(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/orders/999999')->assertNotFound()->assertSee('Back to the admin panel');
        $this->get('/admin/no-such-page')->assertNotFound()->assertSee('Back to the admin panel');
    }

    public function test_the_cache_addresses_are_for_signed_in_staff_only(): void
    {
        foreach (['/clear-cache', '/route-cache', '/config-cache', '/view-clear'] as $path) {
            $this->get($path)->assertRedirect(route('admin.login'));
        }

        Artisan::shouldReceive('call')->once()->with('cache:clear');
        Artisan::shouldReceive('call')->once()->with('route:cache');
        Artisan::shouldReceive('call')->once()->with('config:cache');
        Artisan::shouldReceive('call')->once()->with('view:clear');

        $this->actingAs(User::factory()->create());
        $this->get('/clear-cache')->assertOk()->assertSee('Application cache has been cleared');
        $this->get('/route-cache')->assertOk()->assertSee('Routes have been cached');
        $this->get('/config-cache')->assertOk()->assertSee('Config has been cached');
        $this->get('/view-clear')->assertOk()->assertSee('View cache has been cleared');
    }
}
