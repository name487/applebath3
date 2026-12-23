<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('site_images');
    }

    public function test_the_home_page_keeps_its_slides_projects_and_news(): void
    {
        $this->assertSame(4, Banner::count());

        $this->get(route('home'))
            ->assertSeeInOrder(['The Purest Form of Bathing Luxury', 'Design Your Own Hydromassage', 'Rich and Modern', 'Bathtubs for Signature Spaces'])
            ->assertSee('<h1>The Purest Form of Bathing Luxury</h1>', false)
            ->assertSee(url('/products?cat=bathtubs&sub=built-in'))
            ->assertSee('Sample Project: Hotel')
            ->assertSeeInOrder(['Sample News 1', 'Sample News 2', 'Sample News 3']);
        $this->get(route('projects'))->assertSee('Sample Project: Health Club');
        $this->get(route('news'))->assertSee('Sample News 3');
    }

    public function test_staff_can_add_edit_and_delete_slides(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.banners.index'))->assertOk()->assertSee('Rich and Modern');
        $this->post(route('admin.banners.store'), [
            'label' => 'New season', 'heading' => 'Winter Steam Offers', 'text' => 'Up to 15% off steam generators.',
            'button_text' => 'See Steam', 'button_link' => '/steam', 'position' => 0, 'is_active' => '1',
            'new_image' => UploadedFile::fake()->image('steam.jpg', 1920, 800),
        ])->assertRedirect(route('admin.banners.index'));

        $banner = Banner::where('heading', 'Winter Steam Offers')->sole();
        $this->assertStringStartsWith('images/uploads/banners/winter-steam-offers-', $banner->image);
        $this->get(route('home'))->assertSee('<h1>Winter Steam Offers</h1>', false)->assertSee(url('/steam'));

        $this->put(route('admin.banners.update', $banner), ['heading' => 'Winter Steam Offers', 'position' => 0])
            ->assertRedirect(route('admin.banners.index'));
        $this->get(route('home'))->assertDontSee('Winter Steam Offers');

        $this->delete(route('admin.banners.destroy', $banner))->assertRedirect(route('admin.banners.index'));
        Storage::disk('site_images')->assertMissing(str_replace('images/uploads/', '', $banner->image));
    }

    public function test_slide_links_and_pictures_are_checked(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.banners.store'), [
            'heading' => 'Bad', 'position' => 1, 'button_text' => 'Go', 'button_link' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['button_link', 'new_image']);
        $this->post(route('admin.banners.store'), [
            'heading' => 'Bad', 'position' => 1, 'button_link' => '//evil.example', 'new_image' => UploadedFile::fake()->image('a.jpg'),
        ])->assertSessionHasErrors(['button_link', 'button_text']);

        $this->assertSame(4, Banner::count());
    }

    public function test_with_no_slides_the_banner_is_hidden(): void
    {
        Banner::query()->delete();

        $this->get(route('home'))->assertOk()->assertDontSee('class="hero"', false);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function sections(): array
    {
        return ['projects' => ['projects', 'projects'], 'news' => ['news', 'news']];
    }

    #[DataProvider('sections')]
    public function test_staff_can_publish_projects_and_news(string $section, string $page): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.posts.index', $section))->assertOk();
        $this->get(route('admin.posts.create', $section))->assertOk();

        $this->post(route('admin.posts.store', $section), [
            'title' => 'Fresh item', 'location' => 'Pune', 'published_on' => now()->addDay()->toDateString(),
            'summary' => 'Twelve Cosmo tubs supplied.', 'link' => 'https://example.com/story', 'position' => 0,
            'is_active' => '1', 'show_on_home' => '1', 'new_image' => UploadedFile::fake()->image('site.jpg'),
        ])->assertRedirect(route('admin.posts.index', $section));

        $post = Post::where('title', 'Fresh item')->sole();
        $this->assertSame($section === 'news' ? 'news' : 'project', $post->type->value);

        $this->get(route($page))->assertSeeInOrder(['Fresh item', 'Twelve Cosmo tubs supplied.', 'Read more'])->assertSee('https://example.com/story');
        $this->get(route('home'))->assertSee('Fresh item');

        $this->put(route('admin.posts.update', [$section, $post]), [
            'title' => 'Fresh item', 'published_on' => now()->toDateString(), 'position' => 0, 'is_active' => '1',
        ]);
        $this->get(route('home'))->assertDontSee('Fresh item');
        $this->get(route($page))->assertSee('Fresh item');

        $this->delete(route('admin.posts.destroy', [$section, $post]))->assertRedirect(route('admin.posts.index', $section));
        $this->assertModelMissing($post);
    }

    public function test_news_is_newest_first_and_needs_a_date(): void
    {
        $this->actingAs(User::factory()->create());
        Post::query()->delete();
        Post::factory()->news()->create(['title' => 'Older', 'published_on' => '2026-01-01']);
        Post::factory()->news()->create(['title' => 'Newer', 'published_on' => '2026-12-01']);

        $this->get(route('news'))->assertSeeInOrder(['Newer', '1 Dec 2026', 'Older']);
        $this->post(route('admin.posts.store', 'news'), ['title' => 'No date', 'position' => 0, 'new_image' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasErrors('published_on');
    }

    public function test_a_news_item_cannot_be_edited_as_a_project(): void
    {
        $this->actingAs(User::factory()->create());
        $news = Post::factory()->news()->create();

        $this->get(route('admin.posts.edit', ['projects', $news]))->assertNotFound();
        $this->get('/admin/events')->assertNotFound();
    }

    public function test_hidden_items_and_empty_sections(): void
    {
        Post::query()->update(['is_active' => false]);

        $this->get(route('home'))->assertDontSee('Our Projects')->assertDontSee('Latest News');
        $this->get(route('projects'))->assertSee('Our projects will be shown here soon.');
        $this->get(route('news'))->assertSee('News will be posted here soon.');
    }

    public function test_guests_cannot_manage_site_content(): void
    {
        $this->get(route('admin.banners.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.posts.index', 'news'))->assertRedirect(route('admin.login'));
    }
}
