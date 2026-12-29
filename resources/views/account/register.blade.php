@extends('account.layout')

@section('title', 'Create Account')
@section('heading', 'Create Account')
@section('plain', true)

@section('content')
    <form class="acc-panel" method="POST" action="{{ route('register.store') }}">
        @csrf
        @formguard
        <h2>Create your account</h2>
        <p class="note">Follow your orders, keep your delivery details for checkout and see your enquiries in one place.</p>
        <div class="field"><label for="name">Full name <b>*</b></label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus maxlength="80" autocomplete="name"></div>
        <div class="field"><label for="email">Email address <b>*</b></label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="100" autocomplete="email"></div>
        <div class="field"><label for="phone">Phone <b>*</b></label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" pattern="\+?[0-9 \-]{10,16}" title="Enter a valid phone number"></div>
        <div class="row2">
            <div class="field"><label for="password">Password <b>*</b></label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">Repeat password <b>*</b></label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
        </div>
        <p class="note">At least 8 characters.</p>
        <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
            <span>I agree to the <a href="{{ route('terms-and-conditions') }}" target="_blank">terms and conditions</a> and
                <a href="{{ route('privacy-policy') }}" target="_blank">privacy policy</a> <b>*</b></span></label>
        <button class="gold wide" type="submit">Create Account</button>
        <p class="switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </form>
@endsection
