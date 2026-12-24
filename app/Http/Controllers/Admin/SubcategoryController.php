<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OptionSet;
use App\Models\Subcategory;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubcategoryController extends Controller
{
    /**
     * Show the form for a new sub-category.
     */
    public function create(Request $request): View
    {
        $category = Category::find($request->integer('category'));

        return view('admin.subcategories.form', $this->formData(new Subcategory([
            'category_id' => $category?->id,
            'position' => $category ? (int) $category->subcategories()->max('position') + 1 : 0,
        ])));
    }

    /**
     * Save a new sub-category.
     */
    public function store(Request $request): RedirectResponse
    {
        $subcategory = Subcategory::create($this->validated($request, new Subcategory));

        return redirect()->route('admin.categories.index')->with('status', "{$subcategory->name} was added.");
    }

    /**
     * Show the form for editing a sub-category.
     */
    public function edit(Subcategory $subcategory): View
    {
        return view('admin.subcategories.form', $this->formData($subcategory));
    }

    /**
     * Save changes to a sub-category.
     */
    public function update(Request $request, Subcategory $subcategory): RedirectResponse
    {
        $data = $this->validated($request, $subcategory);

        if ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $subcategory->update($data);

        return redirect()->route('admin.categories.index')->with('status', "{$subcategory->name} was saved.");
    }

    /**
     * Delete a sub-category. Its products stay in their category.
     */
    public function destroy(Subcategory $subcategory): RedirectResponse
    {
        $subcategory->delete();

        return redirect()->route('admin.categories.index')->with('status', "{$subcategory->name} was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Subcategory $subcategory): array
    {
        $request->merge([
            'slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name'))),
            'match_shapes' => array_values((array) $request->input('match_shapes', [])),
            'match_series' => array_values((array) $request->input('match_series', [])),
        ]);

        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('subcategories', 'slug')->ignore($subcategory)],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'match_shapes' => ['array'],
            'match_shapes.*' => ['string', Rule::in(array_keys(config('shop.shapes')))],
            'match_series' => ['array'],
            'match_series.*' => ['string', Rule::in(OptionSet::pluck('slug')->all())],
            'new_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], attributes: ['slug' => 'web address', 'category_id' => 'category', 'new_image' => 'image']);

        $attributes = collect($data)->except('new_image')->all();

        if ($request->hasFile('new_image')) {
            $attributes['image'] = ImageUploader::store($request->file('new_image'), 'categories', $data['slug']);
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Subcategory $subcategory): array
    {
        return [
            'subcategory' => $subcategory,
            'categories' => Category::orderBy('position')->get(),
            'shapes' => config('shop.shapes'),
            'series' => OptionSet::forAdmin(),
            'pickedProducts' => $subcategory->exists ? $subcategory->products()->orderBy('position')->get() : collect(),
        ];
    }
}
