<?php

namespace App\Support;

use App\Enums\CouponType;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\OptionSet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use stdClass;

/**
 * Builds the catalogue the website's JavaScript reads (window.PRODUCTS, window.PRICES, ...)
 * from the database, and caches it until something in the admin panel changes.
 */
class Catalogue
{
    private const CACHE_KEY = 'catalogue.payload';

    /**
     * The cached catalogue, built on first use.
     *
     * The cache holds only arrays and strings: PHP objects are not allowed back out of the cache.
     *
     * @return array{version: string, site: array<string, mixed>, categories: list<array<string, mixed>>, script: string}
     */
    public static function payload(): array
    {
        return Cache::rememberForever(self::cacheKey(), fn (): array => self::build());
    }

    /**
     * Forget the cached catalogue, so the next page view rebuilds it.
     */
    public static function flush(): void
    {
        Cache::forget(self::cacheKey());
    }

    /**
     * The cache key includes a fingerprint of this file, so an update that changes what
     * the catalogue holds is picked up at once, without clearing the cache by hand.
     */
    private static function cacheKey(): string
    {
        static $key = null;

        return $key ??= self::CACHE_KEY.'.'.substr((string) md5_file(__FILE__), 0, 12);
    }

    /**
     * A short value that changes whenever the catalogue does, used to bust browser caches.
     */
    public static function version(): string
    {
        return self::payload()['version'];
    }

