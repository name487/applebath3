@extends('admin.layout')

@section('title', 'Settings')

@section('content')
    <div class="top">
        <h1>Settings</h1>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <section class="card">
            <h2>Company</h2>
            <div class="row2">
                <div class="field">
                    <label for="brand">Brand</label>
                    <input id="brand" name="brand" type="text" value="{{ old('brand', $site['brand']) }}" required>
                </div>
                <div class="field">
                    <label for="company">Company name</label>
                    <input id="company" name="company" type="text" value="{{ old('company', $site['company']) }}" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $site['email']) }}" required>
                    <div class="hint">Shown on the website. Order and enquiry emails go to SHOP_NOTIFY_EMAIL in .env.</div>
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $site['phone']) }}" placeholder="+91 98200 12345">
                    <div class="hint">Turns on the Call buttons.</div>
                </div>
                <div class="field">
                    <label for="whatsapp">WhatsApp number</label>
                    <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $site['whatsapp']) }}" placeholder="919820012345">
                    <div class="hint">Country code and number, digits only. Turns on the WhatsApp buttons.</div>
                </div>
            </div>
            <div class="field">
                <label for="salesOffice">Sales office address</label>
                <textarea id="salesOffice" name="salesOffice" rows="2">{{ old('salesOffice', $site['salesOffice']) }}</textarea>
            </div>
            <div class="field">
                <label for="regdOffice">Registered office address</label>
                <textarea id="regdOffice" name="regdOffice" rows="2">{{ old('regdOffice', $site['regdOffice']) }}</textarea>
            </div>
        </section>

        <section class="card">
            <h2>Social media</h2>
            <div class="row2">
                @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label)
                    <div class="field">
                        <label for="{{ $key }}">{{ $label }} page</label>
                        <input id="{{ $key }}" name="{{ $key }}" type="url" value="{{ old($key, $site['social'][$key]) }}" placeholder="https://">
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <h2>Tax</h2>
            <div class="row2">
                <div class="field">
                    <label for="gst_rate">GST rate (%)</label>
                    <input id="gst_rate" name="gst_rate" type="number" min="0" max="100" step="0.01" value="{{ old('gst_rate', $shop['gst_rate']) }}" required>
                </div>
                <div class="field">
                    <label class="check" style="margin-top:28px"><input type="checkbox" name="gst_included" value="1" @checked(old('gst_included', $shop['gst_included']))> Prices already include GST</label>
                </div>
            </div>
        </section>

        <button class="btn" type="submit">Save settings</button>
    </form>
@endsection
