<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Certificates shown on the Certificates page and the home page.
 */
class CertificateController extends Controller
{
    /**
     * List certificates in the order they appear on the website.
     */
    public function index(): View
    {
        return view('admin.certificates.index', ['certificates' => Certificate::orderBy('position')->orderBy('id')->get()]);
    }

    /**
     * Show the form for a new certificate.
     */
    public function create(): View
    {
        return view('admin.certificates.form', [
            'certificate' => new Certificate([
                'is_active' => true,
                'show_on_home' => true,
                'position' => (int) Certificate::max('position') + 1,
            ]),
        ]);
    }

    /**
     * Save a new certificate.
     */
    public function store(Request $request): RedirectResponse
    {
        $certificate = Certificate::create($this->validated($request, new Certificate));

        return redirect()->route('admin.certificates.index')->with('status', "{$certificate->title} was added.");
    }

    /**
     * Show the form for editing a certificate.
     */
    public function edit(Certificate $certificate): View
    {
        return view('admin.certificates.form', ['certificate' => $certificate]);
    }

    /**
     * Save changes. A new image or PDF replaces the old upload, which is deleted.
     */
    public function update(Request $request, Certificate $certificate): RedirectResponse
    {
        $old = $certificate->only(['image', 'pdf']);
        $certificate->update($this->validated($request, $certificate));

        foreach ($old as $field => $path) {
            if ($path !== $certificate->{$field}) {
                $this->deleteUnusedFile($path);
            }
        }

        return redirect()->route('admin.certificates.index')->with('status', "{$certificate->title} was saved.");
    }

    /**
     * Add a copy of a certificate after the last one, using the same picture and PDF,
     * to show it more than once on the website.
     */
    public function duplicate(Certificate $certificate): RedirectResponse
    {
        $copy = $certificate->replicate();
        $copy->position = (int) Certificate::max('position') + 1;
        $copy->save();

        return redirect()->route('admin.certificates.index')->with('status', "A copy of {$certificate->title} was added.");
    }

    /**
     * Delete a certificate, and its uploaded files unless a copy still uses them.
     */
    public function destroy(Certificate $certificate): RedirectResponse
    {
        $certificate->delete();
        $this->deleteUnusedFile($certificate->image);
        $this->deleteUnusedFile($certificate->pdf);

        return redirect()->route('admin.certificates.index')->with('status', "{$certificate->title} was deleted.");
    }

    /**
     * Delete an uploaded file that no certificate uses any more.
     */
    private function deleteUnusedFile(?string $path): void
    {
        if ($path && ! Certificate::where('image', $path)->orWhere('pdf', $path)->exists()) {
            ImageUploader::delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Certificate $certificate): array
    {
        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'show_on_home' => $request->boolean('show_on_home'),
            'remove_pdf' => $request->boolean('remove_pdf'),
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'show_on_home' => ['boolean'],
            'new_image' => [$certificate->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'new_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_pdf' => ['boolean'],
        ], [
            'new_image.required' => 'Add an image of the certificate. It is shown on the website.',
        ], [
            'new_image' => 'image',
            'new_pdf' => 'PDF',
        ]);

        $attributes = collect($data)->only(['title', 'description', 'position', 'is_active', 'show_on_home'])->all();
        $name = Str::limit(Str::slug($data['title']), 50, '') ?: 'certificate';

        if ($request->hasFile('new_image')) {
            $attributes['image'] = ImageUploader::store($request->file('new_image'), 'certificates', $name);
        }

        if ($request->hasFile('new_pdf')) {
            $attributes['pdf'] = ImageUploader::store($request->file('new_pdf'), 'certificates', $name);
        } elseif ($data['remove_pdf']) {
            $attributes['pdf'] = null;
        }

        return $attributes;
    }
}
