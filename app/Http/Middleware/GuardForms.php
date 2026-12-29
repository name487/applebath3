<?php

namespace App\Http\Middleware;

use App\Models\SuspiciousIp;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the website's forms from bots:
 * - addresses blocked under Security in the admin panel may not send forms,
 * - the hidden "website_url" field (the honeypot) must stay empty: people never see it,
 * - the form must not come back within 2 seconds of the page being shown (form_time).
 * Each catch is saved against the sender's address.
 */
class GuardForms
{
    /** Seconds a person needs at least to fill in a form. */
    public const MIN_SECONDS = 2;

    public function handle(Request $request, Closure $next): Response
    {
        if (SuspiciousIp::isBlockedIp($request->ip())) {
            SuspiciousIp::record($request, 'blocked');

            return self::refuse($request, 429, 'Too many attempts came from your network. Please try again later, or call or WhatsApp us.');
        }

        if (filled($request->input('website_url'))) {
            return $this->trip($request, 'honeypot');
        }

        if ($request->has('form_time')) {
            try {
                $shownAt = (int) Crypt::decryptString((string) $request->input('form_time'));
            } catch (DecryptException) {
                return $this->trip($request, 'bad_token');
            }

            if (now()->timestamp - $shownAt < self::MIN_SECONDS) {
                return $this->trip($request, 'too_fast');
            }
        }

        return $next($request);
    }

    /**
     * The hidden fields every protected form carries.
     */
    public static function fields(): string
    {
        return '<div class="hp-field" aria-hidden="true"><label>Leave this field empty <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off"></label></div>'
            .'<input type="hidden" name="form_time" value="'.e(Crypt::encryptString((string) now()->timestamp)).'">';
    }

    /**
     * The answer for a refused form: JSON for the website's scripts, the form page with a
     * message otherwise.
     */
    public static function refuse(Request $request, int $status, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => ['form' => [$message]]], $status);
        }

        if ($status === 429) {
            return response()->view('errors.too-many', ['message' => $message], 429);
        }

        return back()
            ->withInput($request->except(['password', 'password_confirmation', 'current_password', 'website_url', 'form_time']))
            ->withErrors(['form' => $message]);
    }

    private function trip(Request $request, string $reason): Response
    {
        SuspiciousIp::record($request, $reason);

        return self::refuse($request, 422, 'Your form could not be sent. Please reload the page, wait a moment and try again.');
    }
}
