@php($order = $serviceRequest->order)
<x-mail::message>
# {{ $serviceRequest->type->label() }} request

**Order:** {{ $order->reference }} ({{ \App\Support\Money::format($order->total ?: null) }}, {{ $order->payment_method->label() }}, {{ strtolower($order->payment_status->label()) }})<br>
**Customer:** {{ $order->name }}, {{ $order->phone }}<br>
**Reason:** {{ $serviceRequest->reason }}

@if (filled($serviceRequest->details))
{{ $serviceRequest->details }}
@endif

@if ($serviceRequest->photoPaths())
The customer added {{ count($serviceRequest->photoPaths()) }} {{ Str::plural('photo', count($serviceRequest->photoPaths())) }}. See them on the order page.
@endif

<x-mail::button :url="route('admin.orders.show', $order)">
Open the order
</x-mail::button>
</x-mail::message>
