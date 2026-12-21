@extends('admin.layout')

@section('title', $coupon->exists ? "Edit {$coupon->code}" : 'Add coupon')

@section('content')
    <div class="top">
        <h1>{{ $coupon->exists ? "Coupon {$coupon->code}" : 'Add coupon' }}</h1>
        <a class="btn ghost" href="{{ route('admin.coupons.index') }}">‹ All coupons</a>
    </div>

    <form class="card" method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif
        <div class="row2">
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $coupon->code) }}" required maxlength="30" style="text-transform:uppercase">
                <div class="hint">What customers type at checkout, e.g. WELCOME5.</div>
            </div>
            <div class="field">
                <label for="type">Discount type</label>
                <select id="type" name="type">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $coupon->type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="amount">Discount</label>
                <input id="amount" name="amount" type="number" min="1" value="{{ old('amount', $coupon->amount) }}" required>
                <div class="hint">Percent (1 to 100) or rupees, depending on the type.</div>
            </div>
            <div class="field">
                <label for="min_subtotal">Minimum order in rupees</label>
                <input id="min_subtotal" name="min_subtotal" type="number" min="0" value="{{ old('min_subtotal', $coupon->min_subtotal) }}" required>
                <div class="hint">0 for no minimum. Coupons only apply when every product in the cart has a price.</div>
            </div>
        </div>
        <div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))> Customers can use this code</label></div>
        <div class="actions">
            <button class="btn" type="submit">{{ $coupon->exists ? 'Save coupon' : 'Add coupon' }}</button>
            <a class="btn ghost" href="{{ route('admin.coupons.index') }}">Cancel</a>
        </div>
    </form>

    @if ($coupon->exists)
        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="card" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
            @csrf
            @method('DELETE')
            <button class="btn danger" type="submit">Delete coupon</button>
        </form>
    @endif
@endsection
