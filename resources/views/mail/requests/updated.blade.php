@use('App\Enums\ServiceRequestStatus')
<x-mail::message>
# Hello {{ $serviceRequest->order->name }}

@switch($serviceRequest->status)
@case(ServiceRequestStatus::Approved)
Your {{ $kind }} request for order **{{ $serviceRequest->order->reference }}** is approved.
@break
@case(ServiceRequestStatus::Rejected)
We are sorry, we could not approve your {{ $kind }} request for order **{{ $serviceRequest->order->reference }}**.
@break
@case(ServiceRequestStatus::Completed)
Your {{ $kind }} request for order **{{ $serviceRequest->order->reference }}** is complete.
@break
@default
There is an update on your {{ $kind }} request for order **{{ $serviceRequest->order->reference }}**.
@endswitch

@if ($serviceRequest->refund_amount)
**Refund:** {{ \App\Support\Money::format($serviceRequest->refund_amount) }}{{ $serviceRequest->razorpay_refund_id ? ', sent back to the card, UPI or bank account you paid with. It usually arrives in 5 to 7 working days.' : '' }}
@endif

@if (filled($serviceRequest->reply))
**Message from our team:**<br>
{{ $serviceRequest->reply }}
@endif

<x-mail::button :url="route('account.orders.show', $serviceRequest->order->reference)">
View your order
</x-mail::button>

Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}.

Regards,<br>
{{ $site['company'] ?? config('app.name') }}
</x-mail::message>
