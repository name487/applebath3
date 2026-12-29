@extends('account.layout')

@section('title', 'Sign In')
@section('heading', 'Sign In')
@section('plain', true)

@section('content')
    <form class="acc-panel" method="POST" action="{{ route('login.store') }}">
        @csrf
        @formguard
        <h2>Welcome back</h2>
        <p class="note">Sign in to see your orders and check out faster.</p>
        <div class="field"><label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"></div>
        <div class="field"><label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <div class="acc-split">
            <label class="check"><input type="checkbox" name="remember" value="1"> <span>Keep me signed in</span></label>
            <a href="{{ route('password.request') }}">Forgot your password?</a>
        </div>
        <button class="gold wide" type="submit">Sign In</button>
        <p class="switch">New to AVIVO? <a href="{{ route('register') }}">Create an account</a></p>
    </form>
@endsection
