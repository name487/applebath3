<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessoriesAndSteamRoomsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, mixed>
     */
    private function globals(): array
    {
        preg_match_all('/^window\.(\w+) = (.*);$/m', Catalogue::script(), $matches, PREG_SET_ORDER);

        return collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => json_decode($match[2], true, flags: JSON_THROW_ON_ERROR)])->all();
    }

    public function test_bathtub_accessories_are_their_own_category(): void
    {
        $globals = $this->globals();
        $categories = collect($globals['CATEGORIES'])->keyBy('id');

        $this->assertSame(['headrests', 'bath-handles', 'bath-faucets', 'overflow-sets'], array_column($categories['bathtub-accessories']['subs'], 0));
        $this->assertNotContains('accessories', array_column($categories['bathtubs']['subs'], 0));
        $this->assertSame(26, Product::whereHas('category', fn ($query) => $query->where('slug', 'bathtub-accessories'))->count());

        $prices = $globals['PRICES'];
        $this->assertSame(2600, $prices['headrest-pu-001']);
        $this->assertSame(12600, $prices['headrest-pu-009']);
        $this->assertSame(3200, $prices['bathtub-handle-aphpu-002']);
        $this->assertSame(48500, $prices['free-standing-faucet-set-a-rose-gold']);
        $this->assertSame(2200, $prices['overflow-set-m-1']);
        $this->assertSame(8500, $prices['overflow-set-m-7']);

        // Set B: chrome at the first price, the other finishes at the second
        $this->assertSame([42500, 48500], $prices['free-standing-faucet-set-b']);
        $this->assertSame(['Chrome', 'Rose Gold', 'Gold', 'Matt Black'], array_column($globals['PACKAGES']['faucet-finish'], 0));
        $priceUsed = collect($globals['PACKAGES']['faucet-finish'])->map(fn (array $choice, int $index) => $choice[2] ?? $index)->all();
        $this->assertSame([0, 1, 1, 1], $priceUsed);
    }

    public function test_steam_cabins_and_shower_enclosures_are_listed(): void
    {
        $count = fn (string $category) => Product::whereHas('category', fn ($query) => $query->where('slug', $category))->count();

        $this->assertSame(20, $count('steam-rooms'));
        $this->assertSame(2, $count('shower-enclosures'));

        $prices = $this->globals()['PRICES'];
        $this->assertSame(565000, $prices['silo']);
        $this->assertSame(565000, $prices['tilo']);
        $this->assertSame([42500, 46500], $prices['alto-shower-enclosure']);
        $this->assertSame([235000, 215000], $prices['mellisa']);
        $this->assertTrue($this->globals()['PRODUCT_DETAILS']['lopa-quadrant']['pickSize']);
    }

    public function test_every_photo_exists_and_every_product_has_a_price(): void
    {
        $data = json_decode(file_get_contents(database_path('data/accessories-and-steam-rooms.json')), true);

        foreach ($data['products'] as $item) {
            $product = Product::where('slug', $item['slug'])->sole();
            $this->assertNotSame([], $product->prices, $item['slug']);
            foreach ($product->images as $image) {
                $this->assertFileExists(public_path($image));
            }
        }
    }

    public function test_the_shower_trays_follow_the_price_list(): void
    {
        $prices = $this->globals()['PRICES'];

        $this->assertSame([19800, 21600, 28800], $prices['square-shower-tray']);
        $this->assertSame(26100, $prices['rectangular-shower-tray']);
        $this->assertSame([19800, 21600], $prices['quadrant-shower-tray']);
        $this->assertSame([['mm' => '1200 x 900 x 150']], Product::where('slug', 'rectangular-shower-tray')->value('sizes'));
    }

    public function test_the_upgrade_keeps_prices_staff_changed_and_moves_the_placeholder(): void
    {
        // a database from before this change: placeholder tray prices, the old placeholder sub
        Product::where('slug', 'square-shower-tray')->update(['prices' => json_encode([14500, 16500, 21500])]);
        Product::where('slug', 'quadrant-shower-tray')->update(['prices' => json_encode([99000, 99000])]);
        Product::where('slug', 'rectangular-shower-tray')->update(['sizes' => json_encode([['mm' => '1200 x 1200']])]);
        Subcategory::create(['category_id' => Category::where('slug', 'bathtubs')->value('id'), 'slug' => 'accessories', 'name' => 'Bathtub Accessories', 'match_shapes' => [], 'match_series' => [], 'position' => 9]);

        (require database_path('migrations/'.basename(glob(database_path('migrations/*_add_bathtub_accessories_and_steam_rooms.php'))[0])))->up();

        $this->assertSame([19800, 21600, 28800], Product::where('slug', 'square-shower-tray')->value('prices'));
        $this->assertSame([99000, 99000], Product::where('slug', 'quadrant-shower-tray')->value('prices'), 'a price set in the admin panel is kept');
        $this->assertSame([['mm' => '1200 x 900 x 150']], Product::where('slug', 'rectangular-shower-tray')->value('sizes'));
        $this->assertFalse(Subcategory::where('slug', 'accessories')->exists());
        $this->assertSame(115, Product::count(), 'nothing is added twice');
    }

    public function test_the_listings_and_home_page_open(): void
    {
        $this->get(route('products', ['cat' => 'bathtub-accessories', 'sub' => 'headrests']))->assertOk();
        $this->get(route('product', ['id' => 'silo']))->assertOk();
        $this->get(route('home'))->assertOk()
            ->assertSee('cat=bathtub-accessories', false)
            ->assertDontSee('sub=accessories', false)
            ->assertSee('Bathtub Accessories');
    }
}
