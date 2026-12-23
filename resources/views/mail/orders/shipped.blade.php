<x-mail::message>
# Hello {{ $order->name }}

Your order **{{ $order->reference }}** has been handed to **{{ $order->courier_name ?: 'our courier partner' }}**. Your tracking number is **{{ $order->awb_code }}**.

@if ($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->total > 0)
Please keep **{{ \App\Support\Money::format($order->total) }}** ready to pay on delivery, in cash or by UPI.
@endif

<x-mail::button :url="$order->trackingUrl()">
Track your parcel
</x-mail::button>

Our team will call you before delivery to arrange installation.

Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.

Regards,<br>
{{ $site['company'] ?? config('app.name') }}
</x-mail::message>
