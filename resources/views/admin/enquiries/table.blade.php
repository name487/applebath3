@if ($enquiries->isEmpty())
    <p class="muted">No enquiries yet.</p>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>From</th>
                    <th>Form</th>
                    @unless ($compact ?? false)
                        <th>City</th>
                        <th>Message</th>
                    @endunless
                    <th>Status</th>
                    <th>Received</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($enquiries as $enquiry)
                    <tr>
                        <td><a href="{{ route('admin.enquiries.show', $enquiry) }}">{{ $enquiry->name }}</a><div class="small muted">{{ $enquiry->phone }}</div></td>
                        <td>{{ $enquiry->subject }}</td>
                        @unless ($compact ?? false)
                            <td>{{ $enquiry->city }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($enquiry->fields['Message'] ?? $enquiry->fields['Remark'] ?? $enquiry->fields['Enquiry'] ?? '', 90) }}</td>
                        @endunless
                        <td><span class="badge {{ $enquiry->status->value }}">{{ $enquiry->status->label() }}</span></td>
                        <td class="small when">{{ $enquiry->created_at->timezone(config('shop.timezone'))->format(($compact ?? false) ? 'j M' : 'j M Y, g:i a') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
