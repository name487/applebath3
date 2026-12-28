<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('site_images');
    }

    public function test_the_certificate_the_site_already_had_is_kept(): void
    {
        $certificate = Certificate::sole();

        $this->assertSame('ISO 9001:2015 Quality Management System', $certificate->title);
        $this->get(route('certificates'))->assertOk()->assertSee('ISO 9001:2015 Quality Management System')
            ->assertSee('images/certificates/iso-9001-certificate.pdf');
        $this->get(route('home'))->assertSee('View All Certificates')->assertSee('images/certificates/iso-9001.jpg');
    }

    public function test_staff_can_add_a_certificate_with_an_image_and_pdf(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.certificates.index'))->assertOk()->assertSee('ISO 9001:2015');
        $this->get(route('admin.certificates.create'))->assertOk();

        $this->post(route('admin.certificates.store'), [
            'title' => 'IS 15189 Test Report',
            'description' => 'Tested by NABL lab.',
            'position' => 2,
            'is_active' => '1',
            'show_on_home' => '1',
            'new_image' => UploadedFile::fake()->image('report.jpg', 600, 800),
            'new_pdf' => UploadedFile::fake()->create('report.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('admin.certificates.index'));

        $certificate = Certificate::where('title', 'IS 15189 Test Report')->sole();
        $this->assertStringStartsWith('images/uploads/certificates/is-15189-test-report-', $certificate->image);
        $this->assertStringEndsWith('.pdf', $certificate->pdf);
        Storage::disk('site_images')->assertExists(str_replace('images/uploads/', '', $certificate->image));

        $this->get(route('certificates'))->assertSeeInOrder(['ISO 9001:2015', 'IS 15189 Test Report', 'Tested by NABL lab.']);
        $this->get(route('home'))->assertSee('IS 15189 Test Report');
    }

    public function test_a_new_certificate_needs_an_image_and_files_are_checked(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.certificates.store'), ['title' => 'No image', 'position' => 1])->assertSessionHasErrors('new_image');
        $this->post(route('admin.certificates.store'), [
            'title' => 'Bad files', 'position' => 1,
            'new_image' => UploadedFile::fake()->create('cert.pdf', 10, 'application/pdf'),
            'new_pdf' => UploadedFile::fake()->image('cert.jpg'),
        ])->assertSessionHasErrors(['new_image', 'new_pdf']);

        $this->assertSame(1, Certificate::count());
    }

    public function test_hidden_certificates_and_home_page_choices_are_respected(): void
    {
        Certificate::query()->delete();
        Certificate::factory()->create(['title' => 'Shown everywhere', 'position' => 1]);
        Certificate::factory()->create(['title' => 'Certificates page only', 'show_on_home' => false, 'position' => 2]);
        Certificate::factory()->create(['title' => 'Hidden one', 'is_active' => false]);
        Certificate::factory()->count(5)->create(['title' => 'Extra', 'position' => 9]);

        $this->get(route('certificates'))->assertSee('Shown everywhere')->assertSee('Certificates page only')->assertDontSee('Hidden one');

        $home = $this->get(route('home'))->assertSee('Shown everywhere')->assertDontSee('Certificates page only')->assertDontSee('Hidden one');
        $this->assertSame(4, substr_count($home->getContent(), 'class="info-card contain"'));
    }

    public function test_with_no_certificates_the_home_section_is_hidden(): void
    {
        Certificate::query()->delete();

        $this->get(route('home'))->assertDontSee('View All Certificates');
        $this->get(route('certificates'))->assertSee('Our certificates will be listed here soon.');
    }

    public function test_replacing_or_deleting_removes_old_uploads_but_keeps_the_sites_own_files(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::disk('site_images')->put('certificates/old.jpg', 'x');
        $certificate = Certificate::factory()->create(['image' => 'images/uploads/certificates/old.jpg', 'pdf' => 'images/certificates/iso-9001-certificate.pdf']);

        $this->put(route('admin.certificates.update', $certificate), [
            'title' => 'Renamed', 'position' => 3, 'is_active' => '1', 'remove_pdf' => '1',
            'new_image' => UploadedFile::fake()->image('new.png'),
        ])->assertRedirect(route('admin.certificates.index'));

        $certificate->refresh();
        $this->assertSame('Renamed', $certificate->title);
        $this->assertNull($certificate->pdf);
        $this->assertFalse($certificate->show_on_home);
        Storage::disk('site_images')->assertMissing('certificates/old.jpg');
        $this->assertFileExists(public_path('images/certificates/iso-9001-certificate.pdf'));

        $this->delete(route('admin.certificates.destroy', $certificate))->assertRedirect(route('admin.certificates.index'));
        $this->assertModelMissing($certificate);
        Storage::disk('site_images')->assertMissing(str_replace('images/uploads/', '', $certificate->image));
    }

    public function test_guests_cannot_manage_certificates(): void
    {
        $this->get(route('admin.certificates.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.certificates.store'), ['title' => 'x'])->assertRedirect(route('admin.login'));
    }

    public function test_a_certificate_can_be_shown_several_times_and_copies_keep_their_files(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::disk('site_images')->put('certificates/iso.jpg', 'x');
        Storage::disk('site_images')->put('certificates/iso.pdf', 'x');
        Certificate::query()->delete();
        $certificate = Certificate::factory()->create(['title' => 'ISO 9001', 'position' => 1,
            'image' => 'images/uploads/certificates/iso.jpg', 'pdf' => 'images/uploads/certificates/iso.pdf']);

        $this->get(route('admin.certificates.index'))->assertSee('Duplicate');
        $this->post(route('admin.certificates.duplicate', $certificate))->assertRedirect(route('admin.certificates.index'));
        $this->post(route('admin.certificates.duplicate', $certificate))->assertRedirect(route('admin.certificates.index'));

        $this->assertSame(3, Certificate::where('title', 'ISO 9001')->count());
        $this->assertSame([1, 2, 3], Certificate::orderBy('position')->pluck('position')->all());
        $this->assertSame(3, substr_count($this->get(route('certificates'))->getContent(), 'images/uploads/certificates/iso.pdf" target="_blank" rel="noopener" title='));

        // deleting a copy keeps the files the others still use
        $this->delete(route('admin.certificates.destroy', Certificate::orderByDesc('position')->first()));
        Storage::disk('site_images')->assertExists('certificates/iso.jpg');
        Storage::disk('site_images')->assertExists('certificates/iso.pdf');

        // the last one takes its files with it
        Certificate::orderByDesc('position')->first()->delete();
        $this->delete(route('admin.certificates.destroy', $certificate));
        Storage::disk('site_images')->assertMissing('certificates/iso.jpg');
        Storage::disk('site_images')->assertMissing('certificates/iso.pdf');
    }
}
