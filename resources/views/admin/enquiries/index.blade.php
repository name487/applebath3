@extends('admin.layout')

@section('title', 'Enquiries')

@section('content')
    <div class="top">
        <h1>Enquiries</h1>
        <a class="btn ghost" href="{{ route('admin.enquiries.export', request()->only('q', 'status', 'subject')) }}">Download CSV</a>
    </div>

    <form class="filters" method="GET" action="{{ route('admin.enquiries.index') }}" role="search">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, phone, email or city" aria-label="Search enquiries">
        <select name="subject" aria-label="Form">
            <option value="">All forms</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject }}" @selected(request('subject') === $subject)>{{ $subject }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'status', 'subject']))
            <a class="btn ghost" href="{{ route('admin.enquiries.index') }}">Clear</a>
        @endif
    </form>

    <div class="card">
        @include('admin.enquiries.table', ['enquiries' => $enquiries])
        {{ $enquiries->links() }}
    </div>
@endsection
