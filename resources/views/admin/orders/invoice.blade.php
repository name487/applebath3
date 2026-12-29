{{-- Tax invoice PDF for an order, rendered by dompdf. Keep the CSS simple: dompdf supports tables, not flexbox or grid. --}}
@php
    $rupees = fn (int $amount): string => ($amount === 0 ? '₹0' : \App\Support\Money::format($amount)).'.00';
    $seller = $invoice['seller'];
    $buyer = $invoice['buyer'];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice['number'] }}</title>
    <style>
        @page { margin: 30px 40px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #2b2b2b; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .company { text-align: right; }
        .company h1 { font-size: 17px; margin: 0 0 8px; }
        .rule { border: 0; border-top: 1px solid #d9d9d9; margin: 10px 0 12px; }
        h2.title { font-size: 22px; margin: 0 0 6px; }
        h3 { font-size: 12.5px; margin: 12px 0 5px; }
        .grid td, .grid th { border: 1px solid #cfcfcf; padding: 5px 8px; text-align: left; vertical-align: top; }
        .grid th, .grid .label { background: #f3f3f3; font-weight: bold; }
        .num { text-align: right !important; }
        .center { text-align: center !important; }
        .items { margin-top: 10px; }
        .items td { vertical-align: middle; }
        .small { font-size: 9.5px; color: #666; }
        .thumb { display: block; width: 44px; height: 44px; border: 1px solid #e3e3e3; }
        .grid td .item { width: 100%; border-collapse: collapse; }
        .grid td .item td { border: 0; padding: 0; vertical-align: middle; }
        .grid td .item .item-photo { width: 52px; padding-right: 8px; }
        .totals { width: 52%; margin: 10px 0 0 auto; }
        .totals td { padding: 3px 0; }
        .totals .grand td { font-size: 13px; font-weight: bold; border-top: 1px solid #cfcfcf; padding-top: 7px; }
        .words { margin-top: 8px; font-weight: bold; }
        .footer { margin-top: 14px; text-align: center; }
        .sign { margin-top: 16px; text-align: right; }
    </style>
</head>

<body>
    <table class="head">
        <tr>
            <td style="width:40%">
                @if ($invoice['logo'])<img src="{{ $invoice['logo'] }}" alt="AVIVO" style="height:66px">@endif
            </td>
            <td class="company">
                <h1>{{ $seller['name'] }}</h1>
                @if ($seller['address']){{ $seller['address'] }}<br>@endif
                @if ($seller['gstin'])GSTIN: {{ $seller['gstin'] }}<br>@endif
                @if ($seller['email'])Email: {{ $seller['email'] }}<br>@endif
                @if ($seller['phone'])Phone: {{ $seller['phone'] }}@endif
            </td>
        </tr>
    </table>

    <hr class="rule">

    <h2 class="title">Tax Invoice #{{ $invoice['number'] }}</h2>
    <div><b>Date:</b> {{ $invoice['date'] }} &nbsp;&nbsp; <b>Order:</b> {{ $order->reference }}
        ({{ $order->created_at->timezone(config('shop.timezone'))->format('j M Y') }})</div>

    <h3>Sold By</h3>
    <table class="grid">
        <tr>
            <td class="label" style="width:18%">Seller Name</td>
            <td>{{ $seller['name'] }}</td>
            <td class="label" style="width:12%">GSTIN</td>
            <td style="width:24%">{{ $seller['gstin'] ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Address</td>
            <td colspan="3">{{ $seller['address'] ?: '—' }}@if ($seller['state']) ({{ $seller['state'] }})@endif</td>
        </tr>
    </table>

    <h3>Billing &amp; Shipping</h3>
    <table class="grid">
        <tr>
            <th style="width:64%">Billing Address</th>
            <th>Shipping Address</th>
        </tr>
        <tr>
            <td>
                <b>{{ $buyer['company'] ?: $buyer['name'] }}</b><br>
                @if ($buyer['company']){{ $buyer['name'] }}<br>@endif
                {{ $buyer['address'] }}<br>
                {{ $buyer['city'] }}, {{ $buyer['state'] }} - {{ $buyer['pin'] }}<br>
                Mobile: {{ $buyer['phone'] }}<br>
                Email: {{ $buyer['email'] }}
                @if ($buyer['gstin'])<br>GSTIN: {{ $buyer['gstin'] }}@endif
            </td>
            <td>Same as Billing Address<br><span class="small">Place of supply: {{ $buyer['state'] }}</span></td>
        </tr>
    </table>

    <h3>Order Details</h3>
    <table class="grid">
        <tr>
            <td class="label" style="width:64%">Order Status</td>
            <td>{{ $order->status->customerLabel() }}</td>
        </tr>
        <tr>
            <td class="label">Payment</td>
            <td>{{ $order->payment_method === \App\Enums\PaymentMethod::Razorpay ? 'Online (Razorpay)' : 'Cash on delivery' }},
                {{ $order->payment_status->label() }}@if ($order->razorpay_payment_id && $order->payment_status === \App\Enums\PaymentStatus::Paid)<br><span class="small">{{ $order->razorpay_payment_id }}</span>@endif</td>
        </tr>
    </table>

    <table class="grid items">
        <tr>
            <th style="width:5%" class="center">#</th>
            <th>Product</th>
            <th style="width:11%" class="center">Quantity</th>
            <th style="width:17%" class="num">Price (₹)</th>
            <th style="width:17%" class="num">Total (₹)</th>
        </tr>
        @foreach ($invoice['lines'] as $index => $line)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>
                    {{-- photo and text in their own cells, so the row is always as tall as the photo --}}
                    <table class="item">
                        <tr>
                            @if ($line['image'])<td class="item-photo"><img class="thumb" src="{{ $line['image'] }}" alt=""></td>@endif
                            <td class="item-text">
                                {{ $line['name'] }}@if ($line['options'] !== '')<br><span class="small">{{ $line['options'] }}</span>@endif
                                @if ($line['hsn'] !== '')<br><span class="small">HSN {{ $line['hsn'] }}</span>@endif
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="center">{{ $line['qty'] }}</td>
                <td class="num">{{ $rupees($line['price']) }}</td>
                <td class="num">{{ $rupees($line['amount']) }}</td>
            </tr>
        @endforeach
    </table>

    <table class="totals">
        <tr><td>Subtotal:</td><td class="num">{{ $rupees($invoice['subtotal']) }}</td></tr>
        @if ($invoice['discount'])
            <tr><td>Discount{{ $invoice['code'] ? ' ('.$invoice['code'].')' : '' }}:</td><td class="num">− {{ $rupees($invoice['discount']) }}</td></tr>
        @endif
        <tr><td>Taxable value:</td><td class="num">{{ $rupees($invoice['taxable']) }}</td></tr>
        @foreach ($invoice['taxes'] as $tax)
            <tr><td>{{ $tax['label'] }}{{ $invoice['included'] ? ' (included)' : '' }}:</td><td class="num">{{ $rupees($tax['amount']) }}</td></tr>
        @endforeach
        <tr class="grand"><td>Grand Total:</td><td class="num">{{ $rupees($invoice['total']) }}</td></tr>
    </table>

    <div class="words">{{ $invoice['words'] }}</div>

    <div class="sign">For {{ $seller['name'] }}<br><br><span class="small">Authorised signatory</span></div>

    @if ($invoice['footer'] !== '')
        <div class="footer">{{ $invoice['footer'] }}</div>
    @endif
    <div class="footer small">This is a computer-generated invoice.</div>
</body>

</html>
