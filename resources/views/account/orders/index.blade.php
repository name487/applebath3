@extends('account.layout')

@section('title', 'My Orders')
@section('heading', 'My Orders')

@section('content')
    <section class="acc-panel">
        @if ($orders->isEmpty())
            <p class="note">You have no orders yet. Orders you place while signed in appear here.</p>
            <a class="btn" href="{{ route('products') }}">Browse Products</a>
        @else
            @include('account.orders.table')
            {{ $orders->links() }}
        @endif
    </section>
@endsection
