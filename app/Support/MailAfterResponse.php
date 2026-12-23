<?php

namespace App\Support;

use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sends email after the page has been sent to the visitor, so a slow mail server never
 * makes checkout or sign-up wait. It needs no queue worker. A failed email is logged
 * and never shown to the visitor.
 */
class MailAfterResponse
{
    /**
     * Send a mailable to one address once the response has gone out.
     */
    public static function to(string $address, Mailable $mailable): void
    {
        static::run(fn () => Mail::to($address)->send($mailable));
    }

    /**
     * Run any sending code, such as a notification, once the response has gone out.
     */
    public static function run(Closure $send): void
    {
        defer(function () use ($send): void {
            try {
                $send();
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
