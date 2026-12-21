@extends('admin.layout')

@section('title', 'Add staff member')

@section('content')
    <div class="top">
        <h1>Add staff member</h1>
        <a class="btn ghost" href="{{ route('admin.users.index') }}">‹ All staff</a>
    </div>

    <form class="card" method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="row2">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="off">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                <div class="hint">At least 8 characters. Give it to them privately; they can change it under My account.</div>
            </div>
            <div class="field">
                <label for="password_confirmation">Password again</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
        </div>
        <button class="btn" type="submit">Add staff member</button>
    </form>
@endsection
