@if ($orders->isEmpty())
    <p class="muted">No orders yet.</p>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Customer</th>
                    @unless ($compact ?? false)
                        <th>City</th>
                        <th>Products</th>
                    @endunless
                    <th class="num">Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Placed</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a></td>
                        <td>{{ $order->name }}<div class="small muted">{{ $order->phone }}</div></td>
                        @unless ($compact ?? false)
                            <td>{{ $order->city }}</td>
                            <td class="small">{{ collect($order->items)->map(fn ($item) => $item['name'].' × '.$item['qty'])->implode(', ') }}</td>
                        @endunless
                        <td class="num">{{ \App\Support\Money::format($order->total) }}@if (! empty($order->bill['discount']))<div class="small muted">Coupon {{ $order->bill['code'] }}: − {{ \App\Support\Money::format($order->bill['discount']) }}</div>@endif</td>
                        <td class="small">{{ $order->payment_method === \App\Enums\PaymentMethod::Razorpay ? 'Online' : 'COD' }}@if ($order->payment_status === \App\Enums\PaymentStatus::Paid) <span class="badge confirmed">Paid</span>@elseif ($order->awaitsOnlinePayment()) <span class="badge new">Awaiting</span>@endif</td>
                        <td><span class="badge {{ $order->status->value }}">{{ $order->status->label() }}</span></td>
                        <td class="small when">{{ $order->created_at->timezone(config('shop.timezone'))->format(($compact ?? false) ? 'j M' : 'j M Y, g:i a') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
