@extends('account.layout')

@section('title', 'Choose a New Password')
@section('heading', 'Choose a New Password')
@section('plain', true)

@section('content')
    <form class="acc-panel" method="POST" action="{{ route('password.store') }}">
        @csrf
        @formguard
        <input type="hidden" name="token" value="{{ $token }}">
        <h2>Choose a new password</h2>
        <div class="field"><label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"></div>
        <div class="field"><label for="password">New password</label>
            <input id="password" name="password" type="password" required minlength="8" autofocus autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">Repeat new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
        <p class="note">At least 8 characters.</p>
        <button class="gold wide" type="submit">Save Password</button>
    </form>
@endsection
