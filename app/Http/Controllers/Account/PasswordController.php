<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Show the change-password form.
     */
    public function edit(): View
    {
        return view('account.password');
    }

    /**
     * Change the customer's password. Devices that were kept signed in have to sign in again.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'Choose a password different from your current one.',
        ]);

        $customer = $request->user('customer');
        $customer->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('account.password.edit')->with('status', 'Your password was changed.');
    }
}
