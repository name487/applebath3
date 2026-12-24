@extends('admin.layout')

@section('title', 'Product page settings')

@section('content')
    <div class="top">
        <h1>Product page settings</h1>
        <a class="btn ghost" href="{{ route('product', ['id' => 'rio']) }}" target="_blank" rel="noopener">See a product page ↗</a>
    </div>
    <p class="muted">What every product page shows besides the product itself. Each product's own colours, warranty and care text are set on the product.</p>

    @php
        $faq = old('faq', $page['faq']);
        $faq[] = ['question' => '', 'answer' => ''];
        $swatches = old('swatches', $colors['swatches']);
        $swatches[] = ['name' => '', 'hex' => '#cccccc'];
        $categoryColors = old('category_colors', $colors['categories']);
    @endphp

    <form method="POST" action="{{ route('admin.product-page.update') }}">
        @csrf
        @method('PUT')

        <section class="card">
            <h2>Notes</h2>
            <div class="row2">
                <div class="field">
                    <label for="delivery_note">Note under the price</label>
                    <input id="delivery_note" name="delivery_note" type="text" maxlength="200" value="{{ old('delivery_note', $page['delivery_note']) }}">
                </div>
                <div class="field">
                    <label for="option_note">Note under option pictures</label>
                    <input id="option_note" name="option_note" type="text" maxlength="200" value="{{ old('option_note', $page['option_note']) }}">
                    <div class="hint">Shown only on products with option pictures.</div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Warranty</h2>
            <div class="row2">
                <div class="field">
                    <label for="warranty_lines">Standard warranty (one line per item)</label>
                    <textarea id="warranty_lines" name="warranty_lines" rows="4" maxlength="1000" required>{{ old('warranty_lines', implode("\n", $page['warranty_lines'])) }}</textarea>
                    <div class="hint">Used by products set to "Standard warranty": in the Warranty tab and the FAQ.</div>
                </div>
                <div class="field">
                    <label for="no_warranty_text">Text for products without a set warranty</label>
                    <textarea id="no_warranty_text" name="no_warranty_text" rows="4" maxlength="300" required>{{ old('no_warranty_text', $page['no_warranty_text']) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Strip under the buttons</h2>
            <p class="hint" style="margin:-6px 0 14px">Four short lines: three from the set below, then the last line. Leave a title empty to hide that line.</p>
            <div class="grid two">
                @foreach (['warranty_strip' => 'Products with the standard warranty', 'general_strip' => 'Other products'] as $field => $heading)
                    <div>
                        <b class="small">{{ $heading }}</b>
                        @foreach (old($field, $page[$field]) as $index => $line)
                            <div class="row2" style="margin-top:8px">
                                <input type="text" name="{{ $field }}[{{ $index }}][title]" maxlength="30" value="{{ $line['title'] }}" placeholder="Title, e.g. 15 Years" aria-label="{{ $heading }} line {{ $index + 1 }} title">
                                <input type="text" name="{{ $field }}[{{ $index }}][text]" maxlength="60" value="{{ $line['text'] }}" placeholder="Text, e.g. Frame warranty" aria-label="{{ $heading }} line {{ $index + 1 }} text">
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="row2" style="margin-top:14px">
                <div class="field">
                    <label for="support_title">Last line (all products)</label>
                    <input id="support_title" type="text" name="support_strip[title]" maxlength="30" value="{{ old('support_strip.title', $page['support_strip']['title']) }}">
                </div>
                <div class="field">
                    <label for="support_text">&nbsp;</label>
                    <input id="support_text" type="text" name="support_strip[text]" maxlength="60" value="{{ old('support_strip.text', $page['support_strip']['text']) }}">
                </div>
            </div>
        </section>

        <section class="card">
            <h2>FAQ</h2>
            <p class="hint" style="margin:-6px 0 14px">"What warranty do I get?" is always first, answered from the product's warranty. Clear a question and its answer to remove it.</p>
            @foreach ($faq as $index => $item)
                <div class="row2" style="margin-bottom:10px">
                    <input type="text" name="faq[{{ $index }}][question]" maxlength="200" value="{{ $item['question'] }}" placeholder="{{ $loop->last ? 'Add a question…' : 'Question' }}" aria-label="FAQ {{ $index + 1 }} question">
                    <textarea name="faq[{{ $index }}][answer]" rows="2" maxlength="1000" placeholder="Answer" aria-label="FAQ {{ $index + 1 }} answer" style="min-height:44px">{{ $item['answer'] }}</textarea>
                </div>
            @endforeach
        </section>

        <section class="card">
            <h2>Colours</h2>
            <p class="hint" style="margin:-6px 0 14px">The colours products can offer, with the swatch shown on the page. Renaming a colour removes it from products that picked the old name. Add a colour in the empty last row.</p>
            <div class="row2">
                @foreach ($swatches as $index => $swatch)
                    <div class="actions" style="margin-bottom:10px;flex-wrap:nowrap">
                        <input type="color" name="swatches[{{ $index }}][hex]" value="{{ $swatch['hex'] }}" aria-label="Colour {{ $index + 1 }} swatch" style="width:46px;height:40px;padding:3px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;flex:none">
                        <input type="text" name="swatches[{{ $index }}][name]" maxlength="30" value="{{ $swatch['name'] }}" placeholder="{{ $loop->last ? 'Add a colour…' : 'Name' }}" aria-label="Colour {{ $index + 1 }} name">
                    </div>
                @endforeach
            </div>

            <h2 style="margin-top:10px">Colours for each category</h2>
            <p class="hint" style="margin:-6px 0 12px">Used by products set to "The category's colours".</p>
            @foreach ($categories as $category)
                <div class="field">
                    <label>{{ $category->name }}</label>
                    <div class="checks">
                        @foreach ($colors['swatches'] as $swatch)
                            <label><input type="checkbox" name="category_colors[{{ $category->slug }}][]" value="{{ $swatch['name'] }}" @checked(in_array($swatch['name'], $categoryColors[$category->slug] ?? [], true))>
                                <span style="display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid var(--line-strong);background:{{ $swatch['hex'] }}"></span> {{ $swatch['name'] }}</label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <button class="btn" type="submit">Save product page settings</button>
    </form>
@endsection
