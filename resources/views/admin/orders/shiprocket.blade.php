{{-- The Shiprocket card on an order: rates, courier, pickup, documents, tracking, address and returns. --}}
@php
    $tz = config('shop.timezone');
    $blocked = $order->awaitsOnlinePayment() || $order->status === \App\Enums\OrderStatus::Cancelled;
    $isRto = \Illuminate\Support\Str::contains((string) $order->shipping_status, ['RTO', 'Return to origin'], true);
    $canReturn = $order->awb_code && ($order->status === \App\Enums\OrderStatus::Delivered || $order->openServiceRequest());
@endphp
<section class="card shiprocket-card">
    <div class="card-head">
        <h2>Delivery (Shiprocket)</h2>
        @if ($logCount)<a href="{{ route('admin.shipping.logs', ['order' => $order->reference]) }}">API log ({{ $logCount }})</a>@endif
    </div>
    @error('shiprocket', 'shiprocket')<div class="errors" role="alert">{{ $message }}</div>@enderror

    @if (! $shiprocketOn)
        <p class="small muted">Shiprocket is turned off under <a href="{{ route('admin.shipping.settings') }}">Shipping, Settings</a>.</p>
    @elseif (! $shiprocketReady)
        <p class="small muted">Shiprocket is not set up. Add the API user under <a href="{{ route('admin.shipping.settings') }}">Shipping, Settings</a>.</p>
    @endif

    <dl class="facts">
        <dt>Deliver to</dt>
        <dd>{{ $delivery['name'] }}, {{ $delivery['phone'] }}<br>{{ $delivery['address'] }}, {{ $delivery['city'] }}, {{ $delivery['state'] }} {{ $delivery['pin'] }}
            @if ($order->delivery_address)<span class="badge new">Changed</span>@endif</dd>
        <dt>Payment</dt><dd>{{ \App\Support\Shiprocket::isPrepaid($order) ? 'Prepaid' : 'COD: the courier collects '.\App\Support\Money::format($order->total) }}</dd>
        @if ($order->shiprocket_order_id)
            <dt>Shiprocket order</dt><dd>{{ $order->shiprocket_order_id }} (shipment {{ $order->shiprocket_shipment_id }})</dd>
            <dt>Status</dt><dd>{{ $order->shipping_status ?: '—' }} @if ($isRto)<span class="badge cancelled">RTO</span>@endif</dd>
            @if ($order->awb_code)
                <dt>Courier</dt><dd>{{ $order->courier_name }}@if ($order->courier_id) <span class="muted small">(ID {{ $order->courier_id }})</span>@endif</dd>
                <dt>AWB</dt><dd><a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener">{{ $order->awb_code }} ↗</a></dd>
                @if ($order->shipping_charge !== null)<dt>Shipping charge</dt><dd>{{ \App\Support\Money::format((int) round($order->shipping_charge)) }}</dd>@endif
            @endif
            @if ($order->pickup_scheduled_at)<dt>Pickup</dt><dd>{{ $order->pickup_scheduled_at->timezone($tz)->format('D j M Y') }}</dd>@endif
            @if ($order->estimated_delivery)<dt>Expected delivery</dt><dd>{{ $order->estimated_delivery }}</dd>@endif
        @endif
    </dl>

    @if ($shiprocketReady)
        @if (! $order->shiprocket_order_id)
            <p class="small muted" style="margin-top:12px">Check the packed size, then create the order in Shiprocket (pickup address "{{ $pickupLocation }}").</p>
            <form method="POST" action="{{ route('admin.orders.shipment.store', $order) }}">
                @csrf
                <div class="row2">
                    <div class="field"><label for="weight">Weight (kg)</label><input id="weight" name="weight" type="number" step="0.1" min="0.1" value="{{ old('weight', $package['weight']) }}" required></div>
                    <div class="field"><label for="length">Length (cm)</label><input id="length" name="length" type="number" min="1" value="{{ old('length', $package['length']) }}" required></div>
                    <div class="field"><label for="breadth">Breadth (cm)</label><input id="breadth" name="breadth" type="number" min="1" value="{{ old('breadth', $package['breadth']) }}" required></div>
                    <div class="field"><label for="height">Height (cm)</label><input id="height" name="height" type="number" min="1" value="{{ old('height', $package['height']) }}" required></div>
                </div>
                <div class="ship-actions">
                    <button class="btn" type="submit" @disabled($blocked)>Create Shiprocket order</button>
                    <button class="btn ghost" type="submit" formaction="{{ route('admin.orders.shipment.rates', $order) }}">Check couriers and rates</button>
                </div>
            </form>
        @endif

        @if ($rates && ! $order->awb_code)
            <div class="table-wrap" style="margin-top:14px">
                <table class="rates">
                    <thead><tr><th>Courier</th><th class="num">Rate</th><th>Delivery</th><th class="num">Rating</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($rates['couriers'] as $courier)
                            <tr @class(['best' => $courier['id'] === $rates['recommended']])>
                                <td>{{ $courier['name'] }}@if ($courier['id'] === $rates['recommended']) <span class="badge confirmed">Recommended</span>@endif
                                    @unless ($courier['cod'] || \App\Support\Shiprocket::isPrepaid($order))<div class="small muted">No COD</div>@endunless</td>
                                <td class="num">{{ \App\Support\Money::format((int) round($courier['rate'])) }}</td>
                                <td class="small">{{ $courier['days'] ? $courier['days'].' days' : '' }}@if ($courier['etd'])<div class="muted">by {{ $courier['etd'] }}</div>@endif</td>
                                <td class="num small">{{ $courier['rating'] !== null ? number_format($courier['rating'], 1) : '—' }}</td>
                                <td class="num">
                                    @if ($order->shiprocket_shipment_id)
                                        <form method="POST" action="{{ route('admin.orders.shipment.courier', $order) }}">
                                            @csrf
                                            <input type="hidden" name="courier_id" value="{{ $courier['id'] }}">
                                            <input type="hidden" name="rate" value="{{ $courier['rate'] }}">
                                            <input type="hidden" name="notify_customer" value="1">
                                            <button class="btn small" type="submit" title="Assign this courier and email the tracking number">Choose</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($order->shiprocket_shipment_id)<p class="hint">Create the Shiprocket order first, then choose a courier.</p>@endunless
        @endif

        @if ($order->shiprocket_order_id)
            <div class="ship-actions">
                @if (! $order->awb_code)
                    <form method="POST" action="{{ route('admin.orders.shipment.rates', $order) }}">@csrf<button class="btn ghost" type="submit">Compare couriers and rates</button></form>
                    <form class="inline" method="POST" action="{{ route('admin.orders.shipment.courier', $order) }}">
                        @csrf
                        <label class="check small"><input type="hidden" name="notify_customer" value="0"><input type="checkbox" name="notify_customer" value="1" checked> Email the tracking number</label>
                        <button class="btn" type="submit">Assign recommended courier</button>
                    </form>
                @else
                    @unless ($order->pickup_scheduled_at)
                        <form method="POST" action="{{ route('admin.orders.shipment.pickup', $order) }}">@csrf<button class="btn" type="submit">Schedule pickup</button></form>
                    @endunless
                    <form method="POST" action="{{ route('admin.orders.shipment.label', $order) }}" target="_blank">@csrf<button class="btn ghost" type="submit">Print label</button></form>
                    <form method="POST" action="{{ route('admin.orders.shipment.manifest', $order) }}" target="_blank">@csrf<button class="btn ghost" type="submit">Print manifest</button></form>
                    <form method="POST" action="{{ route('admin.orders.shipment.track', $order) }}">@csrf<button class="btn ghost" type="submit">Refresh tracking</button></form>
                @endif
                <form method="POST" action="{{ route('admin.orders.shipment.invoice', $order) }}" target="_blank">@csrf<button class="btn ghost" type="submit">Shiprocket invoice</button></form>
            </div>
            <div class="ship-actions">
                @if ($order->awb_code)
                    <form method="POST" action="{{ route('admin.orders.shipment.cancel-shipment', $order) }}" onsubmit="return confirm('Cancel AWB {{ $order->awb_code }}? The order stays in Shiprocket for another courier.')">@csrf<button class="btn ghost small" type="submit">Cancel shipment only</button></form>
                @endif
                <form method="POST" action="{{ route('admin.orders.shipment.destroy', $order) }}" onsubmit="return confirm('Cancel {{ $order->reference }} in Shiprocket?')">@csrf @method('DELETE')<button class="btn danger small" type="submit">Cancel order in Shiprocket</button></form>
            </div>
        @endif
    @endif

    @if ($order->tracking_history)
        <details class="ship-sub" open>
            <summary>Tracking history</summary>
            <ul class="history">
                @foreach ($order->tracking_history as $scan)
                    <li>{{ $scan['activity'] }}<span class="muted">{{ $scan['date'] }}@if ($scan['location']) · {{ $scan['location'] }}@endif</span></li>
                @endforeach
            </ul>
        </details>
    @endif

    <details class="ship-sub" @if ($errors->hasAny(['name', 'phone', 'address', 'city', 'state', 'pin'])) open @endif>
        <summary>Change the delivery address</summary>
        @if ($order->awb_code)
            <p class="hint">A courier is assigned. Cancel the shipment first, then change the address.</p>
        @else
            <form method="POST" action="{{ route('admin.orders.shipment.address', $order) }}" style="margin-top:10px">
                @csrf
                @method('PUT')
                <div class="row2">
                    <div class="field"><label for="d-name">Name</label><input id="d-name" name="name" required value="{{ old('name', $delivery['name']) }}"></div>
                    <div class="field"><label for="d-phone">Phone</label><input id="d-phone" name="phone" required value="{{ old('phone', $delivery['phone']) }}"></div>
                </div>
                <div class="field"><label for="d-address">Address</label><input id="d-address" name="address" required value="{{ old('address', $delivery['address']) }}"></div>
                <div class="row2">
                    <div class="field"><label for="d-city">City</label><input id="d-city" name="city" required value="{{ old('city', $delivery['city']) }}"></div>
                    <div class="field"><label for="d-state">State</label><input id="d-state" name="state" required value="{{ old('state', $delivery['state']) }}"></div>
                    <div class="field"><label for="d-pin">PIN code</label><input id="d-pin" name="pin" required value="{{ old('pin', $delivery['pin']) }}"></div>
                </div>
                <button class="btn ghost" type="submit">Save delivery address</button>
                <span class="hint">{{ $order->shiprocket_order_id ? 'Also changed in Shiprocket.' : 'Used when the order is sent to Shiprocket.' }} The bill and invoice keep the billing address.</span>
            </form>
        @endif
    </details>

    @if ($shiprocketReady && ($canReturn || $order->return_shiprocket_order_id))
        <details class="ship-sub" open>
            <summary>Return</summary>
            @if ($order->return_shiprocket_order_id)
                <dl class="facts" style="margin-top:8px">
                    <dt>Return order</dt><dd>{{ $order->return_shiprocket_order_id }} (shipment {{ $order->return_shipment_id }})</dd>
                    <dt>Status</dt><dd>{{ $order->return_status ?: '—' }}</dd>
                    @if ($order->return_awb_code)<dt>Return AWB</dt><dd>{{ $order->return_awb_code }}</dd>@endif
                </dl>
                <div class="ship-actions">
                    @if (! $order->return_awb_code)
                        <form method="POST" action="{{ route('admin.orders.shipment.return.courier', $order) }}">@csrf<button class="btn" type="submit">Book the return pickup</button></form>
                    @else
                        <form method="POST" action="{{ route('admin.orders.shipment.track', $order) }}">@csrf<input type="hidden" name="return" value="1"><button class="btn ghost" type="submit">Refresh return tracking</button></form>
                    @endif
                </div>
            @else
                <p class="hint">The courier collects the product from the customer and brings it to "{{ $pickupLocation }}". For a replacement, send the new product as a new order once the return is on its way.</p>
                <form method="POST" action="{{ route('admin.orders.shipment.return', $order) }}" class="ship-actions">
                    @csrf
                    <input name="reason" maxlength="200" placeholder="Reason, e.g. damaged in transit" value="{{ $order->openServiceRequest()?->reason ?? '' }}" style="flex:1;min-width:220px">
                    <button class="btn" type="submit">Create return in Shiprocket</button>
                </form>
            @endif
        </details>
    @endif
</section>
