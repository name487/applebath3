@extends('account.layout')

@section('title', 'Confirm Your Email')
@section('heading', 'Confirm Your Email')
@section('plain', true)

@section('content')
    <div class="acc-panel">
        <h2>Check your inbox</h2>
        <p>We sent a link to <b>{{ auth('customer')->user()->email }}</b>. Open it to confirm your email address.
            Orders you placed before creating your account then appear in your account.</p>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="gold wide" type="submit">Send the Link Again</button>
        </form>
        <p class="switch"><a href="{{ route('account.dashboard') }}">Go to my account</a></p>
    </div>
@endsection
