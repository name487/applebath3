@extends('admin.layout')

@section('title', 'Returns & cancellations')

@section('content')
    <div class="top">
        <h1>Returns &amp; cancellations</h1>
    </div>
    <p class="muted">Requests customers sent from their account: cancel an order, return it for a refund, replace it, or another issue. Open an order to answer.</p>

    <form class="filters" method="GET" action="{{ route('admin.requests.index') }}">
        <select name="status" aria-label="Status">
            <option value="">All requests</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filter</button>
    </form>

    <div class="card">
        @if ($requests->isEmpty())
            <p class="muted">No requests{{ request()->filled('status') ? ' with this status' : ' yet' }}.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Order</th><th>Customer</th><th>Request</th><th>Reason</th><th>Status</th><th>Sent</th></tr></thead>
                    <tbody>
                        @foreach ($requests as $serviceRequest)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $serviceRequest->order) }}#requests">{{ $serviceRequest->order->reference }}</a></td>
                                <td>{{ $serviceRequest->order->name }}<div class="small muted">{{ $serviceRequest->order->phone }}</div></td>
                                <td>{{ $serviceRequest->type->label() }}</td>
                                <td class="small">{{ $serviceRequest->reason }}</td>
                                <td>@include('admin.requests.status', ['status' => $serviceRequest->status])</td>
                                <td class="small">{{ $serviceRequest->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $requests->links() }}
        @endif
    </div>
@endsection
