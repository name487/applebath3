{{-- The order's products with pictures, then the bill. Expects $order (and $message for the pictures). --}}
@php
    $money = fn (?int $amount): string => $amount ? \App\Support\Money::format($amount) : '₹0';
    $bill = $order->bill ?? [];
    $priced = ! empty($bill['subtotal']);
    $pictures = $order->itemPictures();
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;border-top:1px solid #e6e9e7;">
    @foreach ($order->items as $index => $item)
        @php($picture = \App\Support\MailImage::src($message ?? null, $pictures[$index] ?? null, 80))
        <tr>
            <td width="84" valign="top" style="padding:14px 14px 14px 0;width:84px;">
                @if ($picture)
                    <img src="{{ $picture }}" width="72" height="56" alt="" style="display:block;width:72px;height:56px;object-fit:cover;border-radius:10px;border:1px solid #e6e9e7;background:#f6f7f5;">
                @else
                    <div style="width:72px;height:56px;border-radius:10px;background:#f6f7f5;"></div>
                @endif
            </td>
            <td valign="top" style="padding:14px 10px 14px 0;font-size:14.5px;color:#17201d;">
                <b style="font-weight:700;">{{ $item['name'] }}{{ filled($item['options'] ?? null) ? ' ('.$item['options'].')' : '' }}</b>
                <div style="font-size:13px;color:#6b7874;margin-top:2px;">Qty {{ $item['qty'] }}{{ ! empty($item['price']) ? ' × '.$money($item['price']) : '' }}</div>
            </td>
            <td valign="top" align="right" style="padding:14px 0;font-size:14.5px;font-weight:700;color:#17201d;white-space:nowrap;">
                {{ ! empty($item['price']) ? $money($item['price'] * $item['qty']) : 'Price on Request' }}
            </td>
        </tr>
        <tr><td colspan="3" style="border-bottom:1px solid #e6e9e7;font-size:0;line-height:0;height:1px;">&nbsp;</td></tr>
    @endforeach
</table>

@if ($priced)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:10px 0 0;">
        <tr><td style="padding:5px 0;color:#6b7874;font-size:14px;">Subtotal</td><td align="right" style="padding:5px 0;font-size:14px;color:#17201d;">{{ $money($bill['subtotal']) }}</td></tr>
        @if (! empty($bill['discount']))
            <tr><td style="padding:5px 0;color:#18794e;font-size:14px;">Coupon {{ $bill['code'] }}</td><td align="right" style="padding:5px 0;font-size:14px;color:#18794e;">− {{ $money($bill['discount']) }}</td></tr>
        @endif
        @foreach (\App\Support\Invoice::taxes($order) as $tax)
            <tr><td style="padding:5px 0;color:#6b7874;font-size:14px;">{{ ! empty($bill['included']) ? 'Includes ' : '' }}{{ $tax['label'] }}</td><td align="right" style="padding:5px 0;font-size:14px;color:#17201d;">{{ $money($tax['amount']) }}</td></tr>
        @endforeach
        <tr>
            <td style="padding:12px 0 0;border-top:1px solid #e6e9e7;font-size:16px;font-weight:700;color:#17201d;">Total</td>
            <td align="right" style="padding:12px 0 0;border-top:1px solid #e6e9e7;font-size:18px;font-weight:700;color:#17201d;">{{ $money($bill['total']) }}</td>
        </tr>
    </table>
@else
    <p style="margin:14px 0 0;font-size:14px;color:#6b7874;">Some products are priced on request. The full price will be in your quotation.</p>
@endif
