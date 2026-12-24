@extends('mail.layout')

@section('preheader', "Tracking number {$order->awb_code}")
@section('eyebrow', 'Order '.$order->reference)
@section('title', 'Your order is on its way')

@section('content')
    <p style="margin:0;">Hello {{ $order->name }}, your order <b>{{ $order->reference }}</b> has been handed to <b>{{ $order->courier_name ?: 'our courier partner' }}</b>.</p>

    @include('mail.partials.facts', ['rows' => ['Courier' => $order->courier_name, 'Tracking number' => $order->awb_code]])

    @if ($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->total > 0)
        <p style="margin:18px 0 0;padding:12px 16px;border-radius:10px;background:#fff4dc;color:#7a4e00;">Please keep <b>{{ \App\Support\Money::format($order->total) }}</b> ready to pay on delivery, in cash or by UPI.</p>
    @endif

    @include('mail.partials.button', ['url' => $order->trackingUrl(), 'label' => 'Track your parcel'])

    @include('mail.partials.items')

    <p style="margin:22px 0 0;font-size:14px;color:#6b7874;">Our team will call you before delivery to arrange installation. Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.</p>
@endsection
