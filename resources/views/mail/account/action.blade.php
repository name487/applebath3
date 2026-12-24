@extends('mail.layout')

{{-- Account emails: confirm the email address, reset the password. Expects $heading, $intro, $actionText, $actionUrl, $note. --}}
@section('preheader', $intro)
@section('eyebrow', 'Your AVIVO account')
@section('title', $heading)

@section('content')
    <p style="margin:0;">{{ $intro }}</p>
    @include('mail.partials.button', ['url' => $actionUrl, 'label' => $actionText])
    <p style="margin:18px 0 0;font-size:14px;color:#6b7874;">{{ $note }}</p>
    <p style="margin:18px 0 0;font-size:12.5px;color:#9aa6a2;word-break:break-all;">If the button does not work, copy this address into your browser:<br><a href="{{ $actionUrl }}" style="color:#6b7874;">{{ $actionUrl }}</a></p>
@endsection
