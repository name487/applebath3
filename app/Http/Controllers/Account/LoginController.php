<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the customer sign-in form.
     */
    public function create(Request $request): View
    {
        $this->rememberReturnPage($request);

        return view('account.login');
    }

    /**
     * Sign a customer in.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is not correct.',
            ]);
        }

        $request->session()->regenerate();
        $request->user('customer')->claimGuestHistory();

        return redirect()->intended(route('account.dashboard'));
    }

    /**
     * Sign the customer out. The next page clears their wishlist, cart and checkout details from the browser.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('signedOut', true);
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
