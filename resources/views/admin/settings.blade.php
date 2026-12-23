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
            <h2>Tax and returns</h2>
            <div class="row2">
                <div class="field">
                    <label for="gst_rate">GST rate (%)</label>
                    <input id="gst_rate" name="gst_rate" type="number" min="0" max="100" step="0.01" value="{{ old('gst_rate', $shop['gst_rate']) }}" required>
                </div>
                <div class="field">
                    <label class="check" style="margin-top:28px"><input type="checkbox" name="gst_included" value="1" @checked(old('gst_included', $shop['gst_included']))> Prices already include GST</label>
                </div>
                <div class="field">
                    <label for="return_days">Return window (days after delivery)</label>
                    <input id="return_days" name="return_days" type="number" min="0" max="90" value="{{ old('return_days', $shop['return_days']) }}">
                    <div class="hint">Customers can ask for a return or replacement from their account for this many days. 0 turns it off. Cancelling is allowed until a courier has the order.</div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Invoice</h2>
            <p class="hint">Printed on the tax invoice you download from an order. Empty fields use the company details above.
                Buyers in the seller's state are charged CGST + SGST, others IGST.</p>
            <div class="row2">
                <div class="field">
                    <label for="seller_name">Seller name</label>
                    <input id="seller_name" name="seller_name" type="text" maxlength="120" value="{{ old('seller_name', $invoice['seller_name']) }}" placeholder="{{ $site['company'] }}">
                </div>
                <div class="field">
                    <label for="seller_gstin">Seller GSTIN</label>
                    <input id="seller_gstin" name="seller_gstin" type="text" maxlength="15" value="{{ old('seller_gstin', $invoice['seller_gstin']) }}" placeholder="27ABCDE1234F1Z5">
                </div>
            </div>
            <div class="field">
                <label for="seller_address">Seller address</label>
                <textarea id="seller_address" name="seller_address" rows="2" maxlength="300" placeholder="{{ $site['regdOffice'] }}">{{ old('seller_address', $invoice['seller_address']) }}</textarea>
            </div>
            <div class="row2">
                <div class="field">
                    <label for="seller_state">Seller state</label>
                    <select id="seller_state" name="seller_state">
                        @foreach (config('shop.states') as $state)
                            <option @selected(old('seller_state', $invoice['seller_state']) === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="seller_phone">Phone on invoice</label>
                    <input id="seller_phone" name="seller_phone" type="text" maxlength="30" value="{{ old('seller_phone', $invoice['seller_phone']) }}" placeholder="{{ $site['phone'] }}">
                </div>
                <div class="field">
                    <label for="seller_email">Email on invoice</label>
                    <input id="seller_email" name="seller_email" type="email" maxlength="100" value="{{ old('seller_email', $invoice['seller_email']) }}" placeholder="{{ $site['email'] }}">
                </div>
                <div class="field">
                    <label for="invoice_prefix">Invoice number prefix</label>
                    <input id="invoice_prefix" name="invoice_prefix" type="text" maxlength="10" value="{{ old('invoice_prefix', $invoice['prefix']) }}">
                    <div class="hint">Invoices are numbered {{ $invoice['prefix'] }}0001, {{ $invoice['prefix'] }}0002, … in the order they are first downloaded.</div>
                </div>
            </div>
            <div class="field">
                <label for="invoice_footer">Thank-you line</label>
                <input id="invoice_footer" name="invoice_footer" type="text" maxlength="200" value="{{ old('invoice_footer', $invoice['footer']) }}">
            </div>
        </section>

        <button class="btn" type="submit">Save settings</button>
    </form>
@endsection
