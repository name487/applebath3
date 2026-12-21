{{-- A coloured label for an order or enquiry status, worded for the customer. --}}
<span class="status {{ $status->value }}">{{ $status->customerLabel() }}</span>
