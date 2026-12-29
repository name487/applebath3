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
                    @case(OrderStatus::New)
                        @if ($order->total > 0)
                            We have your order. Our team will call you to confirm it and arrange delivery.
                        @else
                            We have your order request. Our team will send you a written quotation.
                        @endif
                        @break
                    @case(OrderStatus::Quoted) We have sent you a quotation. Reply to it or call us to confirm the order. @break
                    @case(OrderStatus::Confirmed) Your order is confirmed. Our team will call you to arrange delivery and installation. @break
                    @case(OrderStatus::Delivered) Your order was delivered. Thank you for choosing AVIVO. @break
                @endswitch
            </p>
        @endif
    </section>

    <div class="acc-two">
        <section class="acc-panel">
            <h2>Payment</h2>
            <dl class="facts">
                <dt>Method</dt><dd>{{ $order->payment_method === \App\Enums\PaymentMethod::Razorpay ? 'Online (Razorpay)' : 'Cash on delivery' }}</dd>
                <dt>Status</dt><dd>{{ match (true) {
                    $order->payment_status === \App\Enums\PaymentStatus::Refunded => 'Refunded',
                    $order->payment_status === \App\Enums\PaymentStatus::Paid => 'Paid',
                    $order->status === OrderStatus::Cancelled => 'Nothing to pay (order cancelled)',
                    $order->awaitsOnlinePayment() => 'Not paid yet',
                    default => 'Pay on delivery',
                } }}</dd>
                @if ($order->paid_at)<dt>Paid on</dt><dd>{{ $order->paid_at->timezone(config('shop.timezone'))->format('j M Y') }}</dd>@endif
            </dl>
            @if ($order->canBePaidOnline() && $onlinePayment)
                <p class="note">{{ $order->awaitsOnlinePayment() ? 'Your online payment was not completed.' : 'You can also pay now instead of on delivery.' }}</p>
                <button class="gold" type="button" id="payNow" data-start="{{ route('payments.start', $order->reference) }}"
                    data-verify="{{ route('payments.verify', $order->reference) }}">Pay {{ Money::format($order->total) }} now</button>
                <p class="note" id="payNote" role="status"></p>
            @endif
        </section>
        <section class="acc-panel">
            <h2>Delivery</h2>
            @if ($order->awb_code)
                <dl class="facts">
                    <dt>Courier</dt><dd>{{ $order->courier_name }}</dd>
                    <dt>Tracking no.</dt><dd>{{ $order->awb_code }}</dd>
                    @if ($order->shipping_status)<dt>Status</dt><dd>{{ $order->shipping_status }}</dd>@endif
                </dl>
                <a class="btn ghost small" href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener">Track your parcel ↗</a>
            @else
                <p class="note">Your tracking number appears here once a courier has your order.</p>
            @endif
        </section>
    </div>

    <section class="acc-panel">
        <h2>Products</h2>
        <ul class="order-items">
            @php($pictures = $order->itemPictures())
            @foreach ($order->items as $index => $item)
                <li>
                    @if (! empty($pictures[$index]))<img src="{{ asset($pictures[$index]) }}" alt="">@endif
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
                @foreach (\App\Support\Invoice::taxes($order) as $tax)
                    <dt>{{ ! empty($order->bill['included']) ? 'Includes ' : '' }}{{ $tax['label'] }}</dt><dd>{{ $tax['amount'] ? Money::format($tax['amount']) : '₹0' }}</dd>
                @endforeach
                <dt class="grand">Total</dt><dd class="grand">{{ Money::format($order->bill['total']) }}</dd>
            </dl>
            @if ($order->status !== OrderStatus::Cancelled)
                <p class="note">Our team will call you to arrange delivery and installation.</p>
            @endif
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

    <section class="acc-panel" id="help">
        <h2>Need help with this order?</h2>
        @if ($order->serviceRequests->isNotEmpty())
            <ul class="requests">
                @foreach ($order->serviceRequests as $serviceRequest)
                    <li>
                        <div class="panel-head">
                            <b>{{ $serviceRequest->type->label() }}</b>
                            <span class="status {{ in_array($serviceRequest->status->value, ['approved', 'completed'], true) ? 'confirmed' : ($serviceRequest->status->value === 'rejected' ? 'cancelled' : 'new') }}">{{ $serviceRequest->status->label() }}</span>
                        </div>
                        <small class="note">Sent {{ $serviceRequest->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }} · {{ $serviceRequest->reason }}</small>
                        @if (filled($serviceRequest->details))<p>{{ $serviceRequest->details }}</p>@endif
                        @if ($serviceRequest->refund_amount)
                            <p><b>Refund:</b> {{ Money::format($serviceRequest->refund_amount) }}{{ $serviceRequest->razorpay_refund_id ? ' sent to your original payment method' : '' }}</p>
                        @endif
                        @if (filled($serviceRequest->reply))<p class="reply"><b>Our team:</b> {{ $serviceRequest->reply }}</p>@endif
                        @if ($serviceRequest->status === \App\Enums\ServiceRequestStatus::Pending)
                            <form method="POST" action="{{ route('account.orders.requests.destroy', [$order->reference, $serviceRequest]) }}" onsubmit="return confirm('Withdraw this request?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn ghost small" type="submit">Withdraw request</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($errors->service->any())
            <div class="form-errors" role="alert">{{ $errors->service->first() }}</div>
        @endif

        @php($allowed = $order->allowedServiceRequests())
        @if ($allowed)
            <form class="request-form" method="POST" action="{{ route('account.orders.requests.store', $order->reference) }}" enctype="multipart/form-data">
                @csrf
        @formguard
                <p class="note">
                    @if ($order->returnDeadline() && $order->returnDeadline()->isFuture())
                        Returns and replacements can be asked for until {{ $order->returnDeadline()->timezone(config('shop.timezone'))->format('j M Y') }}.
                    @elseif (in_array(\App\Enums\ServiceRequestType::Cancel, $allowed, true))
                        You can cancel until the order is handed to the courier.
                    @endif
                </p>
                <div class="request-types">
                    @foreach ($allowed as $type)
                        <label class="pay-option"><input type="radio" name="type" value="{{ $type->value }}" @checked(old('type', $allowed[0]->value) === $type->value)>
                            <span><b>{{ $type->label() }}</b></span></label>
                    @endforeach
                </div>
                @foreach ($allowed as $type)
                    <div class="field reason" data-type="{{ $type->value }}">
                        <label for="reason-{{ $type->value }}">Reason</label>
                        <select id="reason-{{ $type->value }}" name="reason" required>
                            <option value="">Choose a reason</option>
                            @foreach ($type->reasons() as $reason)
                                <option @selected(old('type') === $type->value && old('reason') === $reason)>{{ $reason }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="field">
                    <label for="details">Tell us more <span>(required for "Other reason")</span></label>
                    <textarea id="details" name="details" rows="3" maxlength="1500" placeholder="What happened, and what would you like us to do?">{{ old('details') }}</textarea>
                </div>
                <div class="field">
                    <label for="photos">Photos <span>(optional, up to 3, for damage or wrong items)</span></label>
                    <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                </div>
                <button class="gold" type="submit">Send Request</button>
            </form>
            <script>
                (function() {
                    var form = document.querySelector('.request-form');
                    function show() {
                        var type = form.querySelector('input[name="type"]:checked').value;
                        form.querySelectorAll('.reason').forEach(function(box) {
                            var on = box.dataset.type === type;
                            box.hidden = !on;
                            box.querySelector('select').disabled = !on;
                        });
                    }
                    form.querySelectorAll('input[name="type"]').forEach(function(r) { r.addEventListener('change', show); });
                    show();
                })();
            </script>
        @elseif (! $order->openServiceRequest())
            <p class="note">
                @if ($order->status === OrderStatus::Cancelled)
                    This order is cancelled.
                @else
                    The time for returns and replacements has passed. For warranty questions, <a href="{{ route('contact') }}">contact us</a>.
                @endif
            </p>
        @endif
    </section>

    @if ($order->canBePaidOnline() && $onlinePayment)
        <script>
            document.getElementById('payNow').addEventListener('click', function() {
                var button = this, note = document.getElementById('payNote');
                button.disabled = true;
                note.textContent = 'Opening payment...';
                APP.post(button.dataset.start, {}, function(status, body) {
                    if (status !== 200 || !body.payment) {
                        button.disabled = false;
                        note.textContent = (body && body.message) || 'Online payment could not be started. Please try again later.';
                        return;
                    }
                    var open = function() {
                        new Razorpay(Object.assign({}, body.payment, {
                            handler: function(response) {
                                note.textContent = 'Confirming your payment...';
                                APP.post(button.dataset.verify, response, function(status, result) {
                                    if (status === 200) location.reload();
                                    else note.textContent = (result && result.message) || 'We could not confirm the payment.';
                                });
                            },
                            modal: { ondismiss: function() { button.disabled = false; note.textContent = 'The payment was not completed.'; } }
                        })).open();
                    };
                    if (window.Razorpay) return open();
                    var tag = document.createElement('script');
                    tag.src = 'https://checkout.razorpay.com/v1/checkout.js';
                    tag.onload = open;
                    tag.onerror = function() { button.disabled = false; note.textContent = 'The payment window could not be opened.'; };
                    document.head.appendChild(tag);
                });
            });
        </script>
    @endif

    <p class="note">Questions about this order? <a href="{{ route('contact') }}">Contact us</a> or email
        <a href="mailto:{{ $site['email'] }}?subject={{ rawurlencode('Order '.$order->reference) }}">{{ $site['email'] }}</a> and mention {{ $order->reference }}.</p>
@endsection
