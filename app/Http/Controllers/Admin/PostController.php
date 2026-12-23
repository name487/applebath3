<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\ImageUploader;
use App\Support\SiteLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Projects and news items. Both use these screens, under admin/projects and admin/news.
 */
class PostController extends Controller
{
    /**
     * List the projects or the news.
     */
    public function index(string $type): View
    {
        $type = PostType::fromSlug($type);

        return view('admin.posts.index', [
            'type' => $type,
            'posts' => Post::where('type', $type)
                ->when($type === PostType::News, fn ($query) => $query->orderByDesc('published_on'), fn ($query) => $query->orderBy('position'))
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    /**
     * Show the form for a new project or news item.
     */
    public function create(string $type): View
    {
        $type = PostType::fromSlug($type);

        return view('admin.posts.form', [
            'type' => $type,
            'post' => new Post([
                'type' => $type,
                'is_active' => true,
                'show_on_home' => true,
                'published_on' => now(config('shop.timezone')),
                'position' => (int) Post::where('type', $type)->max('position') + 1,
            ]),
        ]);
    }

    /**
     * Save a new project or news item.
     */
    public function store(Request $request, string $type): RedirectResponse
    {
        $type = PostType::fromSlug($type);
        $post = Post::create([...$this->validated($request, new Post, $type), 'type' => $type]);

        return redirect()->route('admin.posts.index', $type->slug())->with('status', "{$post->title} was added.");
    }

    /**
     * Show the form for editing a project or news item.
     */
    public function edit(string $type, Post $post): View
    {
        $type = $this->typeOf($post, $type);

        return view('admin.posts.form', ['type' => $type, 'post' => $post]);
    }

    /**
     * Save changes. A new image replaces the old upload, which is deleted.
     */
    public function update(Request $request, string $type, Post $post): RedirectResponse
    {
        $type = $this->typeOf($post, $type);
        $oldImage = $post->image;
        $post->update($this->validated($request, $post, $type));

        if ($oldImage !== $post->image) {
            ImageUploader::delete($oldImage);
        }

        return redirect()->route('admin.posts.index', $type->slug())->with('status', "{$post->title} was saved.");
    }

    /**
     * Delete a project or news item and its uploaded image.
     */
    public function destroy(string $type, Post $post): RedirectResponse
    {
        $type = $this->typeOf($post, $type);
        $post->delete();
        ImageUploader::delete($post->image);

        return redirect()->route('admin.posts.index', $type->slug())->with('status', "{$post->title} was deleted.");
    }

    /**
     * The item must belong to the section in the address, so a news item cannot be edited as a project.
     */
    private function typeOf(Post $post, string $slug): PostType
    {
        abort_unless($post->type->slug() === $slug, 404);

        return $post->type;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Post $post, PostType $type): array
    {
        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'show_on_home' => $request->boolean('show_on_home'),
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:100'],
            'published_on' => [$type === PostType::News ? 'required' : 'nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'link' => ['nullable', 'string', 'max:255', 'regex:'.SiteLink::PATTERN],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'show_on_home' => ['boolean'],
            'new_image' => [$post->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'link.regex' => 'The link must be a page on this site starting with / or a full address starting with https://.',
            'new_image.required' => 'Add a picture. It is shown on the website.',
        ], [
            'new_image' => 'image',
            'published_on' => 'date',
        ]);

        $attributes = collect($data)->except('new_image')->all();

        if ($request->hasFile('new_image')) {
            $attributes['image'] = ImageUploader::store($request->file('new_image'), $type->slug(), Str::limit(Str::slug($data['title']), 50, '') ?: $type->value);
        }

        return $attributes;
    }
}
