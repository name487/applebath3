@extends('admin.layout')

@section('title', 'My account')

@section('content')
    <div class="top">
        <h1>My account</h1>
    </div>

    <form class="card" method="POST" action="{{ route('admin.account.update') }}">
        @csrf
        @method('PUT')
        <div class="row2">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
                <div class="hint">Leave empty to keep your current password.</div>
            </div>
            <div class="field">
                <label for="password_confirmation">New password again</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
        </div>
        <div class="field" style="max-width:360px">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            <div class="hint">Needed to save any change.</div>
        </div>
        <button class="btn" type="submit">Save</button>
    </form>
@endsection
