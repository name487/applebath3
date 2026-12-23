{{-- The order's cancel, return and replacement requests, with a form to answer each open one. --}}
<section class="card" id="requests">
    <h2>Returns &amp; cancellations</h2>
    @foreach ($order->serviceRequests as $serviceRequest)
        <div class="request">
            <div class="actions" style="justify-content:space-between">
                <b>{{ $serviceRequest->type->label() }}: {{ $serviceRequest->reason }}</b>
                @include('admin.requests.status', ['status' => $serviceRequest->status])
            </div>
            <div class="small muted">Sent {{ $serviceRequest->created_at->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}
                @if ($serviceRequest->resolved_at) · answered {{ $serviceRequest->resolved_at->timezone(config('shop.timezone'))->format('j M Y') }}@endif</div>
            @if (filled($serviceRequest->details))<p>{{ $serviceRequest->details }}</p>@endif
            @if ($serviceRequest->photoPaths())
                <div class="actions">
                    @foreach ($serviceRequest->photoPaths() as $index => $path)
                        <a href="{{ route('admin.requests.photo', [$serviceRequest, $index]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.requests.photo', [$serviceRequest, $index]) }}" alt="Photo {{ $index + 1 }}" style="width:90px;height:70px;object-fit:cover;border-radius:6px;border:1px solid var(--line)"></a>
                    @endforeach
                </div>
            @endif
            @if ($serviceRequest->refund_amount)
                <p><b>Refunded:</b> {{ \App\Support\Money::format($serviceRequest->refund_amount) }}{{ $serviceRequest->razorpay_refund_id ? ' through Razorpay ('.$serviceRequest->razorpay_refund_id.')' : ' (paid outside the website)' }}</p>
            @endif
            @if (filled($serviceRequest->reply) && ! $serviceRequest->status->isOpen())<p class="small"><b>Our reply:</b> {{ $serviceRequest->reply }}</p>@endif

            @if ($serviceRequest->status->isOpen())
                <form method="POST" action="{{ route('admin.requests.update', $serviceRequest) }}" style="margin-top:10px">
                    @csrf
                    @method('PUT')
                    <div class="row2">
                        <div class="field">
                            <label for="request-status-{{ $serviceRequest->id }}">Answer</label>
                            <select id="request-status-{{ $serviceRequest->id }}" name="status">
                                @if ($serviceRequest->status->value === 'pending')<option value="pending">Keep waiting</option>@endif
                                <option value="approved" @selected($serviceRequest->status->value === 'approved')>Approve{{ $serviceRequest->type->value === 'cancel' ? ' (cancels the order)' : '' }}</option>
                                <option value="completed">Completed (refund paid or replacement delivered)</option>
                                <option value="rejected">Not approved</option>
                            </select>
                        </div>
                        @if ($order->total > 0 && ! $serviceRequest->refund_amount && in_array($serviceRequest->type->value, ['cancel', 'return', 'other'], true) && $order->payment_status->value !== 'unpaid')
                            <div class="field">
                                <label for="refund-{{ $serviceRequest->id }}">Refund (₹) <span class="hint">optional</span></label>
                                <input id="refund-{{ $serviceRequest->id }}" name="refund_amount" type="number" min="1" max="{{ $order->total }}" placeholder="{{ $order->total }}">
                                @if ($order->razorpay_payment_id && $order->payment_status->value === 'paid')
                                    <label class="check small"><input type="checkbox" name="refund_via_razorpay" value="1" checked> Send the refund through Razorpay now</label>
                                @else
                                    <div class="hint">Pay it by bank transfer or UPI, then record the amount here.</div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="field">
                        <label for="reply-{{ $serviceRequest->id }}">Message to the customer</label>
                        <textarea id="reply-{{ $serviceRequest->id }}" name="reply" rows="2" maxlength="2000" placeholder="For example: our team will collect the bathtub on Monday.">{{ old('reply', $serviceRequest->reply) }}</textarea>
                    </div>
                    <label class="check" style="margin-bottom:10px"><input type="hidden" name="notify_customer" value="0"><input type="checkbox" name="notify_customer" value="1" checked> Email the customer</label>
                    <button class="btn" type="submit">Save answer</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
