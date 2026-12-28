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
            @if ($order->invoice_number || ($order->total > 0 && $order->status !== \App\Enums\OrderStatus::Cancelled))
                <a class="btn" href="{{ route('admin.orders.invoice', $order) }}" title="{{ $order->invoice_number ? 'Invoice '.$order->invoiceLabel().', issued '.$order->invoiced_at->timezone(config('shop.timezone'))->format('j M Y') : 'Gives this order the next invoice number' }}">⬇ Download invoice{{ $order->invoice_number ? ' '.$order->invoiceLabel() : '' }}</a>
            @endif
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
                        @php($pictures = $order->itemPictures())
                        @foreach ($order->items as $index => $item)
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        @if ($pictures[$index] ?? null)
                                            <a href="{{ asset($pictures[$index]) }}" target="_blank" rel="noopener"><img class="item-thumb" src="{{ asset($pictures[$index]) }}" alt="" loading="lazy"></a>
                                        @else
                                            <span class="item-thumb"></span>
                                        @endif
                                        <div>
                                            <a href="{{ route('product', ['id' => $item['id']]) }}" target="_blank" rel="noopener">{{ $item['name'] }}</a>
                                            @if (filled($item['options'] ?? null))<div class="small muted">{{ $item['options'] }}</div>@endif
                                        </div>
                                    </div>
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
                    @foreach (\App\Support\Invoice::taxes($order) as $tax)
                        <dt>{{ ! empty($order->bill['included']) ? 'Includes ' : '' }}{{ $tax['label'] }}</dt><dd>{{ $tax['amount'] ? \App\Support\Money::format($tax['amount']) : '₹0' }}</dd>
                    @endforeach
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

    @if ($order->serviceRequests->isNotEmpty())
        @include('admin.requests.panel')
    @endif

    <div class="grid two">
        <section class="card">
            <h2>Payment</h2>
            <dl class="facts">
                <dt>Method</dt><dd>{{ $order->payment_method === \App\Enums\PaymentMethod::Razorpay ? 'Online (Razorpay)' : 'Cash on delivery' }}</dd>
                <dt>Status</dt><dd><span class="badge {{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'confirmed' : 'new' }}">{{ $order->awaitsOnlinePayment() ? 'Awaiting online payment' : $order->payment_status->label() }}</span></dd>
                @if ($order->paid_at)<dt>Paid on</dt><dd>{{ $order->paid_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</dd>@endif
                @if ($order->razorpay_payment_id)<dt>Razorpay payment</dt><dd>{{ $order->razorpay_payment_id }}</dd>@endif
                @if ($order->razorpay_order_id)<dt>Razorpay order</dt><dd class="small">{{ $order->razorpay_order_id }}</dd>@endif
            </dl>
            @if ($order->awaitsOnlinePayment())
                <p class="small muted">The customer started paying online but did not finish. They can pay from their account, or you can call them.</p>
            @endif
            @if ($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->total > 0)
                <form method="POST" action="{{ route('admin.orders.paid', $order) }}" onsubmit="return confirm('Mark {{ $order->reference }} as paid?')" style="margin-top:12px">
                    @csrf
                    <button class="btn ghost small" type="submit">Mark as paid (cash or UPI received)</button>
                </form>
            @endif
        </section>

        <section class="card">
            <h2>Delivery (Shiprocket)</h2>
            @error('shiprocket', 'shiprocket')<div class="errors" role="alert">{{ $message }}</div>@enderror
            @unless ($shiprocketReady)
                <p class="small muted">Shiprocket is not set up. Add SHIPROCKET_EMAIL and SHIPROCKET_PASSWORD to .env.</p>
            @endunless
            @if (! $order->shiprocket_order_id)
                <p class="small muted">Check the packed size, then create the order in Shiprocket (pickup address "{{ config('services.shiprocket.pickup_location') }}").</p>
                <form method="POST" action="{{ route('admin.orders.shipment.store', $order) }}">
                    @csrf
                    <div class="row2">
                        <div class="field"><label for="weight">Weight (kg)</label><input id="weight" name="weight" type="number" step="0.1" min="0.1" value="{{ old('weight', $package['weight']) }}" required></div>
                        <div class="field"><label for="length">Length (cm)</label><input id="length" name="length" type="number" min="1" value="{{ old('length', $package['length']) }}" required></div>
                        <div class="field"><label for="breadth">Breadth (cm)</label><input id="breadth" name="breadth" type="number" min="1" value="{{ old('breadth', $package['breadth']) }}" required></div>
                        <div class="field"><label for="height">Height (cm)</label><input id="height" name="height" type="number" min="1" value="{{ old('height', $package['height']) }}" required></div>
                    </div>
                    <button class="btn" type="submit" @disabled(! $shiprocketReady || $order->awaitsOnlinePayment() || $order->status === \App\Enums\OrderStatus::Cancelled)>Create Shiprocket order</button>
                </form>
            @else
                <dl class="facts">
                    <dt>Shiprocket order</dt><dd>{{ $order->shiprocket_order_id }} (shipment {{ $order->shiprocket_shipment_id }})</dd>
                    <dt>Status</dt><dd>{{ $order->shipping_status ?: '—' }}</dd>
                    @if ($order->awb_code)
                        <dt>Courier</dt><dd>{{ $order->courier_name }}</dd>
                        <dt>Tracking</dt><dd><a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener">{{ $order->awb_code }} ↗</a></dd>
                    @endif
                    @if ($order->pickup_scheduled_at)<dt>Pickup booked</dt><dd>{{ $order->pickup_scheduled_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</dd>@endif
                </dl>
                <div class="actions" style="margin-top:12px; flex-wrap:wrap">
                    @if (! $order->awb_code)
                        <form class="inline" method="POST" action="{{ route('admin.orders.shipment.courier', $order) }}">
                            @csrf
                            <label class="check small"><input type="hidden" name="notify_customer" value="0"><input type="checkbox" name="notify_customer" value="1" checked> Email the tracking number</label>
                            <button class="btn" type="submit">Assign courier</button>
                        </form>
                    @else
                        @unless ($order->pickup_scheduled_at)
                            <form class="inline" method="POST" action="{{ route('admin.orders.shipment.pickup', $order) }}">@csrf<button class="btn" type="submit">Schedule pickup</button></form>
                        @endunless
                        <form class="inline" method="POST" action="{{ route('admin.orders.shipment.label', $order) }}" target="_blank">@csrf<button class="btn ghost" type="submit">Print label</button></form>
                        <form class="inline" method="POST" action="{{ route('admin.orders.shipment.track', $order) }}">@csrf<button class="btn ghost" type="submit">Refresh tracking</button></form>
                    @endif
                    <form class="inline" method="POST" action="{{ route('admin.orders.shipment.destroy', $order) }}" onsubmit="return confirm('Cancel {{ $order->reference }} in Shiprocket?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn danger small" type="submit">Cancel in Shiprocket</button>
                    </form>
                </div>
            @endif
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
