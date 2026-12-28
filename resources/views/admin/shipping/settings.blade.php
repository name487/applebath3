@extends('admin.layout')

@section('title', 'Shipping settings')

@section('content')
    <div class="top">
        <h1>Shipping</h1>
    </div>
    @include('admin.shipping.tabs')

    <form method="POST" action="{{ route('admin.shipping.settings.update') }}">
        @csrf
        @method('PUT')
        <section class="card">
            <h2>Shiprocket</h2>
            <label class="check"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled']))> Use Shiprocket for deliveries</label>
            <p class="hint" style="margin:4px 0 16px">When off, the Shiprocket buttons on orders are hidden and nothing is sent.</p>

            <div class="row2">
                <div class="field">
                    <label for="email">API user email</label>
                    <input id="email" name="email" type="email" maxlength="150" value="{{ old('email', $settings['from_env'] ? '' : $settings['email']) }}" placeholder="{{ $settings['from_env'] ? $settings['email'].' (from .env)' : 'api-user@yourcompany.com' }}" autocomplete="off">
                    <div class="hint">Make a separate API user in Shiprocket: Settings, API, Configure, Create an API user. Its email must not already have a Shiprocket account.</div>
                </div>
                <div class="field">
                    <label for="password">API user password</label>
                    <input id="password" name="password" type="password" maxlength="150" value="" placeholder="{{ filled($settings['password']) ? '•••••••• (saved, leave empty to keep)' : '' }}" autocomplete="new-password">
                    <div class="hint">Stored encrypted. Leave empty to keep the saved one.</div>
                </div>
            </div>

            <div class="signin {{ $ready ? 'ok' : '' }}">
                @if (! $settings['enabled'])
                    Shiprocket is turned off.
                @elseif (! $ready)
                    Add the API email and password, then save.
                @elseif ($tokenExpiresAt)
                    Signed in. The sign-in token lasts 10 days and renews by itself; next renewal {{ $tokenExpiresAt->timezone(config('shop.timezone'))->format('j M Y') }}.
                @else
                    Not signed in yet. It happens on the first action, or test it now.
                @endif
            </div>
        </section>

        <section class="card">
            <h2>Orders sent to Shiprocket</h2>
            <div class="row2">
                <div class="field">
                    <label for="pickup_location">Pickup address nickname</label>
                    <input id="pickup_location" name="pickup_location" maxlength="36" required value="{{ old('pickup_location', $settings['pickup_location']) }}" list="pickup-names">
                    <datalist id="pickup-names">@foreach ($locations as $location)<option value="{{ $location['pickup_location'] ?? '' }}">@endforeach</datalist>
                    <div class="hint">Sent with every order: the courier collects from this address. Pick one from the list below.</div>
                </div>
                <div class="field">
                    <label for="pickup_pincode">Pickup PIN code</label>
                    <input id="pickup_pincode" name="pickup_pincode" inputmode="numeric" maxlength="6" value="{{ old('pickup_pincode', $settings['pickup_pincode']) }}">
                    <div class="hint">For checking couriers and rates. Leave empty to look it up in Shiprocket.</div>
                </div>
                <div class="field">
                    <label for="channel_id">Channel ID <span class="hint">(optional)</span></label>
                    <input id="channel_id" name="channel_id" inputmode="numeric" maxlength="20" value="{{ old('channel_id', $settings['channel_id']) }}">
                    <div class="hint">From Shiprocket, Channels, if you use a custom channel. Leave empty for the default.</div>
                </div>
            </div>
            <label class="check"><input type="hidden" name="cod_enabled" value="0"><input type="checkbox" name="cod_enabled" value="1" @checked(old('cod_enabled', $settings['cod_enabled']))> Offer cash on delivery at checkout</label>
            <p class="hint" style="margin:4px 0 0">COD orders are sent to Shiprocket as COD, so the courier collects the money. @unless ($onlinePayment) Online payment is not set up, so COD must stay on. @endunless</p>
        </section>

        <div class="actions" style="margin-bottom:20px">
            <button class="btn" type="submit">Save settings</button>
        </div>
    </form>

    <div class="actions" style="margin:-8px 0 20px">
        <form method="POST" action="{{ route('admin.shipping.settings.test') }}">@csrf<button class="btn ghost" type="submit" @disabled(! $ready)>Test connection</button></form>
    </div>

    <section class="card">
        <h2>Tracking updates (webhook)</h2>
        <p class="hint" style="margin:-6px 0 14px">Shiprocket sends each tracking update here, so orders stay up to date without pressing "Refresh tracking". In Shiprocket: Settings, API, Webhooks, add this URL and token.</p>
        <div class="row2">
            <div class="field"><label for="webhook_url">Webhook URL</label><input id="webhook_url" value="{{ $webhookUrl }}" readonly onclick="this.select()"></div>
            <div class="field"><label for="webhook_token">Security token (x-api-key)</label><input id="webhook_token" value="{{ $webhookToken }}" readonly onclick="this.select()"></div>
        </div>
        <form method="POST" action="{{ route('admin.shipping.settings.webhook') }}" onsubmit="return confirm('Make a new token? The old one stops working until you update it in Shiprocket.')">@csrf<button class="btn ghost small" type="submit">Make a new token</button></form>
    </section>

    <section class="card">
        <h2>Pickup addresses</h2>
        @if ($locationsError)
            <div class="errors" role="alert">{{ $locationsError }}</div>
        @elseif (! $ready)
            <p class="muted">Set up the API user above to see the pickup addresses saved in Shiprocket.</p>
        @elseif ($locations === [])
            <p class="muted">No pickup addresses in Shiprocket yet. Add one below.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nickname</th><th>Contact</th><th>Address</th><th>PIN</th><th>Phone verified</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($locations as $location)
                            @php($nickname = (string) ($location['pickup_location'] ?? ''))
                            <tr>
                                <td><b>{{ $nickname }}</b>@if ($nickname === $settings['pickup_location']) <span class="badge confirmed">In use</span>@endif</td>
                                <td>{{ $location['name'] ?? '' }}<div class="small muted">{{ $location['phone'] ?? '' }} · {{ $location['email'] ?? '' }}</div></td>
                                <td class="small">{{ $location['address'] ?? '' }} {{ $location['address_2'] ?? '' }}, {{ $location['city'] ?? '' }}, {{ $location['state'] ?? '' }}</td>
                                <td>{{ $location['pin_code'] ?? '' }}</td>
                                <td>{{ ! empty($location['phone_verified']) ? 'Yes' : 'No' }}</td>
                                <td class="num">
                                    @if ($nickname !== $settings['pickup_location'])
                                        <form method="POST" action="{{ route('admin.shipping.settings.pickup.use') }}">@csrf<input type="hidden" name="nickname" value="{{ $nickname }}"><input type="hidden" name="pincode" value="{{ $location['pin_code'] ?? '' }}"><button class="btn ghost small" type="submit">Use this</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <details class="add-pickup" @if ($errors->has('pickup') || old('nickname')) open @endif>
            <summary>+ Add a pickup address</summary>
            <form method="POST" action="{{ route('admin.shipping.settings.pickup') }}">
                @csrf
                <div class="row2">
                    <div class="field"><label for="p-nickname">Nickname</label><input id="p-nickname" name="nickname" maxlength="36" required value="{{ old('nickname') }}" placeholder="Andheri warehouse"></div>
                    <div class="field"><label for="p-name">Contact person</label><input id="p-name" name="name" maxlength="100" required value="{{ old('name') }}"></div>
                    <div class="field"><label for="p-phone">Phone</label><input id="p-phone" name="phone" inputmode="numeric" required value="{{ old('phone') }}"></div>
                    <div class="field"><label for="p-email">Email</label><input id="p-email" name="email" type="email" required value="{{ old('email') }}"></div>
                </div>
                <div class="field"><label for="p-address">Address</label><input id="p-address" name="address" maxlength="200" required value="{{ old('address') }}" placeholder="Shop No. 6-7, Green Court, C.D. Barfiwala Road"></div>
                <div class="row2">
                    <div class="field"><label for="p-city">City</label><input id="p-city" name="city" required value="{{ old('city') }}"></div>
                    <div class="field"><label for="p-state">State</label><input id="p-state" name="state" required value="{{ old('state', 'Maharashtra') }}"></div>
                    <div class="field"><label for="p-pincode">PIN code</label><input id="p-pincode" name="pincode" inputmode="numeric" maxlength="6" required value="{{ old('pincode') }}"></div>
                </div>
                <label class="check"><input type="checkbox" name="make_default" value="1" @checked(old('make_default'))> Use it for new orders</label>
                <div class="actions" style="margin-top:12px"><button class="btn" type="submit" @disabled(! $ready)>Add pickup address</button></div>
            </form>
        </details>
    </section>
@endsection
