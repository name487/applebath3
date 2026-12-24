@extends('mail.layout')

@use('App\Enums\OrderStatus')

@php
    $tone = match ($order->status) {
        OrderStatus::Confirmed, OrderStatus::Delivered => 'ok',
        OrderStatus::Quoted => 'info',
        OrderStatus::Cancelled => 'bad',
        default => 'neutral',
    };
    $steps = [OrderStatus::New, OrderStatus::Quoted, OrderStatus::Confirmed, OrderStatus::Delivered];
    $reached = array_search($order->status, $steps, true);
@endphp

@section('preheader', "Order {$order->reference}: {$order->status->customerLabel()}")
@section('eyebrow', 'Order '.$order->reference)
@section('title', "Hello {$order->name}")

@section('content')
    <p style="margin:0;">
        @switch($order->status)
            @case(OrderStatus::Quoted)
                We have prepared the quotation for your order <b>{{ $order->reference }}</b>. Please check it and reply to confirm the order, or call us with any questions.
                @break
            @case(OrderStatus::Confirmed)
                Your order <b>{{ $order->reference }}</b> is confirmed. Our team will call you to arrange delivery and installation.
                @break
            @case(OrderStatus::Delivered)
                Your order <b>{{ $order->reference }}</b> has been delivered. Thank you for choosing AVIVO. The <a href="{{ route('product-care') }}">product care guide</a> explains how to keep your bathtub looking new.
                @break
            @case(OrderStatus::Cancelled)
                Your order <b>{{ $order->reference }}</b> has been cancelled. If you did not expect this, please reply to this email.
                @break
            @default
                There is an update on your order <b>{{ $order->reference }}</b>.
        @endswitch
    </p>
    <p style="margin:16px 0 0;">Status: @include('mail.partials.pill', ['text' => $order->status->customerLabel(), 'tone' => $tone])</p>

    @if ($reached !== false)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;">
            <tr>
                @foreach ($steps as $index => $step)
                    <td align="center" valign="top" style="width:25%;padding:0 2px;">
                        <div style="height:6px;border-radius:3px;background:{{ $index <= $reached ? '#22302b' : '#e6e9e7' }};"></div>
                        <div style="margin-top:8px;font-size:12px;line-height:1.3;color:{{ $index <= $reached ? '#17201d' : '#9aa6a2' }};font-weight:{{ $index === $reached ? '700' : '500' }};">{{ $step->customerLabel() }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if ($order->trackingUrl())
        @include('mail.partials.facts', ['heading' => 'Delivery', 'rows' => ['Courier' => $order->courier_name, 'Tracking number' => $order->awb_code]])
        @include('mail.partials.button', ['url' => $order->trackingUrl(), 'label' => 'Track your parcel', 'secondary' => (bool) $order->customer_id])
    @endif

    @include('mail.partials.items')

    @if ($order->customer_id)
        @include('mail.partials.button', ['url' => route('account.orders.show', $order->reference), 'label' => 'View your order'])
    @endif

    <p style="margin:22px 0 0;font-size:14px;color:#6b7874;">Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.</p>
@endsection
