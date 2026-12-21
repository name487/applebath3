@extends('account.layout')

@section('title', "Order {$order->reference}")
@section('heading', "Order {$order->reference}")

@use('App\Enums\OrderStatus')
@use('App\Support\Money')

@php
    $steps = [OrderStatus::New, OrderStatus::Quoted, OrderStatus::Confirmed, OrderStatus::Delivered];
    $reached = array_search($order->status, $steps, true);
    $labels = [
        'floor' => 'Floor', 'lift' => 'Lift', 'install' => 'Installation help',
        'day' => 'Preferred day', 'slot' => 'Preferred time', 'notes' => 'Order notes',
    ];
@endphp

@section('content')
    <div class="panel-head">
        <p class="note">Placed on {{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</p>
        <a href="{{ route('account.orders.index') }}">‹ All orders</a>
    </div>

    <section class="acc-panel">
        @if ($order->status === OrderStatus::Cancelled)
            <p>@include('account.partials.status', ['status' => $order->status]) This order was cancelled. <a href="{{ route('contact') }}">Contact us</a> if you have questions.</p>
        @else
            <ol class="track">
                @foreach ($steps as $index => $step)
                    <li @class(['done' => $index <= $reached, 'on' => $index === $reached])><i>{{ $index + 1 }}</i>{{ $step->customerLabel() }}</li>
                @endforeach
            </ol>
            <p class="note">
                @switch($order->status)
                    @case(OrderStatus::New) We have your order request. Our team will send you a written quotation. @break
                    @case(OrderStatus::Quoted) We have sent you a quotation. Reply to it or call us to confirm the order. @break
                    @case(OrderStatus::Confirmed) Your order is confirmed. Our team will call you to arrange delivery and installation. @break
                    @case(OrderStatus::Delivered) Your order was delivered. Thank you for choosing AVIVO. @break
                @endswitch
            </p>
        @endif
    </section>

    <section class="acc-panel">
        <h2>Products</h2>
        <ul class="order-items">
            @foreach ($order->items as $item)
                <li>
                    @if (! empty($item['image']))<img src="{{ asset($item['image']) }}" alt="">@endif
                    <div>
                        <a href="{{ route('product', ['id' => $item['id']]) }}">{{ $item['name'] }}</a> <b>× {{ $item['qty'] }}</b>
                        @if (filled($item['options'] ?? null))<small>{{ $item['options'] }}</small>@endif
                    </div>
                    <strong>{{ Money::format(($item['price'] ?? 0) ? $item['price'] * $item['qty'] : null) }}</strong>
                </li>
            @endforeach
        </ul>
        @if ($order->bill && ! empty($order->bill['subtotal']))
            <dl class="bill">
                <dt>Subtotal</dt><dd>{{ Money::format($order->bill['subtotal']) }}</dd>
                @if (! empty($order->bill['discount']))
                    <dt>Coupon {{ $order->bill['code'] }}</dt><dd>− {{ Money::format($order->bill['discount']) }}</dd>
                @endif
                <dt>{{ ! empty($order->bill['included']) ? 'Includes GST' : 'GST' }} {{ $order->bill['rate'] }}%</dt><dd>{{ Money::format($order->bill['gst']) }}</dd>
                <dt class="grand">Total</dt><dd class="grand">{{ Money::format($order->bill['total']) }}</dd>
            </dl>
            <p class="note">The final price, delivery charges and payment terms are in your written quotation.</p>
        @else
            <p class="note">Some products are priced on request. The full price is in your written quotation.</p>
        @endif
    </section>

    <div class="acc-two">
        <section class="acc-panel">
            <h2>Delivery details</h2>
            <dl class="facts">
                <dt>Name</dt><dd>{{ $order->name }}</dd>
                @if ($order->company)<dt>Company</dt><dd>{{ $order->company }}</dd>@endif
                <dt>Phone</dt><dd>{{ $order->phone }}</dd>
                <dt>Email</dt><dd>{{ $order->email }}</dd>
                <dt>Address</dt><dd>{{ $order->address }}, {{ $order->city }}, {{ $order->state }} {{ $order->pin }}</dd>
                @if ($order->gstin)<dt>GSTIN</dt><dd>{{ $order->gstin }}</dd>@endif
            </dl>
        </section>
        <section class="acc-panel">
            <h2>Installation</h2>
            <dl class="facts">
                @forelse (array_filter(array_intersect_key($order->details, $labels), 'filled') as $key => $value)
                    <dt>{{ $labels[$key] }}</dt><dd>{{ $value }}</dd>
                @empty
                    <dd class="note">No installation details were given.</dd>
                @endforelse
            </dl>
        </section>
    </div>

    <p class="note">Questions about this order? <a href="{{ route('contact') }}">Contact us</a> or email
        <a href="mailto:{{ $site['email'] }}?subject={{ rawurlencode('Order '.$order->reference) }}">{{ $site['email'] }}</a> and mention {{ $order->reference }}.</p>
@endsection
