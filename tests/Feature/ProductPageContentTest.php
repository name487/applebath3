<?php

namespace Tests\Feature;

use App\Models\OptionSet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\Catalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPageContentTest extends TestCase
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

    /**
     * The colours a product page offered with the old public/js/config.js rule.
     *
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $product
     * @return list<string>
     */
    private function resolvedColors(array $colors, array $product): array
    {
        return $colors['products'][$product['id']] ?? $colors['subs'][$product['sub']] ?? $colors['categories'][$product['category']] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    private function productForm(Product $product, array $changes = []): array
    {
        return [
            'name' => $product->name, 'slug' => $product->slug, 'category_id' => $product->category_id, 'shape' => $product->shape,
            'description' => $product->description, 'position' => $product->position, 'drawing_count' => $product->drawing_count,
            'is_active' => '1', 'images' => $product->images, 'series' => $product->series,
            'prices_text' => implode(', ', $product->prices),
            ...$changes,
        ];
    }

    public function test_product_pages_get_the_same_options_as_before(): void
    {
        $original = json_decode(file_get_contents(base_path('tests/Fixtures/original-product-options.json')), true);
        $globals = $this->globals();
        $originalSets = array_keys($original['PACKAGES']);

        $this->assertSame($original['PACKAGES'], array_intersect_key($globals['PACKAGES'], array_flip($originalSets)));
        $this->assertSame($original['SERIES_NAMES'], array_intersect_key($globals['SERIES_NAMES'], array_flip($originalSets)));
        $this->assertSame($original['PACK_TITLES'], array_intersect_key($globals['PACK_TITLES'], array_flip($originalSets)));
        $this->assertSame($original['VARIATION_IMAGES'], $globals['VARIATION_IMAGES']);
        $this->assertSame($original['COLORS']['swatch'], $globals['COLORS']['swatch']);

        $originalProducts = array_column(json_decode(file_get_contents(base_path('tests/Fixtures/original-catalogue.json')), true)['PRODUCTS'], 'id');

        foreach (array_filter($globals['PRODUCTS'], fn (array $product) => in_array($product['id'], $originalProducts, true)) as $product) {
            $this->assertSame($this->resolvedColors($original['COLORS'], $product), $this->resolvedColors($globals['COLORS'], $product), $product['id']);

            $hadWarranty = in_array($product['category'], ['bathtubs', 'spas'], true) && $product['sub'] !== 'metal';
            $details = $globals['PRODUCT_DETAILS'][$product['id']];
            $this->assertSame($hadWarranty, $details['warranty'] !== [], $product['id']);
            $this->assertSame($product['sub'] === 'metal', $details['care'] !== null, $product['id']);
        }

        $this->assertCount(1, $globals['CARE_TEXTS']);
        $this->assertSame('The A Series.'."\n".'Water that works.', $globals['PACK_INTROS']['a-series']['title']);
        $this->assertSame('How can I pay?', $globals['PRODUCT_PAGE']['faq'][1]['question']);
    }

    public function test_staff_can_edit_an_option_set(): void
    {
        $this->actingAs(User::factory()->create());
        $set = OptionSet::where('slug', 'oslo')->sole();

        $this->get(route('admin.option-sets.index'))->assertOk()->assertSee('Faucet option');
        $this->get(route('admin.option-sets.edit', $set))->assertOk()->assertSee('Used by');

        $this->put(route('admin.option-sets.update', $set), [
            'name' => 'Faucet option', 'display_name' => 'Faucet', 'box_title' => 'Faucet', 'layout' => 'list', 'position' => 3,
            'options' => [
                ['name' => 'Without Faucet', 'box' => '', 'price' => '1', 'features' => "Pure acrylic\nOverflow set"],
                ['name' => 'With Faucet', 'box' => '', 'price' => '2', 'features' => "Pure acrylic\nFaucet"],
                ['name' => 'With Waterfall Faucet', 'box' => '', 'price' => '', 'features' => 'Waterfall faucet'],
                ['name' => '', 'box' => '', 'price' => '', 'features' => ''],
            ],
        ])->assertRedirect(route('admin.option-sets.edit', $set));

        $packages = $this->globals()['PACKAGES']['oslo'];
        $this->assertSame([
            ['Without Faucet', ['Pure acrylic', 'Overflow set']],
            ['With Faucet', ['Pure acrylic', 'Faucet']],
            ['With Waterfall Faucet', ['Waterfall faucet'], -1],
        ], $packages);
        $this->assertSame(['Without Faucet', 'With Faucet'], $set->fresh()->priceLabels());
    }

    public function test_new_option_sets_can_be_added_and_used_and_sets_in_use_are_kept(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.option-sets.store'), [
            'name' => 'B Series hydromassage', 'display_name' => 'B Series', 'layout' => 'list', 'position' => 9,
            'options' => [['name' => 'B1', 'price' => '1', 'features' => 'Jets'], ['name' => 'B2', 'price' => '2', 'features' => "Jets\nLights"]],
        ])->assertSessionHasNoErrors();

        $set = OptionSet::where('slug', 'b-series-hydromassage')->sole();
        $this->assertSame([['B1', ['Jets']], ['B2', ['Jets', 'Lights']]], $this->globals()['PACKAGES']['b-series-hydromassage']);
        $this->get(route('admin.products.create'))->assertSee('B Series hydromassage');

        $this->delete(route('admin.option-sets.destroy', OptionSet::where('slug', 'a-series')->sole()))->assertSessionHasErrors('set');
        $this->delete(route('admin.option-sets.destroy', $set))->assertRedirect(route('admin.option-sets.index'));
        $this->assertModelMissing($set);

        $this->post(route('admin.option-sets.store'), ['name' => 'Empty', 'display_name' => 'Empty', 'layout' => 'list', 'position' => 1, 'options' => [['name' => '']]])
            ->assertSessionHasErrors('options');
    }

    public function test_staff_can_change_the_product_page_settings(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.product-page.edit'))->assertOk()->assertSee('How can I pay?');

        $this->put(route('admin.product-page.update'), [
            'delivery_note' => 'Free delivery in Mumbai.',
            'option_note' => '',
            'no_warranty_text' => 'See your invoice.',
            'warranty_lines' => "10 years on frame\n3 years on body",
            'warranty_strip' => [['title' => '10 Years', 'text' => 'Frame'], ['title' => '3 Years', 'text' => 'Body'], ['title' => '', 'text' => '']],
            'general_strip' => [['title' => 'Since 1995', 'text' => 'Bathing'], ['title' => 'India', 'text' => 'Made here'], ['title' => 'Custom', 'text' => 'Ask us']],
            'support_strip' => ['title' => 'Help', 'text' => 'Call us'],
            'faq' => [['question' => 'Do you install?', 'answer' => 'Yes, in Mumbai.'], ['question' => '', 'answer' => '']],
            'swatches' => [['name' => 'White', 'hex' => '#FFFFFF'], ['name' => 'Sand', 'hex' => '#d8c7a4'], ['name' => '', 'hex' => '#cccccc']],
            'category_colors' => ['bathtubs' => ['White', 'Sand', 'Ivory']],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.product-page.edit'));

        $page = $this->globals()['PRODUCT_PAGE'];
        $this->assertSame([['question' => 'Do you install?', 'answer' => 'Yes, in Mumbai.']], $page['faq']);
        $this->assertSame('Free delivery in Mumbai.', $page['deliveryNote']);
        $this->assertSame(['10 years on frame', '3 years on body'], $this->globals()['PRODUCT_DETAILS']['rio']['warranty']);

        $colors = $this->globals()['COLORS'];
        $this->assertSame(['White' => '#ffffff', 'Sand' => '#d8c7a4'], $colors['swatch']);
        $this->assertSame(['White', 'Sand'], $colors['categories']['bathtubs']);
        $this->assertSame([], $colors['categories']['shower-trays']);

        $this->put(route('admin.product-page.update'), [
            'no_warranty_text' => 'x', 'warranty_lines' => 'x',
            'warranty_strip' => [[], [], []], 'general_strip' => [[], [], []],
            'swatches' => [['name' => 'White', 'hex' => 'white']],
        ])->assertSessionHasErrors('swatches.0.hex');
    }

    public function test_a_product_can_have_its_own_colours_warranty_care_and_option_pictures(): void
    {
        Storage::fake('site_images');
        $this->actingAs(User::factory()->create());
        $rio = Product::where('slug', 'rio')->sole();

        $this->get(route('admin.products.edit', $rio))->assertSee('Option pictures')->assertSee('A1')->assertSee('rio-a1.jpg');

        $this->put(route('admin.products.update', $rio), $this->productForm($rio, [
            'colors_mode' => 'custom', 'colors' => ['Ivory'],
            'warranty' => 'custom', 'warranty_lines' => "Lifetime frame\n7 years body",
            'care_text' => "# Cleaning\n- Mild soap only",
            'variation_new' => ['b' => UploadedFile::fake()->image('b.jpg')],
            'variation_remove' => ['a1'],
        ]))->assertSessionHasNoErrors();

        $rio->refresh();
        $this->assertSame(['Ivory'], $rio->colors);
        $this->assertArrayNotHasKey('a1', $rio->variation_images);
        $this->assertStringStartsWith('images/uploads/variations/rio-b-', $rio->variation_images['b']);

        $globals = $this->globals();
        $this->assertSame(['Ivory'], $globals['COLORS']['products']['rio']);
        $this->assertSame(['Lifetime frame', '7 years body'], $globals['PRODUCT_DETAILS']['rio']['warranty']);
        $this->assertSame('general', $globals['PRODUCT_DETAILS']['rio']['strip']);
        $this->assertSame("# Cleaning\n- Mild soap only", $globals['CARE_TEXTS'][$globals['PRODUCT_DETAILS']['rio']['care']]);

        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['colors_mode' => 'none', 'warranty' => 'custom', 'warranty_lines' => '']))
            ->assertSessionHasErrors('warranty_lines');
        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['colors_mode' => 'custom', 'colors' => ['Gold']]))
            ->assertSessionHasErrors('colors.0');

        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['colors_mode' => 'category', 'warranty' => 'standard', 'care_text' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($rio->fresh()->colors);
        $this->assertNull($rio->fresh()->care_text);
    }

    public function test_saved_lists_replace_the_defaults(): void
    {
        Setting::put('product_page', ['faq' => [['question' => 'Only one?', 'answer' => 'Yes.']]]);

        $this->assertSame([['question' => 'Only one?', 'answer' => 'Yes.']], Setting::group('product_page')['faq']);
        $this->assertSame('Contact us for delivery and installation details', Setting::group('product_page')['delivery_note']);
    }

    public function test_the_product_page_no_longer_has_the_options_written_into_it(): void
    {
        $this->assertFileDoesNotExist(public_path('js/config.js'));
        $this->get(route('product', ['id' => 'rio']))->assertOk()
            ->assertDontSee('js/config.js')
            ->assertDontSee('15 years on frame')
            ->assertDontSee('No payment is taken online');
    }

    public function test_each_tab_can_be_filled_in_on_the_product(): void
    {
        $this->actingAs(User::factory()->create());
        $rio = Product::where('slug', 'rio')->sole();

        $this->get(route('admin.products.edit', $rio))
            ->assertSee('Tabs on the product page')
            ->assertSeeInOrder(['Description', 'Additional Information', 'FAQ', 'Comparison', 'Warranty', 'Care']);

        $this->put(route('admin.products.update', $rio), $this->productForm($rio, [
            'details_text' => "# Built to last\n- Fibre reinforced",
            'specs_text' => "Material: Acrylic\nModel code: RIO",
            'faq' => [
                ['question' => 'Does Rio fit a 5 ft bathroom?', 'answer' => 'Yes, the 1500 mm size does.'],
                ['question' => '', 'answer' => ''],
            ],
            'show_comparison' => '0',
        ]))->assertSessionHasNoErrors();

        $details = $this->globals()['PRODUCT_DETAILS']['rio'];
        $this->assertSame("# Built to last\n- Fibre reinforced", $details['about']);
        $this->assertSame([['question' => 'Does Rio fit a 5 ft bathroom?', 'answer' => 'Yes, the 1500 mm size does.']], $details['faq']);
        $this->assertFalse($details['compare']);
        $this->assertSame(['Material' => 'Acrylic', 'Model code' => 'RIO'], $rio->fresh()->specs);

        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['faq' => [['question' => 'Only a question', 'answer' => '']]]))
            ->assertSessionHasErrors('faq.0.answer');

        $this->put(route('admin.products.update', $rio), $this->productForm($rio))->assertSessionHasNoErrors();
        $this->assertCount(1, $rio->fresh()->faq, 'fields left out keep their values');
        $this->assertFalse($rio->fresh()->show_comparison);
    }

    public function test_details_are_added_row_by_row_with_a_comparison_table_and_new_colours(): void
    {
        $this->actingAs(User::factory()->create());
        $tray = Product::where('series', '[]')->firstOrFail();

        $this->get(route('admin.products.edit', $tray))->assertSee('+ Add row')->assertSee('+ Add column')->assertSee('Add a new colour');

        $this->put(route('admin.products.update', $tray), $this->productForm($tray, [
            'spec_rows' => [['name' => 'Material', 'value' => 'Acrylic'], ['name' => 'Thickness', 'value' => '8 mm'], ['name' => '', 'value' => '']],
            'warranty' => 'custom',
            'warranty_rows' => ['10 years on body', '', '1 year on fittings'],
            'comparison' => [
                'columns' => ['900 mm', '', '1200 mm'],
                'rows' => [
                    ['feature' => 'Anti-skid', 'values' => ['Yes', 'ignored', 'Yes']],
                    ['feature' => 'Weight', 'values' => ['12 kg', '', '16 kg']],
                    ['feature' => '', 'values' => ['', '', '']],
                ],
            ],
            'colors_mode' => 'custom',
            'colors' => ['White'],
            'new_colors' => [['name' => 'Champagne Gold', 'hex' => '#D4B483'], ['name' => '', 'hex' => '#cccccc']],
        ]))->assertSessionHasNoErrors();

        $tray->refresh();
        $this->assertSame(['Material' => 'Acrylic', 'Thickness' => '8 mm'], $tray->specs);
        $this->assertSame("10 years on body\n1 year on fittings", $tray->warranty_lines);
        $this->assertSame([
            'columns' => ['900 mm', '1200 mm'],
            'rows' => [['feature' => 'Anti-skid', 'values' => ['Yes', 'Yes']], ['feature' => 'Weight', 'values' => ['12 kg', '16 kg']]],
        ], $tray->comparison);
        $this->assertSame(['White', 'Champagne Gold'], $tray->colors);
        $this->assertContains(['name' => 'Champagne Gold', 'hex' => '#d4b483'], Setting::group('colors')['swatches']);

        $details = $this->globals()['PRODUCT_DETAILS'][$tray->slug];
        $this->assertSame(['900 mm', '1200 mm'], $details['compareTable']['columns']);
        $this->assertSame(['10 years on body', '1 year on fittings'], $details['warranty']);

        $this->put(route('admin.products.update', $tray), $this->productForm($tray, ['spec_rows' => [['name' => 'Material', 'value' => '']]]))
            ->assertSessionHasErrors('bad_specs');
        $this->put(route('admin.products.update', $tray), $this->productForm($tray, ['comparison' => ['columns' => ['A'], 'rows' => [['feature' => '', 'values' => ['Yes']]]]]))
            ->assertSessionHasErrors('comparison.rows.0.feature');

        $this->put(route('admin.products.update', $tray), $this->productForm($tray, ['comparison' => ['columns' => ['', ''], 'rows' => [['feature' => '', 'values' => ['', '']]]]]))
            ->assertSessionHasNoErrors();
        $this->assertNull($tray->fresh()->comparison, 'an empty table falls back to the option set');
    }

    public function test_staff_can_upload_a_picture_for_the_description(): void
    {
        Storage::fake('site_images');
        $this->postJson(route('admin.products.description-image'), ['image' => UploadedFile::fake()->image('tray.jpg')])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $path = $this->postJson(route('admin.products.description-image'), [
            'image' => UploadedFile::fake()->image('tray.jpg', 800, 600),
            'slug' => 'rectangular-shower-tray',
        ])->assertOk()->json('path');

        $this->assertMatchesRegularExpression('#^images/uploads/descriptions/rectangular-shower-tray-\w{6}\.jpg$#', $path);
        Storage::disk('site_images')->assertExists(str_replace('images/uploads/', '', $path));

        $this->postJson(route('admin.products.description-image'), ['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    /**
     * The choices of a set as the product form sends them.
     *
     * @return list<array{name: string, box: string, price: string, features: string}>
     */
    private function choicesForm(OptionSet $set): array
    {
        return collect($set->options)->map(fn (array $option): array => [
            'name' => $option['name'],
            'box' => (string) $option['box'],
            'price' => $option['price'] === null ? '' : (string) ($option['price'] + 1),
            'features' => implode("\n", $option['features']),
        ])->all();
    }

    public function test_option_set_choices_can_be_edited_on_the_product(): void
    {
        $this->actingAs(User::factory()->create());
        $rio = Product::where('slug', 'rio')->sole();
        $set = OptionSet::where('slug', $rio->series[0])->sole();
        $original = $set->options;
        $sets = OptionSet::count();

        $this->get(route('admin.products.edit', $rio))->assertSee('Choices of '.$set->name)->assertSee('Change them only for this product');

        // unchanged choices change nothing
        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['set_options' => [$set->slug => $this->choicesForm($set)]]))
            ->assertSessionHasNoErrors();
        $this->assertSame([$set->slug], $rio->fresh()->series);
        $this->assertSame($sets, OptionSet::count());

        // a shared set is copied for this product only, by default
        $choices = $this->choicesForm($set);
        $choices[1]['features'] = "Six body jets\nLED light";
        $this->put(route('admin.products.update', $rio), $this->productForm($rio, ['set_options' => [$set->slug => $choices]]))
            ->assertSessionHasNoErrors();
        $copy = OptionSet::where('slug', $rio->fresh()->series[0])->sole();
        $this->assertSame($set->slug.'-rio', $copy->slug);
        $this->assertSame(['Six body jets', 'LED light'], $copy->options[1]['features']);
        $this->assertSame($set->layout, $copy->layout);
        $this->assertSame($original, $set->fresh()->options, 'the other products keep their choices');
        $this->assertSame($copy->options[1]['features'], $this->globals()['PACKAGES'][$copy->slug][1][1]);

        // a set only this product uses is changed in place
        $choices = $this->choicesForm($copy);
        $choices[] = ['name' => 'A5', 'box' => '', 'price' => '', 'features' => 'Everything'];
        $this->put(route('admin.products.update', $rio), $this->productForm($rio->fresh(), ['set_options' => [$copy->slug => $choices]]))
            ->assertSessionHasNoErrors();
        $this->assertSame([$copy->slug], $rio->fresh()->series);
        $this->assertSame('A5', last($copy->fresh()->options)['name']);
        $this->assertNull(last($copy->fresh()->options)['price']);

        // or staff change the shared set for every product
        $cello = Product::where('slug', 'cello')->sole();
        $choices = $this->choicesForm($set);
        $choices[0]['name'] = 'Plain Bathtub';
        $this->put(route('admin.products.update', $cello), $this->productForm($cello, [
            'set_options' => [$set->slug => $choices], 'set_scope' => [$set->slug => 'all'],
        ]))->assertSessionHasNoErrors();
        $this->assertSame([$set->slug], $cello->fresh()->series);
        $this->assertSame('Plain Bathtub', $set->fresh()->options[0]['name']);

        // a set needs at least one choice
        $this->put(route('admin.products.update', $cello), $this->productForm($cello, ['set_options' => [$set->slug => [['name' => '']]]]))
            ->assertSessionHasErrors('set_options.'.$set->slug);
    }
}
