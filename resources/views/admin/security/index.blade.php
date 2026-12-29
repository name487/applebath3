@extends('admin.layout')

@section('title', 'Security')

@section('content')
    <div class="top">
        <h1>Security</h1>
        <form method="POST" action="{{ route('admin.security.clean') }}">@csrf<button class="btn ghost" type="submit">Remove old entries</button></form>
    </div>
    <p class="muted" style="margin:-8px 0 18px">Every website form (checkout, enquiries, sign in, sign up, password reset, returns and the admin sign-in) is protected.
        An address is listed here when it sends too many forms, fills in the hidden honeypot field that people never see, or sends a form within {{ \App\Http\Middleware\GuardForms::MIN_SECONDS }} seconds.
        After {{ \App\Models\SuspiciousIp::BLOCK_AFTER }} of these in a day it cannot send forms for {{ \App\Models\SuspiciousIp::BLOCK_HOURS }} hours. Visitors can still browse the website.</p>

    <div class="stats">
        <a class="stat tone-bad" href="{{ route('admin.security.index', ['show' => 'blocked']) }}"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'staff'])</span><span><b>{{ $blockedCount }}</b><span>Blocked now</span></span></a>
        <a class="stat tone-warn" href="{{ route('admin.security.index') }}"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'calendar'])</span><span><b>{{ $todayCount }}</b><span>Caught in the last day</span></span></a>
    </div>

    <form class="filters" method="GET" action="{{ route('admin.security.index') }}">
        <input name="ip" value="{{ request('ip') }}" placeholder="Search an IP address">
        <select name="show"><option value="">All addresses</option><option value="blocked" @selected($show === 'blocked')>Blocked only</option></select>
        <button class="btn ghost" type="submit">Filter</button>
    </form>

    <section class="card">
        @if ($ips->isEmpty())
            <p class="muted">Nothing caught{{ $show === 'blocked' ? ' and blocked' : '' }} yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>IP address</th><th>Last caught</th><th class="num">Times</th><th>Where</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($ips as $ip)
                            <tr>
                                <td><code>{{ $ip->ip }}</code>@if ($ip->ip === $yourIp) <span class="badge new">You</span>@endif
                                    <div class="small muted" title="{{ $ip->user_agent }}">{{ \Illuminate\Support\Str::limit((string) $ip->user_agent, 48) }}</div></td>
                                <td>{{ $ip->reasonLabel() }}<div class="small muted when">{{ $ip->last_seen_at?->timezone(config('shop.timezone'))->format('j M Y, g:i a') }}</div></td>
                                <td class="num">{{ $ip->hits }}<div class="small muted">{{ $ip->recent_hits }} today</div></td>
                                <td class="small">
                                    <details>
                                        <summary><code>{{ $ip->last_path }}</code></summary>
                                        <ul class="ip-events">
                                            @foreach ($ip->events ?? [] as $event)
                                                <li>{{ \Illuminate\Support\Carbon::parse($event['at'])->timezone(config('shop.timezone'))->format('j M, g:i a') }} · {{ $ip->reasonLabel($event['reason']) }} · {{ $event['method'] }} {{ $event['path'] }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </td>
                                <td>
                                    @if ($ip->blocked_forever)
                                        <span class="badge cancelled">Blocked</span>
                                    @elseif ($ip->isBlocked())
                                        <span class="badge cancelled">Blocked</span><div class="small muted">until {{ $ip->blocked_until->timezone(config('shop.timezone'))->format('j M, g:i a') }}</div>
                                    @else
                                        <span class="badge quoted">Watching</span>
                                    @endif
                                </td>
                                <td class="num">
                                    <div class="row-actions">
                                        @if ($ip->isBlocked())
                                            <form method="POST" action="{{ route('admin.security.unblock', $ip) }}">@csrf<button class="btn ghost small" type="submit">Unblock</button></form>
                                        @else
                                            <form method="POST" action="{{ route('admin.security.block', $ip) }}" onsubmit="return confirm('Block {{ $ip->ip }} from sending forms?')">@csrf<button class="btn small" type="submit">Block</button></form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.security.destroy', $ip) }}">@csrf @method('DELETE')<button class="btn ghost small" type="submit">Remove</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination', ['paginator' => $ips])
        @endif
    </section>
@endsection
