{{-- Label and value rows in a soft box. Expects $rows (label => value) and an optional $heading. Values keep line breaks. --}}
@if (array_filter($rows, 'filled'))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 0;background:#f6f7f5;border-radius:12px;">
        @isset($heading)
            <tr><td colspan="2" style="padding:14px 18px 2px;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#6b7874;">{{ $heading }}</td></tr>
        @endisset
        @foreach ($rows as $label => $value)
            @if (filled($value))
                <tr>
                    <td valign="top" style="padding:8px 10px 8px 18px;width:38%;font-size:13.5px;color:#6b7874;">{{ $label }}</td>
                    <td valign="top" style="padding:8px 18px 8px 0;font-size:14px;color:#17201d;">{!! str_replace(["\r\n", "\r", "\n"], "<br>", e((string) $value)) !!}</td>
                </tr>
            @endif
        @endforeach
        <tr><td colspan="2" style="height:8px;font-size:0;line-height:0;">&nbsp;</td></tr>
    </table>
@endif
