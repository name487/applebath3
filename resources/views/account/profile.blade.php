@extends('account.layout')

@section('title', 'My Details')
@section('heading', 'My Details')

@section('content')
    <form class="acc-panel" method="POST" action="{{ route('account.profile.update') }}">
        @csrf
        @method('PUT')
        <h2>Contact details</h2>
        <div class="row2">
            <div class="field"><label for="name">Full name <b>*</b></label>
                <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required maxlength="80" autocomplete="name"></div>
            <div class="field"><label for="phone">Phone <b>*</b></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" required autocomplete="tel" pattern="\+?[0-9 \-]{10,16}" title="Enter a valid phone number"></div>
            <div class="field full"><label for="email">Email address <b>*</b></label>
                <input id="email" name="email" type="email" value="{{ old('email', $customer->email) }}" required maxlength="100" autocomplete="email">
                <p class="note">If you change it, we send a link to the new address to confirm it.</p></div>
            <div class="field"><label for="company">Company name <span>(optional)</span></label>
                <input id="company" name="company" type="text" value="{{ old('company', $customer->company) }}" maxlength="100" autocomplete="organization"></div>
            <div class="field"><label for="gstin">GSTIN <span>(optional)</span></label>
                <input id="gstin" name="gstin" type="text" value="{{ old('gstin', $customer->gstin) }}" maxlength="15" pattern="[0-9A-Za-z]{15}" title="GSTIN has 15 letters and digits"></div>
        </div>

        <h2>Delivery address</h2>
        <p class="note">Used to fill in the checkout form. You can change it for each order.</p>
        <div class="row2">
            <div class="field full"><label for="address">Street address</label>
                <input id="address" name="address" type="text" value="{{ old('address', $customer->address) }}" maxlength="200" autocomplete="street-address"></div>
            <div class="field"><label for="city">Town / City</label>
                <input id="city" name="city" type="text" value="{{ old('city', $customer->city) }}" maxlength="60" autocomplete="address-level2"></div>
            <div class="field"><label for="state">State</label>
                <select id="state" name="state" autocomplete="address-level1">
                    <option value="">Select a state</option>
                    @foreach (config('shop.states') as $state)
                        <option @selected(old('state', $customer->state) === $state)>{{ $state }}</option>
                    @endforeach
                </select></div>
            <div class="field"><label for="pin">PIN / Postal code</label>
                <input id="pin" name="pin" type="text" value="{{ old('pin', $customer->pin) }}" inputmode="numeric" autocomplete="postal-code" pattern="[A-Za-z0-9 \-]{4,10}" title="Enter a valid PIN or postal code"></div>
        </div>
        <button class="gold" type="submit">Save Details</button>
    </form>

    <form class="acc-panel danger-zone" method="POST" action="{{ route('account.profile.destroy') }}"
        onsubmit="return confirm('Delete your account? You will not be able to sign in again. Your orders stay with our team.')">
        @csrf
        @method('DELETE')
        <h2>Delete account</h2>
        <p class="note">Deleting your account removes your saved details and sign-in. Orders you placed stay with our team so we can honour warranties.</p>
        @if ($errors->deleteAccount->any())
            <div class="form-errors" role="alert">{{ $errors->deleteAccount->first() }}</div>
        @endif
        <div class="field"><label for="delete-password">Your password</label>
            <input id="delete-password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn danger" type="submit">Delete My Account</button>
    </form>
@endsection
