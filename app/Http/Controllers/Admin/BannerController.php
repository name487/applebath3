<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Support\ImageUploader;
use App\Support\SiteLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The slides in the banner at the top of the home page.
 */
class BannerController extends Controller
{
    /**
     * List slides in the order they play.
     */
    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('position')->orderBy('id')->get()]);
    }

    /**
     * Show the form for a new slide.
     */
    public function create(): View
    {
        return view('admin.banners.form', [
            'banner' => new Banner([
                'is_active' => true,
                'button_text' => 'Shop Now',
                'position' => (int) Banner::max('position') + 1,
            ]),
        ]);
    }

    /**
     * Save a new slide.
     */
    public function store(Request $request): RedirectResponse
    {
        $banner = Banner::create($this->validated($request, new Banner));

        return redirect()->route('admin.banners.index')->with('status', "The slide \"{$banner->heading}\" was added.");
    }

    /**
     * Show the form for editing a slide.
     */
    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    /**
     * Save changes. A new image replaces the old upload, which is deleted.
     */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $oldImage = $banner->image;
        $banner->update($this->validated($request, $banner));

        if ($oldImage !== $banner->image) {
            ImageUploader::delete($oldImage);
        }

        return redirect()->route('admin.banners.index')->with('status', "The slide \"{$banner->heading}\" was saved.");
    }

    /**
     * Delete a slide and its uploaded image.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();
        ImageUploader::delete($banner->image);

        return redirect()->route('admin.banners.index')->with('status', "The slide \"{$banner->heading}\" was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Banner $banner): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:120'],
            'text' => ['nullable', 'string', 'max:250'],
            'button_text' => ['nullable', 'required_with:button_link', 'string', 'max:40'],
            'button_link' => ['nullable', 'required_with:button_text', 'string', 'max:255', 'regex:'.SiteLink::PATTERN],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'new_image' => [$banner->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [
            'button_link.regex' => 'The button link must be a page on this site starting with / (for example /products?cat=bathtubs) or a full address starting with https://.',
            'new_image.required' => 'Add the slide picture.',
        ], [
            'new_image' => 'image',
            'button_text' => 'button text',
            'button_link' => 'button link',
        ]);

        $attributes = collect($data)->except('new_image')->all();

        if ($request->hasFile('new_image')) {
            $attributes['image'] = ImageUploader::store($request->file('new_image'), 'banners', Str::limit(Str::slug($data['heading']), 50, '') ?: 'slide');
        }

        return $attributes;
    }
}
