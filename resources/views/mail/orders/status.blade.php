@use('App\Enums\OrderStatus')
<x-mail::message>
# Hello {{ $order->name }}

@switch($order->status)
@case(OrderStatus::Quoted)
We have prepared the quotation for your order **{{ $order->reference }}**. Please check it and reply to confirm the order, or call us with any questions.
@break
@case(OrderStatus::Confirmed)
Your order **{{ $order->reference }}** is confirmed. Our team will call you to arrange delivery and installation.
@break
@case(OrderStatus::Delivered)
Your order **{{ $order->reference }}** has been delivered. Thank you for choosing AVIVO. The [product care guide]({{ route('product-care') }}) explains how to keep your bathtub looking new.
@break
@case(OrderStatus::Cancelled)
Your order **{{ $order->reference }}** has been cancelled. If you did not expect this, please reply to this email.
@break
@default
There is an update on your order **{{ $order->reference }}**.
@endswitch

**Status:** {{ $order->status->customerLabel() }}
@if ($order->trackingUrl())

**Courier:** {{ $order->courier_name }}, tracking number {{ $order->awb_code }}. [Track your parcel]({{ $order->trackingUrl() }})
@endif

@if ($order->customer_id)
<x-mail::button :url="route('account.orders.show', $order->reference)">
View your order
</x-mail::button>
@endif

Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.

Regards,<br>
{{ $site['company'] ?? config('app.name') }}
</x-mail::message>
