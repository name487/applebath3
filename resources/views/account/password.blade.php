@extends('account.layout')

@section('title', 'Change Password')
@section('heading', 'Change Password')

@section('content')
    <form class="acc-panel narrow" method="POST" action="{{ route('account.password.update') }}">
        @csrf
        @method('PUT')
        <h2>Change your password</h2>
        <div class="field"><label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="field"><label for="password">New password</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">Repeat new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
        <p class="note">At least 8 characters. Devices where you chose "Keep me signed in" will need to sign in again.</p>
        <button class="gold" type="submit">Change Password</button>
        <p class="note">Forgot your current password? Sign out and use <b>Forgot your password?</b> on the sign-in page.</p>
    </form>
@endsection
