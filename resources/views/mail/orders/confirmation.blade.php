@extends('mail.layout')

@php
    $money = fn (?int $amount): string => \App\Support\Money::format($amount);
    $paid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
@endphp

@section('preheader', "Order {$order->reference}: ".($paid ? 'payment received' : ($order->total > 0 ? 'pay on delivery' : 'quotation to follow')))
@section('eyebrow', 'Order '.$order->reference)
@section('title', "Thank you, {$order->name}")

@section('content')
    <p style="margin:0 0 6px;">
        @if ($paid)
            We have received your order <b>{{ $order->reference }}</b> and your payment of <b>{{ $money($order->total) }}</b>. Our team will call you to arrange delivery and installation.
        @elseif ($order->total > 0)
            We have received your order <b>{{ $order->reference }}</b>. You will pay <b>{{ $money($order->total) }}</b> on delivery. Our team will call you to confirm the order and arrange delivery.
        @else
            We have received your order request <b>{{ $order->reference }}</b>. No payment has been taken. Our team will contact you with a written quotation showing the final price, taxes, delivery charges and payment terms.
        @endif
    </p>
    <p style="margin:14px 0 0;">
        @include('mail.partials.pill', [
            'text' => $paid ? 'Paid online' : ($order->total > 0 ? 'Cash on delivery' : 'Quotation to follow'),
            'tone' => $paid ? 'ok' : 'warn',
        ])
    </p>

    @include('mail.partials.items')

    @include('mail.partials.facts', [
        'heading' => 'Delivery',
        'rows' => [
            'Deliver to' => $order->name."\n".$order->address."\n".$order->city.', '.$order->state.' '.$order->pin,
            'Phone' => $order->phone,
            'Payment' => $order->payment_method->label().($paid && $order->razorpay_payment_id ? ', payment '.$order->razorpay_payment_id : ''),
            'Preferred installation day' => filled($order->details['day'] ?? null) ? $order->details['day'].(filled($order->details['slot'] ?? null) ? ', '.$order->details['slot'] : '') : null,
        ],
    ])

    @if ($order->customer_id)
        @include('mail.partials.button', ['url' => route('account.orders.show', $order->reference), 'label' => 'Follow your order'])
    @else
        <p style="margin:20px 0 0;font-size:14px;color:#6b7874;">Create an account with this email address at <a href="{{ route('register') }}">{{ route('register') }}</a> to follow this order online.</p>
    @endif

    <p style="margin:22px 0 0;font-size:14px;color:#6b7874;">Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}, and mention {{ $order->reference }}.</p>
@endsection
