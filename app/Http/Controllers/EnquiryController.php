<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnquiryController extends Controller
{
    /**
     * Save an enquiry from any of the site's contact forms and email it to the shop.
     * An enquiry sent while signed in is saved to the customer's account.
     */
    public function store(StoreEnquiryRequest $request): JsonResponse
    {
        $contact = $request->validated('contact');

        $enquiry = Enquiry::create([
            'customer_id' => $request->user('customer')?->id,
            'subject' => $request->validated('subject'),
            'name' => $contact['name'],
            'phone' => $contact['phone'],
            'email' => $contact['email'] ?? null,
            'city' => $contact['city'] ?? null,
            'fields' => array_filter($request->validated('fields'), fn (?string $value): bool => filled($value)),
            'page' => $request->validated('page'),
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to(config('shop.notify_email'))->send(new EnquiryReceived($enquiry));
        } catch (Throwable $exception) {
            report($exception);
        }

        return response()->json(['id' => $enquiry->id], 201);
    }
}
