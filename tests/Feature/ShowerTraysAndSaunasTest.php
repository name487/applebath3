<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Subcategory;
use App\Support\Catalogue;
use App\Support\CatalogueAdditions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowerTraysAndSaunasTest extends TestCase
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

    public function test_the_shower_trays_and_saunas_are_in_the_catalogue(): void
    {
        $globals = $this->globals();
        $ids = array_column($globals['PRODUCTS'], 'id');

        foreach (['square-shower-tray', 'rectangular-shower-tray', 'quadrant-shower-tray', 'traditional-sauna-model-1', 'traditional-sauna-model-2',
            'infrared-sauna', 'conventional-rock-sauna', 'infrared-sauna-cabin', 'himalayan-salt-sauna', 'portable-sauna',
            'outdoor-barrel-sauna', 'sauna-accessories'] as $slug) {
            $this->assertContains($slug, $ids);
            foreach (Product::where('slug', $slug)->sole()->images as $image) {
                $this->assertFileExists(public_path($image), $image);
            }
        }

        $categories = collect($globals['CATEGORIES'])->keyBy('id');
        $this->assertSame(['square', 'rectangular', 'quadrant'], array_column($categories['shower-trays']['subs'], 0));
        $this->assertSame(['traditional', 'infrared', 'salt', 'portable', 'outdoor', 'sauna-accessories'], array_column($categories['sauna-rooms']['subs'], 0));
        $this->assertSame(['sub' => ['quadrant']], $globals['SUBMATCH']['quadrant']);
    }

    public function test_trays_offer_a_size_choice_with_a_price_for_each_size(): void
    {
        $details = $this->globals()['PRODUCT_DETAILS'];

        $this->assertTrue($details['square-shower-tray']['pickSize']);
        $this->assertFalse($details['rectangular-shower-tray']['pickSize'], 'one size needs no choice');
        $this->assertSame([19800, 21600, 28800], $this->globals()['PRICES']['square-shower-tray']);
        $this->assertSame(65000, $this->globals()['PRICES']['portable-sauna']);
        $this->assertStringContainsString('- Anti-slip dots or lines, as you prefer', $details['square-shower-tray']['about']);
        $this->assertSame(['White', 'Ivory'], $this->globals()['COLORS']['products']['square-shower-tray']);

        $this->assertSame('Non-Slip Acrylic Curved Shower Tray', Product::where('slug', 'quadrant-shower-tray')->value('name'));
        $this->assertSame(
            ['1220 x 1220', '1820 x 1220', '1820 x 1820', '1820 x 1820'],
            array_column(Product::where('slug', 'conventional-rock-sauna')->value('sizes'), 'mm'),
        );
    }

    public function test_the_texts_make_no_price_or_medical_claims(): void
    {
        $text = Product::whereIn('slug', array_column(json_decode(file_get_contents(database_path('data/shower-trays-and-saunas.json')), true)['products'], 'slug'))
            ->get()
            ->map(fn (Product $product) => $product->description.' '.$product->details_text.' '.json_encode($product->specs))
            ->join(' ');

        foreach (['lowest price', 'inexpensive', 'guarantee', 'asthma', 'detox', 'calories', 'cure', 'advance', 'royale'] as $claim) {
            $this->assertStringNotContainsStringIgnoringCase($claim, $text);
        }
    }

    public function test_adding_again_changes_nothing_staff_edited(): void
    {
        Product::where('slug', 'portable-sauna')->update(['name' => 'Portable Sauna Deluxe', 'prices' => json_encode([45000])]);
        Product::where('slug', 'sauna-accessories')->delete();

        $added = CatalogueAdditions::import(database_path('data/shower-trays-and-saunas.json'));

        $this->assertSame(['categories' => 0, 'option_sets' => 0, 'subcategories' => 0, 'products' => 1], $added);
        $this->assertSame('Portable Sauna Deluxe', Product::where('slug', 'portable-sauna')->value('name'));
        $this->assertSame([45000], Product::where('slug', 'portable-sauna')->value('prices'));
        $this->assertSame(9, Subcategory::whereHas('category', fn ($query) => $query->whereIn('slug', ['shower-trays', 'sauna-rooms']))->count());
    }

    public function test_the_product_pages_and_listings_open(): void
    {
        $this->get(route('product', ['id' => 'infrared-sauna-cabin']))->assertOk();
        $this->get(route('products', ['cat' => 'sauna-rooms', 'sub' => 'infrared']))->assertOk();
        $this->get(route('products', ['cat' => 'shower-trays']))->assertOk();
    }

    public function test_the_sauna_page_is_linked_and_has_an_enquiry_form(): void
    {
        $this->get(route('sauna'))->assertOk()
            ->assertSee('Traditional or infrared?')
            ->assertSee('not a medical treatment')
            ->assertSee('Sauna enquiry');
        $this->get(route('home'))->assertSee(route('sauna'))->assertSee('images/saunas/traditional-sauna-room.webp');
        $this->get('/sauna.php')->assertRedirect(route('sauna'));
    }
}
