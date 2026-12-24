<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OptionSet;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * List categories with their sub-categories, in menu order.
     */
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::with('subcategories')->withCount('products')->orderBy('position')->orderBy('id')->get(),
            'optionSetNames' => OptionSet::pluck('name', 'slug')->all(),
        ]);
    }

    /**
     * Show the form for a new category.
     */
    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['position' => (int) Category::max('position') + 1]),
        ]);
    }

    /**
     * Save a new category.
     */
    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($this->validated($request, new Category));

        return redirect()->route('admin.categories.index')->with('status', "{$category->name} was added.");
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    /**
     * Save changes to a category.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.categories.index')->with('status', "{$category->name} was saved.");
    }

    /**
     * Delete a category that has no products. Its sub-categories are deleted with it.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => "{$category->name} still has products. Move or delete them first."]);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', "{$category->name} was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Category $category): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category)],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'new_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], attributes: ['slug' => 'web address', 'new_image' => 'image']);

        $attributes = collect($data)->only(['name', 'slug', 'position'])->all();

        if ($request->hasFile('new_image')) {
            $attributes['image'] = ImageUploader::store($request->file('new_image'), 'categories', $data['slug']);
        }

        return $attributes;
    }
}
