<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OptionSet;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Option sets: the choices a product page offers (A Series packages, faucet option,
 * steam generator models), each with its features and which price it uses.
 */
class OptionSetController extends Controller
{
    /**
     * List option sets with the number of products using each.
     */
    public function index(): View
    {
        $sets = OptionSet::orderBy('position')->orderBy('id')->get();
        $usage = $this->usage();

        return view('admin.option-sets.index', ['sets' => $sets, 'usage' => $usage]);
    }

    /**
     * Show the form for a new option set.
     */
    public function create(): View
    {
        return view('admin.option-sets.form', [
            'set' => new OptionSet([
                'layout' => 'list',
                'position' => (int) OptionSet::max('position') + 1,
                'options' => [['name' => '', 'box' => null, 'price' => 0, 'features' => []]],
            ]),
            'usedBy' => 0,
        ]);
    }

    /**
     * Save a new option set.
     */
    public function store(Request $request): RedirectResponse
    {
        $set = OptionSet::create($this->validated($request, new OptionSet));

        return redirect()->route('admin.option-sets.edit', $set)->with('status', "{$set->name} was added. Pick it on a product under Prices.");
    }

    /**
     * Show the form for editing an option set.
     */
    public function edit(OptionSet $optionSet): View
    {
        return view('admin.option-sets.form', ['set' => $optionSet, 'usedBy' => $this->usage()[$optionSet->slug] ?? 0]);
    }

    /**
     * Save changes to an option set.
     */
    public function update(Request $request, OptionSet $optionSet): RedirectResponse
    {
        $optionSet->update($this->validated($request, $optionSet));

        return redirect()->route('admin.option-sets.edit', $optionSet)->with('status', "{$optionSet->name} was saved.");
    }

    /**
     * Delete an option set that no product uses.
     */
    public function destroy(OptionSet $optionSet): RedirectResponse
    {
        if ($used = $this->usage()[$optionSet->slug] ?? 0) {
            return back()->withErrors(['set' => "{$used} ".Str::plural('product', $used)." still use {$optionSet->name}. Remove it from them first."]);
        }

        $optionSet->delete();

        return redirect()->route('admin.option-sets.index')->with('status', "{$optionSet->name} was deleted.");
    }

    /**
     * How many products use each set.
     *
     * @return array<string, int>
     */
    private function usage(): array
    {
        return Product::pluck('series')->flatten()->countBy()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, OptionSet $set): array
    {
        $request->merge([
            'slug' => $set->exists ? $set->slug : Str::slug((string) ($request->input('slug') ?: $request->input('name'))),
            'options' => collect($request->input('options', []))
                ->filter(fn ($option) => filled($option['name'] ?? null))
                ->map(fn (array $option): array => [
                    'name' => trim((string) $option['name']),
                    'box' => filled($option['box'] ?? null) ? trim((string) $option['box']) : null,
                    'price' => ($option['price'] ?? '') === '' ? null : (int) $option['price'] - 1,
                    'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($option['features'] ?? ''))))),
                ])
                ->values()
                ->all(),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('option_sets', 'slug')->ignore($set)],
            'display_name' => ['required', 'string', 'max:120'],
            'box_title' => ['nullable', 'string', 'max:60'],
            'layout' => ['required', Rule::in(array_keys(OptionSet::LAYOUTS))],
            'intro_title' => ['nullable', 'string', 'max:150'],
            'intro_text' => ['nullable', 'string', 'max:500'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'options' => ['required', 'array', 'min:1', 'max:30'],
            'options.*.name' => ['required', 'string', 'max:80'],
            'options.*.box' => ['nullable', 'string', 'max:10'],
            'options.*.price' => ['nullable', 'integer', 'min:0', 'max:29'],
            'options.*.features' => ['array', 'max:20'],
            'options.*.features.*' => ['string', 'max:120'],
        ], [
            'options.required' => 'Add at least one choice.',
            'options.*.price.min' => 'The price number starts at 1, the first price in the product\'s list.',
            'slug.unique' => 'Another option set has this web name.',
        ], [
            'display_name' => 'name on the website',
        ]);

        if ($data['layout'] !== 'hydro') {
            $data['intro_title'] = $data['intro_text'] = null;
        }

        return $data;
    }
}
