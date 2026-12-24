<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * What every product page shows besides the product itself: notes, the FAQ, the guarantee
 * strips, the standard warranty, and the colours customers can pick.
 */
class ProductPageController extends Controller
{
    /**
     * Show the product page settings.
     */
    public function edit(): View
    {
        return view('admin.product-page', [
            'page' => Setting::group('product_page'),
            'colors' => Setting::group('colors'),
            'categories' => Category::orderBy('position')->get(['slug', 'name']),
        ]);
    }

    /**
     * Save the product page settings. Empty FAQ and colour rows are dropped.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'faq' => collect($request->input('faq', []))->filter(fn ($row) => filled($row['question'] ?? null) || filled($row['answer'] ?? null))->values()->all(),
            'swatches' => collect($request->input('swatches', []))->filter(fn ($row) => filled($row['name'] ?? null))->values()->all(),
        ]);

        $strip = ['array', 'size:3'];
        $data = $request->validate([
            'delivery_note' => ['nullable', 'string', 'max:200'],
            'option_note' => ['nullable', 'string', 'max:200'],
            'no_warranty_text' => ['required', 'string', 'max:300'],
            'warranty_lines' => ['required', 'string', 'max:1000'],
            'warranty_strip' => $strip,
            'warranty_strip.*.title' => ['nullable', 'string', 'max:30'],
            'warranty_strip.*.text' => ['nullable', 'string', 'max:60'],
            'general_strip' => $strip,
            'general_strip.*.title' => ['nullable', 'string', 'max:30'],
            'general_strip.*.text' => ['nullable', 'string', 'max:60'],
            'support_strip.title' => ['nullable', 'string', 'max:30'],
            'support_strip.text' => ['nullable', 'string', 'max:60'],
            'faq' => ['array', 'max:20'],
            'faq.*.question' => ['required', 'string', 'max:200'],
            'faq.*.answer' => ['required', 'string', 'max:1000'],
            'swatches' => ['required', 'array', 'min:1', 'max:30'],
            'swatches.*.name' => ['required', 'string', 'max:30', 'distinct'],
            'swatches.*.hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'category_colors' => ['array'],
            'category_colors.*' => ['array'],
            'category_colors.*.*' => ['string', 'max:30'],
        ], [
            'faq.*.question.required' => 'Each FAQ needs a question and an answer.',
            'faq.*.answer.required' => 'Each FAQ needs a question and an answer.',
            'swatches.*.hex.regex' => 'Colours are written like #fff4d8.',
            'swatches.*.name.distinct' => 'Two colours have the same name.',
        ]);

        $names = collect($data['swatches'])->pluck('name')->all();
        $row = fn (?array $item): array => ['title' => trim((string) ($item['title'] ?? '')), 'text' => trim((string) ($item['text'] ?? ''))];

        DB::transaction(function () use ($data, $names, $row): void {
            Setting::put('product_page', [
                'delivery_note' => (string) ($data['delivery_note'] ?? ''),
                'option_note' => (string) ($data['option_note'] ?? ''),
                'no_warranty_text' => $data['no_warranty_text'],
                'warranty_lines' => array_values(array_filter(array_map('trim', preg_split('/\R/', $data['warranty_lines'])))),
                'warranty_strip' => array_map($row, $data['warranty_strip']),
                'general_strip' => array_map($row, $data['general_strip']),
                'support_strip' => $row($data['support_strip'] ?? null),
                'faq' => array_map(fn (array $item): array => ['question' => trim($item['question']), 'answer' => trim($item['answer'])], $data['faq'] ?? []),
            ]);

            Setting::put('colors', [
                'swatches' => array_map(fn (array $swatch): array => ['name' => trim($swatch['name']), 'hex' => strtolower($swatch['hex'])], $data['swatches']),
                'categories' => Category::pluck('slug')
                    ->mapWithKeys(fn (string $slug): array => [$slug => array_values(array_intersect($names, $data['category_colors'][$slug] ?? []))])
                    ->all(),
            ]);
        });

        return redirect()->route('admin.product-page.edit')->with('status', 'Product page settings saved.');
    }
}
