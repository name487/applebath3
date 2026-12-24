@extends('mail.layout')

@php
    $labels = [
        'company' => 'Company', 'gstin' => 'GSTIN', 'floor' => 'Floor', 'lift' => 'Lift', 'install' => 'Installation help',
        'ready_water' => 'Water inlet and drain ready', 'ready_floor' => 'Floor tiled and level',
        'ready_power' => 'Power socket ready', 'ready_geyser' => 'Geyser 35 L or more',
        'day' => 'Preferred day', 'slot' => 'Preferred time', 'photos' => 'Bathroom photos', 'notes' => 'Order notes',
    ];
    $paid = $order->payment_status === \App\Enums\PaymentStatus::Paid;
@endphp

@section('preheader', "{$order->name}, {$order->city}: ".\App\Support\Money::format($order->total ?: null))
@section('eyebrow', 'New order')
@section('title', "Order {$order->reference}")

@section('content')
    <p style="margin:0;">Placed on {{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }} by <b>{{ $order->name }}</b>. Reply to this email to answer the customer.</p>
    <p style="margin:14px 0 0;">
        @include('mail.partials.pill', ['text' => $order->payment_method->label().', '.strtolower($order->payment_status->label()), 'tone' => $paid ? 'ok' : 'warn'])
    </p>
    <p style="margin:10px 0 0;font-size:13px;color:#6b7874;">Payment: {{ $order->payment_method->label() }}, {{ strtolower($order->payment_status->label()) }}{{ $order->razorpay_payment_id ? ' (Razorpay payment '.$order->razorpay_payment_id.')' : '' }}</p>

    @include('mail.partials.items')

    @include('mail.partials.facts', [
        'heading' => 'Customer',
        'rows' => [
            'Name' => $order->name,
            'Phone' => $order->phone,
            'Email' => $order->email,
            'Address' => $order->address."\n".$order->city.', '.$order->state.' '.$order->pin,
            ...collect($labels)->mapWithKeys(fn ($label, $key) => [$label => $order->details[$key] ?? null])->all(),
        ],
    ])

    @include('mail.partials.button', ['url' => route('admin.orders.show', $order), 'label' => 'Open in the admin panel'])
    <p style="margin:14px 0 0;font-size:13px;color:#6b7874;">Prices are as shown on the website when the order was placed.</p>
@endsection
