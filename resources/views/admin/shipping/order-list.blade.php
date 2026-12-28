{{-- A short list of shipped orders. Expects $list and $empty. --}}
@if ($list->isEmpty())
    <p class="muted">{{ $empty }}</p>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Courier</th><th>Status</th><th>Expected</th></tr></thead>
            <tbody>
                @foreach ($list as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a><div class="small muted">{{ $order->name }}, {{ $order->city }}</div></td>
                        <td class="small">{{ $order->courier_name ?: '—' }}@if ($order->awb_code)<div class="muted">{{ $order->awb_code }}</div>@endif</td>
                        <td class="small">{{ $order->shipping_status ?: '—' }}</td>
                        <td class="small">{{ $order->estimated_delivery ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
