@extends('admin.layout')

@section('title', "Order {$order->reference}")

@php
    $labels = [
        'company' => 'Company', 'gstin' => 'GSTIN', 'floor' => 'Floor', 'lift' => 'Lift',
        'install' => 'Installation help', 'ready_water' => 'Water inlet and drain ready',
        'ready_floor' => 'Floor tiled and level', 'ready_power' => 'Power socket ready',
        'ready_geyser' => 'Geyser 35 L or more', 'day' => 'Preferred day', 'slot' => 'Preferred time',
        'photos' => 'Bathroom photos', 'notes' => 'Order notes',
    ];
@endphp

@section('content')
    <div class="top">
        <div>
            <h1>Order {{ $order->reference }}</h1>
            <div class="muted">Placed {{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</div>
        </div>
        <div class="actions">
            <span class="badge {{ $order->status->value }}">{{ $order->status->label() }}</span>
            <a class="btn ghost" href="{{ route('admin.orders.index') }}">‹ All orders</a>
        </div>
    </div>

    <div class="grid two">
        <section class="card">
            <h2>Products</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('product', ['id' => $item['id']]) }}" target="_blank" rel="noopener">{{ $item['name'] }}</a>
                                    @if (filled($item['options'] ?? null))<div class="small muted">{{ $item['options'] }}</div>@endif
                                </td>
                                <td class="num">{{ $item['qty'] }}</td>
                                <td class="num">{{ \App\Support\Money::format($item['price'] ?? 0) }}</td>
                                <td class="num">{{ \App\Support\Money::format(($item['price'] ?? 0) * $item['qty']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($order->bill && ! empty($order->bill['subtotal']))
                <dl class="facts" style="margin-top:12px">
                    <dt>Subtotal</dt><dd>{{ \App\Support\Money::format($order->bill['subtotal']) }}</dd>
                    @if (! empty($order->bill['discount']))
                        <dt>Coupon {{ $order->bill['code'] }}</dt><dd>− {{ \App\Support\Money::format($order->bill['discount']) }}</dd>
                    @endif
                    <dt>{{ ! empty($order->bill['included']) ? 'Includes GST' : 'GST' }} {{ $order->bill['rate'] }}%</dt><dd>{{ \App\Support\Money::format($order->bill['gst']) }}</dd>
                    <dt><b>Total</b></dt><dd><b>{{ \App\Support\Money::format($order->bill['total']) }}</b></dd>
                </dl>
            @else
                <p class="muted">One or more products are "Price on Request", so there is no total. Price them in the quotation.</p>
            @endif
        </section>

        <section class="card">
            <h2>Customer</h2>
            <dl class="facts">
                <dt>Name</dt><dd>{{ $order->name }}</dd>
                <dt>Account</dt><dd>@if ($order->customer)<a href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->name }}</a>@else Guest order @endif</dd>
                <dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $order->phone) }}">{{ $order->phone }}</a></dd>
                <dt>Email</dt><dd><a href="mailto:{{ $order->email }}?subject={{ rawurlencode('Your order request '.$order->reference) }}">{{ $order->email }}</a></dd>
                <dt>Address</dt><dd>{{ $order->address }}, {{ $order->city }}, {{ $order->state }} {{ $order->pin }}</dd>
                @foreach ($labels as $key => $label)
                    @if (filled($order->details[$key] ?? null))
                        <dt>{{ $label }}</dt><dd>{{ $order->details[$key] }}</dd>
                    @endif
                @endforeach
            </dl>
        </section>
    </div>

    <form class="card" method="POST" action="{{ route('admin.orders.update', $order) }}">
        @csrf
        @method('PUT')
        <h2>Follow-up</h2>
        <div class="row2">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $order->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label class="check" style="margin-bottom:12px"><input type="hidden" name="notify_customer" value="0"><input type="checkbox" name="notify_customer" value="1" @checked(old('notify_customer', '1'))>
            Email the customer when the status changes (to {{ $order->email }})</label>
        <div class="field">
            <label for="admin_notes">Team notes <span class="hint">(only staff see these)</span></label>
            <textarea id="admin_notes" name="admin_notes" rows="4">{{ old('admin_notes', $order->admin_notes) }}</textarea>
        </div>
        <button class="btn" type="submit">Save</button>
    </form>
@endsection
