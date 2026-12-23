<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The product form uses plain text boxes for lists (one size or spec per line, prices
 * separated by commas). They are turned into arrays here, before validation.
 */
class SaveProductRequest extends FormRequest
{
    /**
     * Only signed-in staff reach the admin routes.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Turn the text boxes into the lists the catalogue stores.
     */
    protected function prepareForValidation(): void
    {
        $lines = fn (?string $text): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), 'strlen'));

        $sizes = array_map(function (string $line): array {
            $parts = array_map('trim', explode('|', $line));

            return array_filter(['mm' => $parts[0] ?? '', 'ft' => $parts[1] ?? '', 'label' => $parts[2] ?? ''], 'strlen');
        }, $lines($this->input('sizes_text')));

        $specs = [];
        $badSpecs = [];

        foreach ($lines($this->input('specs_text')) as $line) {
            if (! str_contains($line, ':')) {
                $badSpecs[] = $line;

                continue;
            }

            [$key, $value] = array_map('trim', explode(':', $line, 2));
            $specs[$key] = $value;
        }

        $prices = self::parsePrices((string) $this->input('prices_text'));

        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
            'sizes' => $sizes,
            'specs' => $specs,
            'bad_specs' => $badSpecs,
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $this->input('tags_text'))), 'strlen')),
            'prices' => $prices,
            'series' => array_values((array) $this->input('series', [])),
            'subcategories' => array_values((array) $this->input('subcategories', [])),
            'images' => array_values((array) $this->input('images', [])),
            'remove_images' => array_values((array) $this->input('remove_images', [])),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * Read a list of prices such as "17100, 117000" or "₹1,25,000, ₹1,50,000". Prices are
     * separated by a comma and a space, a semicolon or a new line; commas inside a
     * number (Indian or international digit grouping) are part of the number.
     *
     * @return list<int>
     */
    public static function parsePrices(string $text): array
    {
        $prices = [];

        foreach (preg_split('/\s*[;\n]\s*|,\s+/', $text) as $piece) {
            $piece = preg_replace('/[^\d,]/', '', $piece);

            if ($piece === '' || $piece === ',') {
                continue;
            }

            $grouped = preg_match('/^\d{1,3}(,\d{2})*,\d{3}$|^\d{1,3}(,\d{3})+$/', $piece);

            foreach ($grouped ? [$piece] : explode(',', $piece) as $number) {
                $digits = str_replace(',', '', $number);

                if ($digits !== '') {
                    $prices[] = (int) $digits;
                }
            }
        }

        return $prices;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($product)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'shape' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'series' => ['array'],
            'series.*' => ['string', Rule::in(array_keys(config('shop.series')))],
            'subcategories' => ['array'],
            'subcategories.*' => ['integer', Rule::exists('subcategories', 'id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'sizes' => ['array', 'max:20'],
            'sizes.*.mm' => ['required', 'string', 'max:60'],
            'sizes.*.ft' => ['nullable', 'string', 'max:60'],
            'sizes.*.label' => ['nullable', 'string', 'max:60'],
            'specs' => ['array', 'max:40'],
            'specs.*' => ['string', 'max:300'],
            'bad_specs' => ['array', 'max:0'],
            'tags' => ['array', 'max:20'],
            'tags.*' => ['string', 'max:40'],
            'prices' => ['array', 'max:12'],
            'prices.*' => ['integer', 'min:1', 'max:100000000'],
            'images' => ['array'],
            'images.*' => ['string', 'max:255', 'regex:/^images\/[A-Za-z0-9_\/.\-]+$/'],
            'remove_images' => ['array'],
            'remove_images.*' => ['string'],
            'new_images' => ['array', 'max:12'],
            'new_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'drawing_count' => ['required', 'integer', 'min:0', 'max:20'],
            'ship_weight' => ['nullable', 'numeric', 'min:0.1', 'max:2000'],
            'ship_length' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ship_breadth' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ship_height' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bad_specs.max' => 'Write each specification as "Name: value", one per line.',
            'sizes.*.mm.required' => 'Each size line needs the size in mm first.',
            'prices.*.min' => 'Prices must be whole rupees above 0.',
            'slug.regex' => 'The web address may use only lowercase letters, numbers and hyphens.',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => 'web address',
            'category_id' => 'category',
            'shape' => 'type',
            'new_images.*' => 'image',
        ];
    }
}
