@php
    $cell = fn (mixed $value): string => str_replace(['|', "\r", "\n"], ['\|', '', '<br>'], e((string) $value));
    $money = fn (?int $amount): string => \App\Support\Money::format($amount);
@endphp
<x-mail::message>
# Thank you, {{ $order->name }}

We have received your order request **{{ $order->reference }}**. No payment has been taken. Our team will contact you with a written quotation showing the final price, taxes, delivery charges and payment terms.

<x-mail::table>
| Product | Qty | Amount |
| :------ | :-: | -----: |
@foreach ($order->items as $item)
| {!! $cell($item['name'].(filled($item['options'] ?? null) ? ' ('.$item['options'].')' : '')) !!} | {{ $item['qty'] }} | {{ $money(! empty($item['price']) ? $item['price'] * $item['qty'] : null) }} |
@endforeach
</x-mail::table>

@if ($order->bill && ! empty($order->bill['subtotal']))
**Subtotal:** {{ $money($order->bill['subtotal']) }}<br>
@if (! empty($order->bill['discount']))
**Coupon {{ $order->bill['code'] }}:** - {{ $money($order->bill['discount']) }}<br>
@endif
**{{ ! empty($order->bill['included']) ? 'Includes GST' : 'GST' }} {{ $order->bill['rate'] }}%:** {{ $money($order->bill['gst']) }}<br>
**Estimated total:** {{ $money($order->bill['total']) }}
@else
Some products are priced on request. The full price will be in your quotation.
@endif

**Delivery to:** {!! $cell($order->name.', '.$order->address.', '.$order->city.', '.$order->state.' '.$order->pin) !!}<br>
@if (filled($order->details['day'] ?? null))
**Preferred installation day:** {!! $cell($order->details['day'].(filled($order->details['slot'] ?? null) ? ', '.$order->details['slot'] : '')) !!}
@endif

@if ($order->customer_id)
<x-mail::button :url="route('account.orders.show', $order->reference)">
Follow your order
</x-mail::button>
@else
Create an account with this email address at {{ route('register') }} to follow this order online.
@endif

Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.

Regards,<br>
{{ $site['company'] ?? config('app.name') }}
</x-mail::message>
