@extends('admin.layout')

@section('title', $customer->name)

@section('content')
    <div class="top">
        <div>
            <h1>{{ $customer->name }}</h1>
            <div class="muted">Customer since {{ $customer->created_at->timezone(config('shop.timezone'))->format('j M Y') }}</div>
        </div>
        <div class="actions">
            <a class="btn ghost" href="{{ route('admin.customers.index') }}">‹ All customers</a>
        </div>
    </div>

    <section class="card">
        <h2>Details</h2>
        <dl class="facts">
            <dt>Email</dt><dd><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                @if ($customer->hasVerifiedEmail()) <span class="badge confirmed">Confirmed</span>@else <span class="badge new">Not confirmed</span>@endif</dd>
            <dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $customer->phone) }}">{{ $customer->phone }}</a></dd>
            @if ($customer->company)<dt>Company</dt><dd>{{ $customer->company }}</dd>@endif
            @if ($customer->gstin)<dt>GSTIN</dt><dd>{{ $customer->gstin }}</dd>@endif
            <dt>Wishlist</dt><dd>{{ $wishlist->join(', ') ?: '—' }}</dd>
            <dt>Address</dt><dd>{{ collect([$customer->address, $customer->city, trim($customer->state.' '.$customer->pin)])->filter()->join(', ') ?: '—' }}</dd>
        </dl>
    </section>

    <section class="card">
        <h2>Orders</h2>
        @include('admin.orders.table', ['orders' => $orders])
    </section>

    <section class="card">
        <h2>Enquiries</h2>
        @include('admin.enquiries.table', ['enquiries' => $enquiries])
    </section>
@endsection
