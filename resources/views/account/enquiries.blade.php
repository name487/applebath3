@extends('account.layout')

@section('title', 'My Enquiries')
@section('heading', 'My Enquiries')

@section('content')
    <section class="acc-panel">
        @if ($enquiries->isEmpty())
            <p class="note">You have not sent us a message yet. Messages you send from the website's forms while signed in appear here.</p>
            <a class="btn" href="{{ route('contact') }}">Contact Us</a>
        @else
            <ul class="enquiries">
                @foreach ($enquiries as $enquiry)
                    <li>
                        <div class="panel-head">
                            <b>{{ $enquiry->subject }}</b>
                            @include('account.partials.status', ['status' => $enquiry->status])
                        </div>
                        <small class="note">Sent {{ $enquiry->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</small>
                        <dl class="facts">
                            @foreach ($enquiry->fields as $label => $value)
                                @continue(in_array($label, ['Name', 'Phone', 'Mobile', 'Email'], true))
                                <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                            @endforeach
                        </dl>
                    </li>
                @endforeach
            </ul>
            {{ $enquiries->links() }}
        @endif
    </section>
@endsection
