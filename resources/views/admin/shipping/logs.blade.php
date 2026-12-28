@extends('admin.layout')

@section('title', 'Shiprocket API log')

@section('content')
    <div class="top">
        <h1>Shipping</h1>
    </div>
    @include('admin.shipping.tabs')

    <section class="card">
        <div class="card-head">
            <h2>API log{{ $order ? ' for '.$order->reference : '' }}</h2>
            <form class="filters" method="GET" action="{{ route('admin.shipping.logs') }}">
                <input name="order" value="{{ request('order') }}" placeholder="Order, e.g. ABT-20261224-XKA2">
                <label class="check small"><input type="checkbox" name="errors" value="1" @checked(request('errors'))> Errors only</label>
                <button class="btn ghost small" type="submit">Filter</button>
            </form>
        </div>
        <p class="hint" style="margin:-6px 0 14px">Every call to Shiprocket (out) and every tracking update from it (in), kept for 90 days. The API password is never written here.</p>
        @if ($logs->isEmpty())
            <p class="muted">Nothing logged yet.</p>
        @else
            <div class="table-wrap">
                <table class="log-table">
                    <thead><tr><th>When</th><th></th><th>Call</th><th>Order</th><th class="num">Result</th><th class="num">Time</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="small when">{{ $log->created_at->timezone(config('shop.timezone'))->format('j M, g:i:s a') }}</td>
                                <td><span class="badge {{ $log->direction === 'in' ? 'new' : 'quoted' }}">{{ $log->direction === 'in' ? 'In' : 'Out' }}</span></td>
                                <td>
                                    <details>
                                        <summary><code>{{ $log->method }} {{ $log->endpoint }}</code></summary>
                                        <div class="log-body">
                                            <b>Sent</b>
                                            <pre>{{ json_encode($log->request, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                            <b>Answer</b>
                                            <pre>{{ ($decoded = json_decode((string) $log->response, true)) !== null ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $log->response }}</pre>
                                        </div>
                                    </details>
                                </td>
                                <td>@if ($log->order)<a href="{{ route('admin.orders.show', $log->order) }}">{{ $log->order->reference }}</a>@else<span class="muted">—</span>@endif</td>
                                <td class="num"><span class="badge {{ $log->succeeded() ? 'confirmed' : 'cancelled' }}">{{ $log->status ?? 'No answer' }}</span></td>
                                <td class="num small">{{ $log->duration_ms !== null ? $log->duration_ms.' ms' : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination', ['paginator' => $logs])
        @endif
    </section>
@endsection
