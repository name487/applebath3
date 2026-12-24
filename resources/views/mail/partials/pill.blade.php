{{-- A small coloured label. Expects $text and $tone: ok, warn, info, bad or neutral. --}}
@php
    $tones = [
        'ok' => ['#e7f5ee', '#18794e'], 'warn' => ['#fff4dc', '#9a6200'], 'info' => ['#e8f0fd', '#1f5fbf'],
        'bad' => ['#fdecea', '#b42318'], 'neutral' => ['#eef1ef', '#4b5753'],
    ];
    [$background, $colour] = $tones[$tone ?? 'neutral'] ?? $tones['neutral'];
@endphp
<span style="display:inline-block;padding:4px 12px;border-radius:999px;background:{{ $background }};color:{{ $colour }};font-size:12.5px;font-weight:700;">{{ $text }}</span>