    /**
     * What product pages show besides the product itself, all set in the admin panel:
     * option sets (PACKAGES and their names), colours, option pictures, each product's
     * warranty and care text (each different care text sent once, in CARE_TEXTS), and the page's notes, guarantee strips and FAQ.
     *
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>
     */
    private static function productPage(Collection $products): array
    {
        $sets = OptionSet::orderBy('position')->orderBy('id')->get();
        $page = Setting::group('product_page');
        $colors = Setting::group('colors');

        $packages = $names = $titles = $intros = [];

        foreach ($sets as $set) {
            $packages[$set->slug] = $set->packages();
            $names[$set->slug] = $set->display_name;

            if ($set->box_title) {
                $titles[$set->slug] = $set->box_title;
            }

            if ($set->layout === 'hydro') {
                $intros[$set->slug] = ['title' => (string) $set->intro_title, 'text' => (string) $set->intro_text];
            }
        }

        $productColors = $variationImages = $details = $careTexts = [];

        foreach ($products as $product) {
            if ($product->colors !== null) {
                $productColors[$product->slug] = array_values($product->colors);
            }

            foreach ($product->variation_images ?? [] as $box => $path) {
                $variationImages[$product->slug.'-'.$box] = $path;
            }

            $details[$product->slug] = [
                'warranty' => match ($product->warranty) {
                    'standard' => array_values($page['warranty_lines']),
                    'custom' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $product->warranty_lines)))),
                    default => [],
                },
                'strip' => $product->warranty === 'standard' ? 'warranty' : 'general',
                'care' => null,
                'about' => (string) $product->details_text,
                'faq' => array_values($product->faq ?? []),
                'compare' => $product->show_comparison,
                'compareTable' => $product->comparison,
                'pickSize' => $product->pick_size,
            ];

            if (filled($product->care_text)) {
                $details[$product->slug]['care'] = array_search($product->care_text, $careTexts, true);

                if ($details[$product->slug]['care'] === false) {
                    $careTexts[] = $product->care_text;
                    $details[$product->slug]['care'] = count($careTexts) - 1;
                }
            }
        }

        return [
            'PACKAGES' => (object) $packages,
            'SERIES_NAMES' => (object) $names,
            'PACK_TITLES' => (object) $titles,
            'PACK_INTROS' => (object) $intros,
            'COLORS' => [
                'categories' => (object) $colors['categories'],
                'subs' => new stdClass,
                'products' => (object) $productColors,
                'swatch' => (object) collect($colors['swatches'])->mapWithKeys(fn (array $swatch): array => [$swatch['name'] => $swatch['hex']])->all(),
            ],
            'VARIATION_IMAGES' => (object) $variationImages,
            'PRODUCT_DETAILS' => (object) $details,
            'CARE_TEXTS' => $careTexts,
            'PRODUCT_PAGE' => [
                'deliveryNote' => (string) $page['delivery_note'],
                'optionNote' => (string) $page['option_note'],
                'noWarranty' => (string) $page['no_warranty_text'],
                'warrantyStrip' => array_values($page['warranty_strip']),
                'generalStrip' => array_values($page['general_strip']),
                'supportStrip' => $page['support_strip'],
                'faq' => array_values($page['faq']),
            ],
        ];
    }

    /**
     * The JavaScript that defines the catalogue globals.
     */
    public static function script(): string
    {
        return self::payload()['script'];
    }

    /**
     * @return array{version: string, site: array<string, mixed>, categories: list<array<string, mixed>>, script: string}
     */
    private static function build(): array
    {
        $categories = Category::with('subcategories.products:id,slug,position,is_active')->orderBy('position')->orderBy('id')->get();
        $products = Product::active()->ordered()->with('category:id,slug')->get();
        $shop = Setting::group('shop');

        $prices = new stdClass;

        foreach ($products as $product) {
            $list = array_map('intval', $product->prices);

            if ($list !== []) {
                $prices->{$product->slug} = count($list) === 1 ? $list[0] : $list;
            }
        }

        $subMatch = new stdClass;
        $subImages = new stdClass;

        foreach ($categories->flatMap->subcategories as $subcategory) {
            $rule = array_filter([
                'sub' => $subcategory->match_shapes ?: [],
                'ids' => self::pickedProducts($subcategory),
                'series' => $subcategory->match_series ?: [],
            ]);

            if ($rule !== []) {
                $subMatch->{$subcategory->slug} = $rule;
            }

            if ($subcategory->image) {
                $subImages->{$subcategory->slug} = $subcategory->image;
            }
        }

        $coupons = new stdClass;

        foreach (Coupon::active()->orderBy('code')->get() as $coupon) {
            $coupons->{$coupon->code} = [
                $coupon->type === CouponType::Flat ? 'flat' : 'percent' => $coupon->amount,
                'min' => $coupon->min_subtotal,
            ];
        }

        $categoryList = $categories->map(fn (Category $category): array => [
            'id' => $category->slug,
            'name' => $category->name,
            'image' => $category->image,
            'subs' => $category->subcategories->map(fn (Subcategory $sub): array => [$sub->slug, $sub->name])->all(),
        ])->all();

        $site = Setting::group('site');

        $script = [
            'SITE' => $site,
            'CATEGORIES' => $categoryList,
            'SUBMATCH' => $subMatch,
            'SUBIMAGES' => $subImages,
            'SHAPES' => config('shop.shapes'),
            'PRODUCTS' => $products->map(fn (Product $product): array => [
                'id' => $product->slug,
                'name' => $product->name,
                'category' => $product->category->slug,
                'sub' => $product->shape,
                'series' => array_values($product->series),
                'sizes' => array_values($product->sizes),
                'images' => array_values($product->images),
                'desc' => (string) $product->description,
                'specs' => (object) $product->specs,
                'tags' => array_values($product->tags),
                'drawingCount' => $product->drawing_count,
            ])->all(),
            'PRICES' => $prices,
            ...self::productPage($products),
            'SHOP_CONFIG' => [
                'gst' => self::number($shop['gst_rate']),
                'gstIncluded' => (bool) $shop['gst_included'],
                'sellerState' => (string) Setting::group('invoice')['seller_state'],
                'coupons' => $coupons,
            ],
        ];

        $lines = ['/* Generated from the database. Edit products, prices and coupons in the admin panel. */'];

        foreach ($script as $name => $value) {
            $lines[] = "window.{$name} = ".json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR).';';
        }

        $javascript = implode("\n", $lines)."\n";

        return [
            'version' => substr(md5($javascript), 0, 10),
            'site' => $site,
            'categories' => $categoryList,
            'script' => $javascript,
        ];
    }

    /**
     * Slugs of the active products picked by hand for a sub-category, in catalogue order.
     *
     * @return list<string>
     */
    private static function pickedProducts(Subcategory $subcategory): array
    {
        return $subcategory->products
            ->where('is_active', true)
            ->sortBy(fn (Product $product): array => [$product->position, $product->id])
            ->pluck('slug')
            ->values()
            ->all();
    }

    /**
     * A whole number as an integer, otherwise a float, so 18 is written as 18 and not 18.0.
     */
    private static function number(mixed $value): int|float
    {
        $number = (float) $value;

        return floor($number) === $number ? (int) $number : $number;
    }
}
