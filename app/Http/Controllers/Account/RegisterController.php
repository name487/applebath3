<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    /**
     * Show the sign-up form.
     */
    public function create(Request $request): View
    {
        $this->rememberReturnPage($request);

        return view('account.register');
    }

    /**
     * Create a customer account, sign the customer in and send the email confirmation link.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:100', Rule::unique('customers', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 \-]{10,16}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email already exists. Sign in or reset your password.',
            'phone.regex' => 'Enter a valid phone number.',
            'terms.accepted' => 'Please agree to the terms and conditions and privacy policy.',
        ]);

        $customer = Customer::create(collect($data)->except('terms')->all());

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        try {
            $customer->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->intended(route('account.dashboard'))
            ->with('status', 'Welcome, '.$customer->name.'. We have sent you an email to confirm your address.');
    }

    /**
     * Remember the shop page to return to after signing in, e.g. after tapping a wishlist heart.
     * Only paths on this site are accepted.
     */
    private function rememberReturnPage(Request $request): void
    {
        $return = (string) $request->query('return');

        if (preg_match('#^/(?![/\\\\])[^\\s]*$#', $return)) {
            redirect()->setIntendedUrl(url($return));
        }
    }
}
