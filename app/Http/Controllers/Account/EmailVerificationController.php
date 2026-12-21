<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EmailVerificationController extends Controller
{
    /**
     * Ask the customer to confirm their email address.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user('customer')->hasVerifiedEmail()) {
            return redirect()->route('account.dashboard');
        }

        return view('account.verify-email');
    }

    /**
     * Confirm the email address from the link in the email, then bring in
     * orders and enquiries sent from that address before the account existed.
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $customer = $request->user('customer');

        abort_unless(
            hash_equals((string) $customer->getKey(), $id)
                && hash_equals(sha1($customer->getEmailForVerification()), $hash),
            403,
        );

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
            event(new Verified($customer));
        }

        $customer->claimGuestHistory();

        return redirect()->route('account.dashboard')->with('status', 'Thank you, your email address is confirmed.');
    }

    /**
     * Send the confirmation email again.
     */
    public function send(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');

        if ($customer->hasVerifiedEmail()) {
            return redirect()->route('account.dashboard');
        }

        try {
            $customer->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['email' => 'We could not send the email just now. Please try again later.']);
        }

        return back()->with('status', 'A new confirmation link was sent to '.$customer->email.'.');
    }
}
