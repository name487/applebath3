<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Category;
use App\Models\OptionSet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Support\ImageUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * List products in catalogue order, with search and a category filter.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $products = Product::with('category')
            ->when($request->integer('category'), fn (Builder $query, int $category) => $query->where('category_id', $category))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('slug', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->ordered()
            ->paginate(50)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('position')->get(),
        ]);
    }

    /**
     * Show the form for a new product.
     */
    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'is_active' => true,
            'position' => (int) Product::max('position') + 1,
            'drawing_count' => 0,
        ])));
    }

    /**
     * Save a new product.
     */
    public function store(SaveProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request): Product {
            $attributes = $this->attributes($request, new Product);
            $attributes['series'] = $this->saveSetChoices($request, $attributes, null);
            $product = Product::create($attributes);
            $product->subcategories()->sync($request->validated('subcategories'));

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('status', "{$product->name} was added.");
    }

    /**
     * Show the form for editing a product.
     */
    public function edit(Product $product): View
    {
        return view('admin.products.form', $this->formData($product));
    }

    /**
     * Save changes to a product.
     */
    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $attributes = $this->attributes($request, $product);
            $attributes['series'] = $this->saveSetChoices($request, $attributes, $product);
            $product->update($attributes);
            $product->subcategories()->sync($request->validated('subcategories'));
        });

        return redirect()->route('admin.products.edit', $product)->with('status', "{$product->name} was saved.");
    }

    /**
     * Delete a product. Past orders keep their own copy of the product's name and price.
     */
    /**
     * Upload a picture for a product's Description tab. The form puts it into the text
     * as an [image: ...] line, so it shows beside the lines that follow it.
     */
    public function descriptionImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096'],
            'slug' => ['nullable', 'string', 'max:120'],
        ]);

        $path = ImageUploader::store($request->file('image'), 'descriptions', $request->input('slug') ?: 'description');

        return response()->json(['path' => $path, 'url' => asset($path)]);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "{$product->name} was deleted.");
    }

    /**
     * Save choices of the product's option sets edited on the product form. A set other
     * products also use is changed for all of them, or copied for this product only,
     * as staff chose. Returns the product's option sets, with any copy in place of its set.
     *
     * @param  array<string, mixed>  $attributes
     * @return list<string>
     */
    private function saveSetChoices(SaveProductRequest $request, array $attributes, ?Product $product): array
    {
        $edited = $request->validated('set_options') ?? [];
        $usage = OptionSet::usage();

        return array_map(function (string $slug) use ($edited, $usage, $request, $attributes, $product): string {
            $set = OptionSet::where('slug', $slug)->first();

            if (! $set || ! isset($edited[$slug]) || $edited[$slug] == $set->options) {
                return $slug;
            }

            $others = ($usage[$slug] ?? 0) - (in_array($slug, $product?->series ?? [], true) ? 1 : 0);

            if ($others < 1 || $request->input("set_scope.{$slug}") === 'all') {
                $set->update(['options' => $edited[$slug]]);

                return $slug;
            }

            $copySlug = $base = Str::limit($slug.'-'.$attributes['slug'], 56, '');
            for ($n = 2; OptionSet::where('slug', $copySlug)->exists(); $n++) {
                $copySlug = $base.'-'.$n;
            }

            return OptionSet::create([
                ...$set->only(['display_name', 'box_title', 'layout', 'intro_title', 'intro_text']),
                'slug' => $copySlug,
                'name' => Str::limit($set->name.' ('.$attributes['name'].')', 120, ''),
                'position' => (int) OptionSet::max('position') + 1,
                'options' => $edited[$slug],
            ])->slug;
        }, $attributes['series']);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveProductRequest $request, Product $product): array
    {
        $data = $request->validated();
        $currentImages = $product->images ?? [];

        // Keep only images the product already had, in the order given, minus any marked for removal.
        $images = array_values(array_filter(
            $data['images'],
            fn (string $path): bool => in_array($path, $currentImages, true) && ! in_array($path, $data['remove_images'], true),
        ));

        foreach ($request->file('new_images', []) as $file) {
            $images[] = ImageUploader::store($file, 'products', $data['slug']);
        }

        return [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'category_id' => $data['category_id'],
            'shape' => $data['shape'],
            'series' => $data['series'],
            'sizes' => $data['sizes'],
            'images' => $images,
            'drawing_count' => min($data['drawing_count'], count($images)),
            'description' => $data['description'] ?? '',
            'specs' => $data['specs'],
            'tags' => $data['tags'],
            'prices' => $data['prices'],
            'is_active' => $data['is_active'],
            'position' => $data['position'],
            'colors' => match ($data['colors_mode']) {
                'category' => null,
                'none' => [],
                default => array_values(array_unique([...$data['colors'], ...$this->addColors($data['new_colors'])])),
            },
            'comparison' => $data['comparison'] ?? null,
            'warranty' => $data['warranty'],
            'warranty_lines' => $data['warranty'] === 'custom' ? trim((string) $data['warranty_lines']) : null,
            'care_text' => filled($data['care_text'] ?? null) ? trim($data['care_text']) : null,
            'details_text' => filled($data['details_text'] ?? null) ? trim($data['details_text']) : null,
            'faq' => array_map(fn (array $item): array => ['question' => trim($item['question']), 'answer' => trim($item['answer'])], $data['faq']) ?: null,
            'show_comparison' => $data['show_comparison'],
            'pick_size' => $data['pick_size'],
            'variation_images' => $this->variationImages($request, $product, $data['slug']),
            'sku' => filled($data['sku'] ?? null) ? $data['sku'] : null,
            'hsn_code' => filled($data['hsn_code'] ?? null) ? $data['hsn_code'] : null,
            'gst_rate' => $data['gst_rate'] ?? null,
            'ship_weight' => $data['ship_weight'] ?? null,
            'ship_length' => $data['ship_length'] ?? null,
            'ship_breadth' => $data['ship_breadth'] ?? null,
            'ship_height' => $data['ship_height'] ?? null,
        ];
    }

    /**
     * Add colours typed on the product form to the colour list (Product page settings),
     * so other products can pick them too. Returns their names, which this product gets.
     *
     * @param  list<array{name: string, hex: string}>  $colors
     * @return list<string>
     */
    private function addColors(array $colors): array
    {
        if ($colors === []) {
            return [];
        }

        $settings = Setting::group('colors');
        $known = collect($settings['swatches'])->pluck('name')->map(fn ($name) => mb_strtolower($name))->all();

        foreach ($colors as $color) {
            if (! in_array(mb_strtolower(trim($color['name'])), $known, true)) {
                $settings['swatches'][] = ['name' => trim($color['name']), 'hex' => strtolower($color['hex'])];
                $known[] = mb_strtolower(trim($color['name']));
            }
        }

        Setting::put('colors', $settings);

        return array_map(fn (array $color): string => collect($settings['swatches'])->first(
            fn (array $swatch) => mb_strtolower($swatch['name']) === mb_strtolower(trim($color['name']))
        )['name'], $colors);
    }

    /**
     * The product's option pictures after this save: removed ones are deleted, uploads are added,
     * each under its option's box key (for example "a1"), as the product page looks them up.
     *
     * @return array<string, string>|null
     */
    private function variationImages(SaveProductRequest $request, Product $product, string $slug): ?array
    {
        $pictures = $product->variation_images ?? [];

        foreach ($request->validated('variation_remove') as $key) {
            if (isset($pictures[$key])) {
                ImageUploader::delete($pictures[$key]);
                unset($pictures[$key]);
            }
        }

        foreach ($request->file('variation_new', []) as $key => $file) {
            $key = OptionSet::boxKey((string) $key);

            if ($key === '') {
                continue;
            }

            if (isset($pictures[$key])) {
                ImageUploader::delete($pictures[$key]);
            }

            $pictures[$key] = ImageUploader::store($file, 'variations', $slug.'-'.$key);
        }

        return $pictures ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Product $product): array
    {
        $categories = Category::with('subcategories')->orderBy('position')->get();

        $types = collect(config('shop.shapes'))
            ->map(fn (string $name): string => "{$name} bathtub")
            ->merge($categories->flatMap->subcategories->mapWithKeys(fn (Subcategory $sub): array => [$sub->slug => $sub->name]))
            ->merge($categories->mapWithKeys(fn (Category $category): array => [$category->slug => $category->name]));

        if ($product->shape && ! $types->has($product->shape)) {
            $types->put($product->shape, $product->shape);
        }

        return [
            'product' => $product,
            'categories' => $categories,
            'types' => $types,
            'series' => OptionSet::forAdmin(),
            'optionSets' => OptionSet::orderBy('position')->get()->keyBy('slug'),
            'setUsage' => OptionSet::usage(),
            'swatches' => Setting::group('colors')['swatches'],
            'categoryColors' => Setting::group('colors')['categories'],
            'optionBoxes' => OptionSet::where('slug', $product->series[0] ?? '')->first()?->boxes() ?? [],
            'pickedSubcategories' => $product->exists ? $product->subcategories->pluck('id')->all() : [],
        ];
    }
}
