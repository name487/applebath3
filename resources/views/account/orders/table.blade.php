{{-- The customer's orders, as a table that turns into cards on phones. --}}
<div class="table-wrap">
    <table class="list">
        <thead>
            <tr><th>Order</th><th>Date</th><th>Products</th><th class="num">Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td data-label="Order"><a href="{{ route('account.orders.show', $order->reference) }}"><b>{{ $order->reference }}</b></a></td>
                    <td data-label="Date">{{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y') }}</td>
                    <td data-label="Products">{{ collect($order->items)->map(fn ($item) => $item['name'].' × '.$item['qty'])->join(', ') }}</td>
                    <td data-label="Total" class="num">{{ \App\Support\Money::format($order->total ?: null) }}</td>
                    <td data-label="Status">@include('account.partials.status', ['status' => $order->status])</td>
                    <td><a class="btn ghost small" href="{{ route('account.orders.show', $order->reference) }}">View</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
