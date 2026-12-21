@php
    $cell = fn (mixed $value): string => str_replace(['|', "\r", "\n"], ['\|', '', '<br>'], e((string) $value));
    $money = function (?int $amount): string {
        if (! $amount) {
            return 'Price on Request';
        }
        $digits = (string) $amount;
        $lastThree = substr($digits, -3);
        $rest = substr($digits, 0, -3);

        return '₹'.($rest === '' ? $lastThree : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$lastThree);
    };
    $labels = [
        'name' => 'Name', 'company' => 'Company', 'phone' => 'Phone', 'email' => 'Email',
        'address' => 'Address', 'city' => 'City', 'state' => 'State', 'pin' => 'PIN', 'gstin' => 'GSTIN',
        'floor' => 'Floor', 'lift' => 'Lift', 'install' => 'Installation help',
        'ready_water' => 'Water inlet and drain ready', 'ready_floor' => 'Floor tiled and level',
        'ready_power' => 'Power socket ready', 'ready_geyser' => 'Geyser 35 L or more',
        'day' => 'Preferred day', 'slot' => 'Preferred time', 'photos' => 'Bathroom photos', 'notes' => 'Order notes',
    ];
@endphp
<x-mail::message>
# New order request {{ $order->reference }}

Placed on {{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}. Reply to this email to answer the customer.

<x-mail::table>
| Product | Qty | Amount |
| :------ | :-: | -----: |
@foreach ($order->items as $item)
| {!! $cell($item['name'].(filled($item['options'] ?? null) ? ' ('.$item['options'].')' : '')) !!} | {{ $item['qty'] }} | {{ $money(isset($item['price']) ? $item['price'] * $item['qty'] : null) }} |
@endforeach
</x-mail::table>

@if ($order->bill && ! empty($order->bill['subtotal']))
**Subtotal:** {{ $money($order->bill['subtotal']) }}<br>
@if (! empty($order->bill['discount']))
**Coupon {{ $order->bill['code'] }}:** - {{ $money($order->bill['discount']) }}<br>
@endif
**{{ ! empty($order->bill['included']) ? 'Includes GST' : 'GST' }} {{ $order->bill['rate'] }}%:** {{ $money($order->bill['gst']) }}<br>
**Total:** {{ $money($order->bill['total']) }}
@else
**Total:** {{ $money($order->total) }}
@endif

Prices are as shown on the website when the order was placed. Confirm them in the quotation.

## Customer details

<x-mail::table>
| | |
| :-- | :-- |
@foreach ($labels as $key => $label)
@if (filled($order->details[$key] ?? null))
| {{ $label }} | {!! $cell($order->details[$key]) !!} |
@endif
@endforeach
</x-mail::table>
</x-mail::message>
