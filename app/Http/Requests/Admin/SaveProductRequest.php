<?php

namespace App\Http\Requests\Admin;

use App\Models\OptionSet;
use App\Models\Product;
use App\Models\Setting;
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
        $current = $this->route('product') instanceof Product ? $this->route('product') : null;

        $lines = fn (?string $text): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), 'strlen'));

        $sizes = array_map(function (string $line): array {
            $parts = array_map('trim', explode('|', $line));

            return array_filter(['mm' => $parts[0] ?? '', 'ft' => $parts[1] ?? '', 'label' => $parts[2] ?? ''], 'strlen');
        }, $lines($this->input('sizes_text')));

        $specs = [];
        $badSpecs = [];

        // the form sends specification rows; older forms and tests send "Name: value" lines
        if ($this->has('spec_rows')) {
            foreach ((array) $this->input('spec_rows') as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                $value = trim((string) ($row['value'] ?? ''));

                if ($name !== '' && $value !== '') {
                    $specs[$name] = $value;
                } elseif ($name !== '' || $value !== '') {
                    $badSpecs[] = $name.$value;
                }
            }
        }

        foreach ($this->has('spec_rows') ? [] : $lines($this->input('specs_text')) as $line) {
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
            'set_options' => collect((array) $this->input('set_options', []))
                ->only((array) $this->input('series', []))
                ->map(fn ($choices) => OptionSet::choicesFromForm((array) $choices))
                ->all(),
            'subcategories' => array_values((array) $this->input('subcategories', [])),
            'images' => array_values((array) $this->input('images', [])),
            'remove_images' => array_values((array) $this->input('remove_images', [])),
            'is_active' => $this->boolean('is_active'),
            'colors' => array_values((array) $this->input('colors', $current?->colors ?? [])),
            'variation_remove' => array_values((array) $this->input('variation_remove', [])),
            // fields left out keep the product's current values
            'colors_mode' => $this->input('colors_mode', match (true) {
                $current?->colors === null => 'category',
                $current->colors === [] => 'none',
                default => 'custom',
            }),
            'warranty' => $this->input('warranty', $current?->warranty ?? 'none'),
            'warranty_lines' => $this->has('warranty_rows')
                ? implode("\n", array_filter(array_map('trim', (array) $this->input('warranty_rows')), 'strlen'))
                : $this->input('warranty_lines', $current?->warranty_lines),
            'comparison' => $this->has('comparison') ? self::comparisonTable((array) $this->input('comparison')) : $current?->comparison,
            'new_colors' => collect((array) $this->input('new_colors', []))->filter(fn ($row) => filled($row['name'] ?? null))->values()->all(),
            'care_text' => $this->input('care_text', $current?->care_text),
            'details_text' => $this->input('details_text', $current?->details_text),
            'faq' => $this->has('faq')
                ? collect((array) $this->input('faq'))
                    ->filter(fn ($row) => filled($row['question'] ?? null) || filled($row['answer'] ?? null))
                    ->values()
                    ->all()
                : ($current?->faq ?? []),
            'show_comparison' => $this->has('show_comparison') ? $this->boolean('show_comparison') : ($current?->show_comparison ?? true),
            'pick_size' => $this->has('pick_size') ? $this->boolean('pick_size') : ($current?->pick_size ?? false),
        ]);
    }

    /**
     * Tidy the comparison table from the form: drop empty columns and rows, keep one value per
     * column. Null when nothing is left, so the option set's table is used.
     *
     * @param  array<string, mixed>  $table
     * @return array{columns: list<string>, rows: list<array{feature: string, values: list<string>}>}|null
     */
    private static function comparisonTable(array $table): ?array
    {
        $columns = array_map(fn ($column) => trim((string) $column), (array) ($table['columns'] ?? []));
        $keep = array_keys(array_filter($columns, 'strlen'));

        $rows = [];

        foreach ((array) ($table['rows'] ?? []) as $row) {
            $feature = trim((string) ($row['feature'] ?? ''));
            $values = array_map(fn (int $index) => trim((string) (($row['values'] ?? [])[$index] ?? '')), $keep);

            if ($feature !== '' || array_filter($values, 'strlen')) {
                $rows[] = ['feature' => $feature, 'values' => $values];
            }
        }

        if ($keep === [] || $rows === []) {
            return null;
        }

        return ['columns' => array_values(array_intersect_key($columns, array_flip($keep))), 'rows' => $rows];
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
            'series.*' => ['string', Rule::in(OptionSet::pluck('slug')->all())],
            'set_options' => ['array'],
            'set_options.*' => ['array', 'min:1', 'max:30'],
            'set_options.*.*.name' => ['required', 'string', 'max:80'],
            'set_options.*.*.box' => ['nullable', 'string', 'max:10'],
            'set_options.*.*.price' => ['nullable', 'integer', 'min:0', 'max:29'],
            'set_options.*.*.features' => ['array', 'max:20'],
            'set_options.*.*.features.*' => ['string', 'max:120'],
            'set_scope' => ['array'],
            'set_scope.*' => [Rule::in(['all', 'product'])],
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
            'sku' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'hsn_code' => ['nullable', 'digits_between:4,8'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'ship_weight' => ['nullable', 'numeric', 'min:0.1', 'max:2000'],
            'ship_length' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ship_breadth' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ship_height' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'colors_mode' => ['required', Rule::in(['category', 'custom', 'none'])],
            'colors' => ['array', 'max:20'],
            'colors.*' => ['string', Rule::in([
                ...collect(Setting::group('colors')['swatches'])->pluck('name')->all(),
                ...collect($this->input('new_colors', []))->pluck('name')->map(fn ($name) => trim((string) $name))->all(),
            ])],
            'warranty' => ['required', Rule::in(['standard', 'custom', 'none'])],
            'warranty_lines' => ['nullable', 'required_if:warranty,custom', 'string', 'max:1000'],
            'care_text' => ['nullable', 'string', 'max:5000'],
            'details_text' => ['nullable', 'string', 'max:10000'],
            'faq' => ['array', 'max:20'],
            'faq.*.question' => ['required', 'string', 'max:200'],
            'faq.*.answer' => ['required', 'string', 'max:1000'],
            'show_comparison' => ['boolean'],
            'pick_size' => ['boolean'],
            'comparison' => ['nullable', 'array'],
            'comparison.columns' => ['required_with:comparison', 'array', 'min:1', 'max:8'],
            'comparison.columns.*' => ['string', 'max:60'],
            'comparison.rows' => ['required_with:comparison', 'array', 'min:1', 'max:40'],
            'comparison.rows.*.feature' => ['required', 'string', 'max:120'],
            'comparison.rows.*.values' => ['array'],
            'comparison.rows.*.values.*' => ['nullable', 'string', 'max:120'],
            'new_colors' => ['array', 'max:10'],
            'new_colors.*.name' => ['required', 'string', 'max:30'],
            'new_colors.*.hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'variation_new' => ['array', 'max:30'],
            'variation_new.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'variation_remove' => ['array'],
            'variation_remove.*' => ['string', 'max:60'],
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
            'bad_specs.max' => 'Each specification needs a name and a value.',
            'sku.regex' => 'Use letters, numbers, dots, dashes, underscores and slashes in the SKU.',
            'hsn_code.digits_between' => 'The HSN code has 4 to 8 digits.',
            'new_colors.*.hex.regex' => 'Pick the new colour with the colour box.',
            'sizes.*.mm.required' => 'Each size line needs the size in mm first.',
            'prices.*.min' => 'Prices must be whole rupees above 0.',
            'slug.regex' => 'The web address may use only lowercase letters, numbers and hyphens.',
            'warranty_lines.required_if' => 'Write the warranty, one line per item, or choose another warranty option.',
            'colors.*.in' => 'Choose colours from the list. Add new colours under Product page settings.',
            'faq.*.question.required' => 'Each FAQ needs a question and an answer.',
            'faq.*.answer.required' => 'Each FAQ needs a question and an answer.',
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
