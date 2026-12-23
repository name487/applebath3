<?php

namespace App\Http\Controllers\Account;

use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use App\Http\Controllers\Controller;
use App\Mail\ServiceRequestReceived;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Support\MailAfterResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceRequestController extends Controller
{
    /**
     * Ask to cancel, return or replace one of the customer's own orders, or report another issue.
     * Photos are kept on the private disk, so only staff can see them.
     */
    public function store(Request $request, string $reference): RedirectResponse
    {
        $order = $this->ownOrder($request, $reference);
        $allowed = array_map(fn (ServiceRequestType $type): string => $type->value, $order->allowedServiceRequests());

        if ($allowed === []) {
            return back()->withErrors(['service' => 'This order cannot take a new request right now.'], 'service');
        }

        $type = ServiceRequestType::tryFrom((string) $request->input('type'));

        $data = $request->validateWithBag('service', [
            'type' => ['required', Rule::in($allowed)],
            'reason' => ['required', 'string', Rule::in($type?->reasons() ?? [])],
            'details' => [Rule::requiredIf($request->input('reason') === 'Other reason' || $type === ServiceRequestType::Other), 'nullable', 'string', 'max:1500'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'type.in' => 'Please choose what you need.',
            'reason.in' => 'Please choose a reason.',
            'details.required' => 'Please tell us a little more.',
            'photos.max' => 'You can add up to 3 photos.',
        ]);

        $photos = [];

        foreach ($request->file('photos', []) as $photo) {
            $photos[] = $photo->storeAs(
                'service-requests/'.$order->reference,
                Str::random(20).'.'.$photo->extension(),
                'local',
            );
        }

        $serviceRequest = $order->serviceRequests()->create([
            'customer_id' => $request->user('customer')->id,
            'type' => $data['type'],
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'photos' => $photos,
        ]);

        MailAfterResponse::to(config('shop.notify_email'), new ServiceRequestReceived($serviceRequest));

        return redirect()->route('account.orders.show', $order->reference)
            ->with('status', 'Thank you. We have your '.mb_strtolower($serviceRequest->type->label()).' request and will reply within 2 working days.');
    }

    /**
     * Withdraw a request the team has not answered yet.
     */
    public function destroy(Request $request, string $reference, ServiceRequest $serviceRequest): RedirectResponse
    {
        $order = $this->ownOrder($request, $reference);

        abort_unless($serviceRequest->order_id === $order->id, 404);

        if ($serviceRequest->status !== ServiceRequestStatus::Pending) {
            return back()->withErrors(['service' => 'Our team is already handling this request. Please contact us to change it.'], 'service');
        }

        $serviceRequest->update(['status' => ServiceRequestStatus::Withdrawn, 'resolved_at' => now()]);

        return redirect()->route('account.orders.show', $order->reference)->with('status', 'Your request was withdrawn.');
    }

    private function ownOrder(Request $request, string $reference): Order
    {
        return $request->user('customer')->orders()->where('reference', $reference)->firstOrFail();
    }
}
