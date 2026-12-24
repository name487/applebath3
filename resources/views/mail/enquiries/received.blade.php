@extends('mail.layout')

@section('preheader', "{$enquiry->name}, {$enquiry->phone}")
@section('eyebrow', 'New enquiry')
@section('title', $enquiry->subject)

@section('content')
    <p style="margin:0;">Received on {{ $enquiry->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}{{ $enquiry->page ? ' from '.$enquiry->page : '' }}.
        @if ($enquiry->email) Reply to this email to answer the customer. @endif
    </p>

    @include('mail.partials.facts', ['rows' => $enquiry->fields])

    @include('mail.partials.button', ['url' => route('admin.enquiries.show', $enquiry), 'label' => 'Open in the admin panel'])
@endsection
