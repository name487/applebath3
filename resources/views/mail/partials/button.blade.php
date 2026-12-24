{{-- A call-to-action button. Expects $url and $label; $secondary for an outlined button. --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px;">
    <tr>
        <td style="border-radius:10px;background:{{ ($secondary ?? false) ? '#ffffff' : '#22302b' }};{{ ($secondary ?? false) ? 'border:1px solid #c9d1ce;' : '' }}">
            <a href="{{ $url }}" style="display:inline-block;padding:13px 26px;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;font-weight:700;color:{{ ($secondary ?? false) ? '#17201d' : '#ffffff' }};text-decoration:none;border-radius:10px;">{{ $label }}</a>
        </td>
    </tr>
</table>
