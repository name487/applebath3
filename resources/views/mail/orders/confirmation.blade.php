@php
    $cell = fn (mixed $value): string => str_replace(['|', "\r", "\n"], ['\|', '', '<br>'], e((string) $value));
    $money = fn (?int $amount): string => \App\Support\Money::format($amount);
@endphp
<x-mail::message>
# Thank you, {{ $order->name }}

@if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
We have received your order **{{ $order->reference }}** and your payment of **{{ $money($order->total) }}**. Our team will call you to arrange delivery and installation.
@elseif ($order->total > 0)
We have received your order **{{ $order->reference }}**. You will pay **{{ $money($order->total) }}** on delivery. Our team will call you to confirm the order and arrange delivery.
@else
We have received your order request **{{ $order->reference }}**. No payment has been taken. Our team will contact you with a written quotation showing the final price, taxes, delivery charges and payment terms.
@endif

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
@foreach (\App\Support\Invoice::taxes($order) as $tax)
**{{ ! empty($order->bill['included']) ? 'Includes ' : '' }}{{ $tax['label'] }}:** {{ $tax['amount'] ? $money($tax['amount']) : '₹0' }}<br>
@endforeach
**Total:** {{ $money($order->bill['total']) }}<br>
**Payment:** {{ $order->payment_method->label() }}{{ $order->payment_status === \App\Enums\PaymentStatus::Paid && $order->razorpay_payment_id ? ' ('.$order->razorpay_payment_id.')' : '' }}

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
