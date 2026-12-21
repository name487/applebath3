<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Show the company details and tax settings.
     */
    public function edit(): View
    {
        return view('admin.settings', [
            'site' => Setting::group('site'),
            'shop' => Setting::group('shop'),
        ]);
    }

    /**
     * Save the company details and tax settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'whatsapp' => preg_replace('/\D/', '', (string) $request->input('whatsapp')),
            'gst_included' => $request->boolean('gst_included'),
        ]);

        $socialUrl = ['nullable', 'url:https,http', 'max:255'];

        $data = $request->validate([
            'brand' => ['required', 'string', 'max:60'],
            'company' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 \-()]{7,30}$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\d{10,15}$/'],
            'salesOffice' => ['nullable', 'string', 'max:300'],
            'regdOffice' => ['nullable', 'string', 'max:300'],
            'facebook' => $socialUrl,
            'instagram' => $socialUrl,
            'youtube' => $socialUrl,
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'gst_included' => ['boolean'],
        ], [
            'whatsapp.regex' => 'Enter the WhatsApp number with country code and digits only, for example 919820012345.',
        ], [
            'salesOffice' => 'sales office',
            'regdOffice' => 'registered office',
            'gst_rate' => 'GST rate',
        ]);

        DB::transaction(function () use ($data): void {
            Setting::put('site', [
                'brand' => $data['brand'],
                'company' => $data['company'],
                'email' => $data['email'],
                'phone' => (string) ($data['phone'] ?? ''),
                'whatsapp' => (string) ($data['whatsapp'] ?? ''),
                'salesOffice' => (string) ($data['salesOffice'] ?? ''),
                'regdOffice' => (string) ($data['regdOffice'] ?? ''),
                'social' => [
                    'facebook' => (string) ($data['facebook'] ?? ''),
                    'instagram' => (string) ($data['instagram'] ?? ''),
                    'youtube' => (string) ($data['youtube'] ?? ''),
                ],
            ]);

            Setting::put('shop', [
                'gst_rate' => (float) $data['gst_rate'],
                'gst_included' => $data['gst_included'],
            ]);
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }
}
