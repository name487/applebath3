<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Show the customer's contact and delivery details.
     */
    public function edit(Request $request): View
    {
        return view('account.profile', ['customer' => $request->user('customer')]);
    }

    /**
     * Save the customer's details. A new email address has to be confirmed again.
     */
    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'gstin' => strtoupper(trim((string) $request->input('gstin'))) ?: null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:100', Rule::unique('customers', 'email')->ignore($customer)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 \-]{10,16}$/'],
            'company' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'regex:/^[0-9A-Z]{15}$/'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:60'],
            'state' => ['nullable', 'string', Rule::in(config('shop.states'))],
            'pin' => ['nullable', 'string', 'regex:/^[A-Za-z0-9 \-]{4,10}$/'],
        ], [
            'email.unique' => 'Another account already uses this email.',
            'phone.regex' => 'Enter a valid phone number.',
            'gstin.regex' => 'GSTIN has 15 letters and digits.',
            'pin.regex' => 'Enter a valid PIN or postal code.',
        ], [
            'pin' => 'PIN / postal code',
            'gstin' => 'GSTIN',
        ]);

        $customer->fill($data);
        $emailChanged = $customer->isDirty('email');

        if ($emailChanged) {
            $customer->email_verified_at = null;
        }

        $customer->save();

        if ($emailChanged) {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                report($exception);
            }

            return redirect()->route('account.profile.edit')
                ->with('status', 'Your details were saved. Please confirm your new email address from the link we sent.');
        }

        return redirect()->route('account.profile.edit')->with('status', 'Your details were saved.');
    }

    /**
     * Delete the customer's account. Their orders stay with the shop, without the account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', [
            'password' => ['required', 'current_password:customer'],
        ], [
            'password.current_password' => 'The password is not correct.',
        ]);

        $customer = $request->user('customer');

        Auth::guard('customer')->logout();
        $customer->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
