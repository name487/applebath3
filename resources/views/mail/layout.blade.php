{{--
    The AVIVO email layout. Tables and inline styles, because that is what Gmail, Outlook and
    phone mail apps show reliably. Sections: preheader (preview text), eyebrow, title, content.
    The logo is attached to the email, so it shows even when the website is not reachable.
--}}
@php
    $site = \App\Support\Catalogue::payload()['site'];
    $logo = \App\Support\MailImage::src($message ?? null, 'images/brand/avivo-logo.png');
    $font = "font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title')</title>
    <style>
        @media only screen and (max-width: 620px) {
            .card { padding: 26px 20px !important; }
            .stack, .stack td { display: block !important; width: 100% !important; }
            .hide-sm { display: none !important; }
        }
        a { color: #1f5fbf; }
    </style>
</head>

<body style="margin:0;padding:0;background:#eef0ec;{{ $font }}color:#33403c;-webkit-text-size-adjust:100%;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">@yield('preheader')</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0ec;">
        <tr>
            <td align="center" style="padding:28px 12px 36px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td align="center" style="padding:0 0 20px;">
                            <a href="{{ route('home') }}" style="text-decoration:none;">
                                @if ($logo)
                                    <img src="{{ $logo }}" width="96" alt="{{ $site['brand'] ?? 'AVIVO' }}" style="display:block;width:96px;height:auto;border:0;">
                                @else
                                    <span style="{{ $font }}font-size:24px;font-weight:700;letter-spacing:4px;color:#c58b20;">{{ $site['brand'] ?? 'AVIVO' }}</span>
                                @endif
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 18px rgba(16,24,20,.06);">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr><td style="height:5px;background:#22302b;background-image:linear-gradient(90deg,#22302b,#c58b20);font-size:0;line-height:0;">&nbsp;</td></tr>
                                <tr>
                                    <td class="card" style="padding:34px 36px 30px;{{ $font }}font-size:15px;line-height:1.6;color:#33403c;">
                                        @hasSection('eyebrow')
                                            <div style="font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#c58b20;margin:0 0 8px;">@yield('eyebrow')</div>
                                        @endif
                                        <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;font-weight:700;color:#17201d;">@yield('title')</h1>
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:22px 18px 0;{{ $font }}font-size:12.5px;line-height:1.6;color:#6b7874;">
                            <div style="font-weight:700;color:#33403c;">{{ $site['company'] ?? config('app.name') }}</div>
                            @if (filled($site['salesOffice'] ?? null))<div>{{ $site['salesOffice'] }}</div>@endif
                            <div>
                                @if (filled($site['phone'] ?? null))<a href="tel:{{ preg_replace('/[^+\d]/', '', $site['phone']) }}" style="color:#6b7874;">{{ $site['phone'] }}</a> &nbsp;·&nbsp; @endif
                                <a href="mailto:{{ $site['email'] }}" style="color:#6b7874;">{{ $site['email'] }}</a> &nbsp;·&nbsp;
                                <a href="{{ route('home') }}" style="color:#6b7874;">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}</a>
                            </div>
                            <div style="margin-top:8px;color:#9aa6a2;">© {{ now()->year }} {{ $site['brand'] ?? 'AVIVO' }}. All rights reserved.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
