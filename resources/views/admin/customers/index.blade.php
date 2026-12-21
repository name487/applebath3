@extends('admin.layout')

@section('title', 'Customers')

@section('content')
    <div class="top">
        <h1>Customers</h1>
    </div>
    <p class="muted">Shoppers who created an account on the website. They sign in at <a href="{{ route('login') }}" target="_blank" rel="noopener">{{ route('login') }}</a> and cannot open the admin panel.</p>

    <form class="filters" method="GET" action="{{ route('admin.customers.index') }}" role="search">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, city or company" aria-label="Search customers">
        <button class="btn" type="submit">Search</button>
        @if (request()->filled('q'))
            <a class="btn ghost" href="{{ route('admin.customers.index') }}">Clear</a>
        @endif
    </form>

    <div class="card">
        @if ($customers->isEmpty())
            <p class="muted">No customer accounts{{ request()->filled('q') ? ' match your search' : ' yet' }}.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th class="num">Orders</th><th class="num">Enquiries</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>@if ($customer->company)<div class="small muted">{{ $customer->company }}</div>@endif</td>
                                <td>{{ $customer->email }} @unless ($customer->hasVerifiedEmail())<span class="badge new" title="Has not confirmed the email address">Unconfirmed</span>@endunless</td>
                                <td>{{ $customer->phone }}</td>
                                <td>{{ $customer->city }}</td>
                                <td class="num">{{ $customer->orders_count }}</td>
                                <td class="num">{{ $customer->enquiries_count }}</td>
                                <td class="small">{{ $customer->created_at->timezone(config('shop.timezone'))->format('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $customers->links() }}
        @endif
    </div>
@endsection
