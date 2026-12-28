<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * The globals the catalogue script defines, decoded.
     *
     * @return array<string, mixed>
     */
    private function globals(): array
    {
        preg_match_all('/^window\.(\w+) = (.*);$/m', Catalogue::script(), $matches, PREG_SET_ORDER);

        return collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => json_decode($match[2], true, flags: JSON_THROW_ON_ERROR)])->all();
    }

    /**
     * The globals without the categories, products and sub-categories added later from the
     * files in database/data (shower trays, saunas, accessories, steam rooms), to compare
     * with the original website.
     *
     * @param  array<string, mixed>  $globals
     * @return array<string, mixed>
     */
    private function withoutAdditions(array $globals): array
    {
        $additions = collect(['shower-trays-and-saunas', 'accessories-and-steam-rooms'])
            ->map(fn (string $file) => json_decode(file_get_contents(database_path("data/{$file}.json")), true));
        $products = $additions->flatMap(fn (array $data) => array_column($data['products'], 'slug'))->all();
        $subs = $additions->flatMap(fn (array $data) => array_column($data['subcategories'], 'slug'))->all();
        $categories = $additions->flatMap(fn (array $data) => array_column($data['categories'] ?? [], 'slug'))->all();

        $globals['PRODUCTS'] = array_values(array_filter($globals['PRODUCTS'], fn (array $product) => ! in_array($product['id'], $products, true)));
        $globals['PRICES'] = array_diff_key($globals['PRICES'], array_flip($products));
        $globals['SUBMATCH'] = array_diff_key($globals['SUBMATCH'], array_flip($subs));
        $globals['SUBIMAGES'] = array_diff_key($globals['SUBIMAGES'], array_flip($subs));
        $globals['CATEGORIES'] = array_values(array_filter($globals['CATEGORIES'], fn (array $category) => ! in_array($category['id'], $categories, true)));
        $globals['CATEGORIES'] = array_map(fn (array $category) => [
            ...$category,
            'subs' => array_values(array_filter($category['subs'], fn (array $sub) => ! in_array($sub[0], $subs, true))),
        ], $globals['CATEGORIES']);

        return $globals;
    }

    public function test_the_imported_catalogue_matches_the_original_website_data(): void
    {
        $original = json_decode(file_get_contents(base_path('tests/Fixtures/original-catalogue.json')), true);
        $globals = $this->withoutAdditions($this->globals());

        // the empty "Bathtub Accessories" placeholder under Bathtubs became its own category
        $original['CATEGORIES'][0]['subs'] = array_values(array_filter($original['CATEGORIES'][0]['subs'], fn (array $sub) => $sub[0] !== 'accessories'));
        unset($original['SUBMATCH']['accessories'], $original['SUBIMAGES']['accessories']);

        foreach (['PRODUCTS', 'PRICES', 'CATEGORIES', 'SUBMATCH', 'SUBIMAGES', 'SHAPES', 'SITE'] as $name) {
            $this->assertEquals($original[$name], $globals[$name], "window.{$name} differs from the original data");
        }

        $this->assertSame(['gst' => 18, 'gstIncluded' => false, 'sellerState' => 'Maharashtra', 'coupons' => [
            'AVIVO1000' => ['flat' => 1000, 'min' => 25000],
            'WELCOME5' => ['percent' => 5, 'min' => 0],
        ]], $globals['SHOP_CONFIG']);
    }

    public function test_empty_specifications_are_written_as_a_javascript_object(): void
    {
        Product::where('slug', 'rio')->update(['specs' => []]);
        Catalogue::flush();

        $this->assertStringContainsString('"id":"rio","name":"Rio","category":"bathtubs","sub":"built-in","series":["a-series"]', Catalogue::script());
        $this->assertMatchesRegularExpression('/"id":"rio".*?"specs":\{\}/', Catalogue::script());
    }

    public function test_changes_in_the_admin_panel_show_on_the_website_straight_away(): void
    {
        $version = Catalogue::version();

        Product::where('slug', 'rio')->first()->update(['name' => 'Rio Deluxe', 'prices' => [20000]]);

        $this->assertNotSame($version, Catalogue::version());
        $this->assertSame('Rio Deluxe', collect($this->globals()['PRODUCTS'])->firstWhere('id', 'rio')['name']);
        $this->assertSame(20000, $this->globals()['PRICES']['rio']);
    }

    public function test_hidden_products_are_left_out(): void
    {
        Product::where('slug', 'opal')->first()->update(['is_active' => false]);

        $globals = $this->globals();

        $this->assertNull(collect($globals['PRODUCTS'])->firstWhere('id', 'opal'));
        $this->assertArrayNotHasKey('opal', $globals['PRICES']);
        $this->assertNotContains('opal', $globals['SUBMATCH']['clawfoot']['ids']);
    }

    public function test_site_settings_reach_the_pages(): void
    {
        Setting::put('site', [...Setting::group('site'), 'phone' => '+91 98200 11111', 'whatsapp' => '919820011111']);
        Category::where('slug', 'sauna-rooms')->first()->update(['name' => 'Sauna Cabins']);

        $this->get('/')
            ->assertSee('Sauna Cabins')
            ->assertSee('tel:+919820011111', false)
            ->assertSee('https://wa.me/919820011111', false);
        $this->assertSame('919820011111', $this->globals()['SITE']['whatsapp']);
    }

    public function test_the_script_is_served_as_javascript_and_cached_by_version(): void
    {
        $this->get(route('catalogue.script', ['v' => Catalogue::version()]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public')
            ->assertSee('window.PRODUCTS = ', false);

        $this->get(route('catalogue.script', ['v' => 'old']))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-cache, private');
    }

    public function test_seeding_again_does_not_duplicate_records(): void
    {
        $this->seed();

        $this->assertSame(55 + 12 + 48, Product::count());
        $this->assertSame(7, Category::count());
    }
}
