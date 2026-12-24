@extends('mail.layout')

@use('App\Enums\ServiceRequestStatus')

@php
    $order = $serviceRequest->order;
    $tone = match ($serviceRequest->status) {
        ServiceRequestStatus::Approved, ServiceRequestStatus::Completed => 'ok',
        ServiceRequestStatus::Rejected => 'bad',
        default => 'neutral',
    };
@endphp

@section('preheader', ucfirst($kind).' request: '.$serviceRequest->status->label())
@section('eyebrow', 'Order '.$order->reference)
@section('title', "Hello {$order->name}")

@section('content')
    <p style="margin:0;">
        @switch($serviceRequest->status)
            @case(ServiceRequestStatus::Approved)
                Your {{ $kind }} request for order <b>{{ $order->reference }}</b> is approved.
                @break
            @case(ServiceRequestStatus::Rejected)
                We are sorry, we could not approve your {{ $kind }} request for order <b>{{ $order->reference }}</b>.
                @break
            @case(ServiceRequestStatus::Completed)
                Your {{ $kind }} request for order <b>{{ $order->reference }}</b> is complete.
                @break
            @default
                There is an update on your {{ $kind }} request for order <b>{{ $order->reference }}</b>.
        @endswitch
    </p>
    <p style="margin:16px 0 0;">@include('mail.partials.pill', ['text' => $serviceRequest->status->label(), 'tone' => $tone])</p>

    @if ($serviceRequest->refund_amount)
        <p style="margin:18px 0 0;padding:12px 16px;border-radius:10px;background:#e7f5ee;color:#135c3b;">
            <b>Refund: {{ \App\Support\Money::format($serviceRequest->refund_amount) }}</b>{{ $serviceRequest->razorpay_refund_id ? ', sent back to the card, UPI or bank account you paid with. It usually arrives in 5 to 7 working days.' : '' }}
        </p>
    @endif

    @if (filled($serviceRequest->reply))
        <div style="margin:18px 0 0;padding:14px 18px;border-left:4px solid #c58b20;background:#fbf3e2;border-radius:0 10px 10px 0;">
            <div style="font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#9a6200;margin-bottom:4px;">Message from our team</div>
            {!! nl2br(e($serviceRequest->reply), false) !!}
        </div>
    @endif

    @include('mail.partials.button', ['url' => route('account.orders.show', $order->reference), 'label' => 'View your order'])

    <p style="margin:22px 0 0;font-size:14px;color:#6b7874;">Questions? Reply to this email{{ filled($site['phone'] ?? null) ? ' or call '.$site['phone'] : '' }}.</p>
@endsection
