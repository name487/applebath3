@php
    $cell = fn (mixed $value): string => str_replace(['|', "\r", "\n"], ['\|', '', '<br>'], e((string) $value));
@endphp
<x-mail::message>
# {{ $enquiry->subject }}

Received on {{ $enquiry->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}{{ $enquiry->page ? ' from '.$enquiry->page : '' }}.
@if ($enquiry->email)
Reply to this email to answer the customer.
@endif

<x-mail::table>
| | |
| :-- | :-- |
@foreach ($enquiry->fields as $label => $value)
| {!! $cell($label) !!} | {!! $cell($value) !!} |
@endforeach
</x-mail::table>
</x-mail::message>
