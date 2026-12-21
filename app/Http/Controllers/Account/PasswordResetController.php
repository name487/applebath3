<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    /**
     * Show the form that asks for the account's email address.
     */
    public function request(): View
    {
        return view('account.forgot-password');
    }

    /**
     * Email a password reset link.
     *
     * The answer is the same whether or not an account exists, so the form
     * cannot be used to find out who has one.
     */
    public function email(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => ['required', 'email']]);

        try {
            $status = Password::broker('customers')->sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'We could not send the email just now. Please try again later.',
            ]);
        }

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return back()->with('status', 'If an account uses that email, we have sent it a link to choose a new password.');
    }

    /**
     * Show the form to choose a new password.
     */
    public function edit(Request $request, string $token): View
    {
        return view('account.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    /**
     * Save the new password.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $customer, string $password): void {
                $customer->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($customer));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This link is not valid or has expired. Please ask for a new one.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Your password was changed. You can sign in now.');
    }
}
