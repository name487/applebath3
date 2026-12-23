<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            'invoice' => Setting::group('invoice'),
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
            'seller_gstin' => strtoupper(trim((string) $request->input('seller_gstin'))),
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
            'return_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'seller_name' => ['nullable', 'string', 'max:120'],
            'seller_address' => ['nullable', 'string', 'max:300'],
            'seller_gstin' => ['nullable', 'string', 'regex:/^[0-9A-Z]{15}$/'],
            'seller_state' => ['nullable', 'string', Rule::in(config('shop.states'))],
            'seller_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 \-()]{7,30}$/'],
            'seller_email' => ['nullable', 'email', 'max:100'],
            'invoice_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\/\-]*$/'],
            'invoice_footer' => ['nullable', 'string', 'max:200'],
        ], [
            'whatsapp.regex' => 'Enter the WhatsApp number with country code and digits only, for example 919820012345.',
            'seller_gstin.regex' => 'The GSTIN has 15 letters and digits.',
            'invoice_prefix.regex' => 'The invoice prefix may use letters, digits, "-" and "/" only.',
        ], [
            'salesOffice' => 'sales office',
            'regdOffice' => 'registered office',
            'gst_rate' => 'GST rate',
            'return_days' => 'return window',
            'seller_state' => 'seller state',
            'seller_phone' => 'invoice phone',
            'seller_email' => 'invoice email',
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
                'return_days' => (int) ($data['return_days'] ?? Setting::group('shop')['return_days']),
            ]);

            Setting::put('invoice', [
                'seller_name' => (string) ($data['seller_name'] ?? ''),
                'seller_address' => (string) ($data['seller_address'] ?? ''),
                'seller_gstin' => (string) ($data['seller_gstin'] ?? ''),
                'seller_state' => $data['seller_state'] ?? Setting::group('invoice')['seller_state'],
                'seller_phone' => (string) ($data['seller_phone'] ?? ''),
                'seller_email' => (string) ($data['seller_email'] ?? ''),
                'prefix' => (string) ($data['invoice_prefix'] ?? ''),
                'footer' => (string) ($data['invoice_footer'] ?? ''),
            ]);
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }
}
