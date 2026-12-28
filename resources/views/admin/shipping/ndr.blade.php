@extends('admin.layout')

@section('title', 'Failed deliveries')

@section('content')
    <div class="top">
        <h1>Shipping</h1>
    </div>
    @include('admin.shipping.tabs')

    <section class="card">
        <h2>Failed deliveries (NDR)</h2>
        <p class="hint" style="margin:-6px 0 14px">Parcels the courier tried but could not deliver, for example because nobody was home or the address was wrong. Call the customer, then ask the courier to try again, or to bring the parcel back to the pickup address (RTO). Shiprocket returns parcels by itself if there is no answer in time.</p>
        @if ($error)
            <div class="errors" role="alert">{{ $error }}</div>
        @elseif (! $ready)
            <p class="muted">Shiprocket is not set up yet. Add the API user under <a href="{{ route('admin.shipping.settings') }}">Settings</a>.</p>
        @elseif ($rows === [])
            <p class="muted">No failed deliveries. 🎉</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Parcel</th><th>Customer</th><th>Reason</th><th class="num">Attempts</th><th>What next</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($order = $orders->get($row['awb']))
                            <tr>
                                <td>
                                    @if ($order)<a href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a>@else{{ $row['reference'] ?: '—' }}@endif
                                    <div class="small muted">AWB {{ $row['awb'] }}@if ($row['date']) · {{ $row['date'] }}@endif</div>
                                </td>
                                <td>{{ $row['customer'] ?: ($order?->name ?? '—') }}<div class="small muted">{{ $row['phone'] ?: ($order?->phone ?? '') }}</div></td>
                                <td class="small">{{ $row['reason'] ?: '—' }}@if ($row['status'])<div class="muted">{{ $row['status'] }}</div>@endif</td>
                                <td class="num">{{ $row['attempts'] ?: '—' }}</td>
                                <td>
                                    <form class="ndr-answer" method="POST" action="{{ route('admin.shipping.ndr.answer', $row['awb']) }}">
                                        @csrf
                                        <input name="comments" maxlength="250" placeholder="Note for the courier (optional)">
                                        <button class="btn small" type="submit" name="action" value="re-attempt">Deliver again</button>
                                        <button class="btn ghost small" type="submit" name="action" value="return" onclick="return confirm('Bring AWB {{ $row['awb'] }} back to the pickup address?')">Return to us (RTO)</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
