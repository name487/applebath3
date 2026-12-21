@extends('admin.layout')

@section('title', 'Orders')

@section('content')
    <div class="top">
        <h1>Orders</h1>
        <a class="btn ghost" href="{{ route('admin.orders.export', request()->only('q', 'status')) }}">Download CSV</a>
    </div>

    <form class="filters" method="GET" action="{{ route('admin.orders.index') }}" role="search">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Reference, name, phone, email or city" aria-label="Search orders">
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'status']))
            <a class="btn ghost" href="{{ route('admin.orders.index') }}">Clear</a>
        @endif
    </form>

    <div class="card">
        @include('admin.orders.table', ['orders' => $orders])
        {{ $orders->links() }}
    </div>
@endsection
