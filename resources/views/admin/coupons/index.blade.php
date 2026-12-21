@extends('admin.layout')

@section('title', 'Coupons')

@section('content')
    <div class="top">
        <h1>Coupons</h1>
        <a class="btn" href="{{ route('admin.coupons.create') }}">+ Add coupon</a>
    </div>

    <div class="card">
        @if ($coupons->isEmpty())
            <p class="muted">No coupons yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Code</th><th>Discount</th><th class="num">Minimum order</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($coupons as $coupon)
                            <tr>
                                <td><b>{{ $coupon->code }}</b></td>
                                <td>{{ $coupon->type === \App\Enums\CouponType::Percent ? $coupon->amount.'% off' : \App\Support\Money::format($coupon->amount).' off' }}</td>
                                <td class="num">{{ $coupon->min_subtotal ? \App\Support\Money::format($coupon->min_subtotal) : 'None' }}</td>
                                <td>@if ($coupon->is_active)<span class="badge confirmed">Active</span>@else<span class="badge off">Off</span>@endif</td>
                                <td><a class="btn ghost small" href="{{ route('admin.coupons.edit', $coupon) }}">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
