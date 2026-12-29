@extends('account.layout')

@section('title', 'Forgot Password')
@section('heading', 'Forgot Password')
@section('plain', true)

@section('content')
    <form class="acc-panel" method="POST" action="{{ route('password.email') }}">
        @csrf
        @formguard
        <h2>Reset your password</h2>
        <p class="note">Enter the email address of your account and we will send you a link to choose a new password.</p>
        <div class="field"><label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"></div>
        <button class="gold wide" type="submit">Email Me a Link</button>
        <p class="switch"><a href="{{ route('login') }}">‹ Back to sign in</a></p>
    </form>
@endsection
