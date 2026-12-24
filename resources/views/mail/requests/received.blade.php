@extends('mail.layout')

@php($order = $serviceRequest->order)

@section('preheader', "{$order->name}: {$serviceRequest->reason}")
@section('eyebrow', 'Order '.$order->reference)
@section('title', $serviceRequest->type->label().' request')

@section('content')
    <p style="margin:0;"><b>{{ $order->name }}</b> asked about order {{ $order->reference }}. Reply to this email to answer them.</p>

    @include('mail.partials.facts', [
        'rows' => [
            'Request' => $serviceRequest->type->label(),
            'Reason' => $serviceRequest->reason,
            'Details' => $serviceRequest->details,
            'Photos' => $serviceRequest->photoPaths() ? count($serviceRequest->photoPaths()).' '.\Illuminate\Support\Str::plural('photo', count($serviceRequest->photoPaths())).', on the order page' : null,
            'Order' => $order->reference.', '.\App\Support\Money::format($order->total ?: null).', '.$order->payment_method->label().', '.strtolower($order->payment_status->label()),
            'Phone' => $order->phone,
        ],
    ])

    @include('mail.partials.button', ['url' => route('admin.orders.show', $order).'#requests', 'label' => 'Open the order'])
@endsection
