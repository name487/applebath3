@extends('admin.layout')

@section('title', "Enquiry from {$enquiry->name}")

@section('content')
    <div class="top">
        <div>
            <h1>{{ $enquiry->subject }} from {{ $enquiry->name }}</h1>
            <div class="muted">Received {{ $enquiry->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}@if ($enquiry->page) on {{ $enquiry->page }}@endif</div>
        </div>
        <div class="actions">
            <span class="badge {{ $enquiry->status->value }}">{{ $enquiry->status->label() }}</span>
            <a class="btn ghost" href="{{ route('admin.enquiries.index') }}">‹ All enquiries</a>
        </div>
    </div>

    <section class="card">
        <h2>Details</h2>
        <dl class="facts">
            <dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $enquiry->phone) }}">{{ $enquiry->phone }}</a></dd>
            @if ($enquiry->email)
                <dt>Email</dt><dd><a href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Re: '.$enquiry->subject) }}">{{ $enquiry->email }}</a></dd>
            @endif
            @foreach ($enquiry->fields as $label => $value)
                @continue(in_array($label, ['Phone', 'Mobile', 'Email'], true))
                <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
            @endforeach
        </dl>
    </section>

    <form class="card" method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}">
        @csrf
        @method('PUT')
        <h2>Follow-up</h2>
        <div class="row2">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $enquiry->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="field">
            <label for="admin_notes">Team notes <span class="hint">(only staff see these)</span></label>
            <textarea id="admin_notes" name="admin_notes" rows="4">{{ old('admin_notes', $enquiry->admin_notes) }}</textarea>
        </div>
        <button class="btn" type="submit">Save</button>
    </form>
@endsection
