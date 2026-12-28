@extends('admin.layout')

@section('title', $product->exists ? "Edit {$product->name}" : 'Add product')

@php
    $sizesText = collect($product->sizes ?? [])->map(fn ($size) => collect([$size['mm'] ?? '', $size['ft'] ?? '', $size['label'] ?? ''])->implode(' | '))->map(fn ($line) => rtrim($line, ' |'))->implode("\n");
    $specsText = collect($product->specs ?? [])->map(fn ($value, $key) => "{$key}: {$value}")->implode("\n");
    $pickedSeries = old('series', $product->series ?? []);
    $picked = array_map('intval', old('subcategories', $pickedSubcategories));
    $priceHint = collect($product->series ?? [])->map(fn ($key) => $series[$key]['prices'] ?? null)->filter()->first()
        ?? (count($product->sizes ?? []) > 1 ? collect($product->sizes)->map(fn ($size) => $size['label'] ?? $size['mm'])->all() : null);
@endphp

@section('content')
    <div class="top">
        <h1>{{ $product->exists ? $product->name : 'Add product' }}</h1>
        <div class="actions">
            @if ($product->exists && $product->is_active)
                <a class="btn ghost" href="{{ route('product', ['id' => $product->slug]) }}" target="_blank" rel="noopener">View on website ↗</a>
            @endif
            <a class="btn ghost" href="{{ route('admin.products.index') }}">‹ All products</a>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <section class="card">
            <h2>Basics</h2>
            <div class="row2">
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required maxlength="120">
                </div>
                <div class="field">
                    <label for="slug">Web address</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $product->slug) }}" maxlength="80" pattern="[a-z0-9\-]*">
                    <div class="hint">Used in the link, e.g. product?id=<b>rio</b>. Leave empty to make one from the name. Changing it breaks saved carts and old links.</div>
                </div>
                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="shape">Type</label>
                    <select id="shape" name="shape" required>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('shape', $product->shape) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="hint">The bathtub shape, or the sub-category the product belongs to. Shown under the name on product cards.</div>
                </div>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="row2">
                <div class="field">
                    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Show on the website</label>
                </div>
                <div class="field">
                    <label for="position">Order in lists</label>
                    <input id="position" name="position" type="number" min="0" value="{{ old('position', $product->position) }}" required>
                    <div class="hint">Lower numbers come first.</div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Prices</h2>
            <div class="field">
                <label for="prices_text">Prices in rupees (MRP)</label>
                <input id="prices_text" name="prices_text" type="text" value="{{ old('prices_text', implode(', ', $product->prices ?? [])) }}" placeholder="e.g. 17100, 117000, 144000, 194400">
                <div class="hint">
                    One price, or several separated by a comma and a space, in the order of the choices on the product page. ₹1,25,000 and 125000 both work. Leave empty to show "Price on Request".
                    @if ($priceHint)
                        <br>Order for this product: <b>{{ implode(', ', $priceHint) }}</b>.
                    @endif
                    <br>A Series tubs: Plain, A1, A2, A3, A4. Faucet option: without, with. Steam generators: 4.5, 6, 9, 12, 15, 18 kW. Several sizes: in size order.
                </div>
            </div>
            <div class="field">
                <span class="label" style="font-weight:600">Options on the product page</span>
                <div class="checks">
                    @foreach ($series as $key => $info)
                        <label><input type="checkbox" name="series[]" value="{{ $key }}" data-set-pick @checked(in_array($key, $pickedSeries, true))> {{ $info['name'] }}</label>
                    @endforeach
                </div>
            </div>

            @foreach ($optionSets as $key => $set)
                @php
                    $choices = old("set_options.$key") !== null
                        ? collect(old("set_options.$key"))->map(fn ($option) => [...$option, 'features' => is_array($option['features'] ?? '') ? implode("\n", $option['features']) : ($option['features'] ?? '')])->all()
                        : collect($set->options)->map(fn ($option) => [...$option, 'price' => $option['price'] === null ? '' : $option['price'] + 1, 'features' => implode("\n", $option['features'])])->all();
                    $others = ($setUsage[$key] ?? 0) - (in_array($key, $product->series ?? [], true) ? 1 : 0);
                @endphp
                <div class="set-edit" data-set-edit="{{ $key }}" @unless (in_array($key, $pickedSeries, true)) hidden @endunless>
                    <div class="set-edit-head">
                        <h3>Choices of {{ $set->name }}</h3>
                        <a class="small" href="{{ route('admin.option-sets.edit', $set) }}">Heading, layout and intro ›</a>
                    </div>
                    <p class="hint">In the order shown on the page. <b>Price no.</b> is which price of the list above the choice uses: 1 for the first price, 2 for the second. Leave it empty for "Price on Request". Clear a name to remove that choice.</p>
                    <div class="set-choices" data-set-choices>
                        @foreach ($choices as $index => $option)
                            <div class="set-choice" data-set-choice>
                                <input type="text" name="set_options[{{ $key }}][{{ $index }}][name]" maxlength="80" value="{{ $option['name'] ?? '' }}" placeholder="Name, e.g. A1" aria-label="Name">
                                <input type="text" name="set_options[{{ $key }}][{{ $index }}][box]" maxlength="10" value="{{ $option['box'] ?? '' }}" placeholder="Box label" aria-label="Box label">
                                <input type="number" name="set_options[{{ $key }}][{{ $index }}][price]" min="1" max="30" value="{{ $option['price'] ?? '' }}" placeholder="Price no." aria-label="Price no.">
                                <textarea name="set_options[{{ $key }}][{{ $index }}][features]" rows="2" maxlength="2400" placeholder="Features, one per line" aria-label="Features">{{ $option['features'] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn ghost small add-row" data-set-add>+ Add a choice</button>
                    @if ($others > 0)
                        <div class="set-scope">
                            <span>{{ $others }} other {{ \Illuminate\Support\Str::plural('product', $others) }} also {{ $others === 1 ? 'uses' : 'use' }} this set. If you change the choices:</span>
                            <label class="check"><input type="radio" name="set_scope[{{ $key }}]" value="product" @checked(old("set_scope.$key", 'product') === 'product')> Change them only for this product (saves a copy of the set for it)</label>
                            <label class="check"><input type="radio" name="set_scope[{{ $key }}]" value="all" @checked(old("set_scope.$key") === 'all')> Change them for all {{ $others + 1 }} products</label>
                        </div>
                    @endif
                </div>
            @endforeach
        </section>

        <section class="card">
            <h2>Sizes and search</h2>
            <div class="field">
                <label for="sizes_text">Sizes</label>
                <textarea id="sizes_text" name="sizes_text" class="code" rows="3" placeholder="1380 x 770 x 385 | 4.5' x 2.5' | Rio-I">{{ old('sizes_text', $sizesText) }}</textarea>
                <div class="hint">One size per line: size in mm | size in feet | name of the size. Feet and name are optional.</div>
                <input type="hidden" name="pick_size" value="0">
                <label class="check" style="margin-top:8px"><input type="checkbox" name="pick_size" value="1" @checked(old('pick_size', $product->pick_size))> Let customers choose a size</label>
                <div class="hint">Shows "Select Size" on the product page, and the chosen size is added to the cart and order. Products with a price for each size show it anyway.</div>
            </div>
            <div class="field">
                <label for="tags_text">Search words</label>
                <input id="tags_text" name="tags_text" type="text" value="{{ old('tags_text', implode(', ', $product->tags ?? [])) }}">
                <div class="hint">Extra words that find this product in search, separated by commas.</div>
            </div>
        </section>

        @php
            $colorsMode = old('colors_mode', $product->colors === null ? 'category' : ($product->colors === [] ? 'none' : 'custom'));
            $defaultColors = $categoryColors[$product->category?->slug ?? ''] ?? [];
            $pickedColors = old('colors', $colorsMode === 'category' ? $defaultColors : ($product->colors ?? []));
            $warranty = old('warranty', $product->warranty ?? 'none');
            $specRows = old('spec_rows', collect($product->specs ?? [])->map(fn ($value, $name) => ['name' => $name, 'value' => $value])->values()->all()) ?: [['name' => '', 'value' => '']];
            $faqRows = old('faq', $product->faq ?? []) ?: [['question' => '', 'answer' => '']];
            $warrantyRows = old('warranty_rows', array_values(array_filter(preg_split('/\R/', (string) $product->warranty_lines)))) ?: [''];
            $comparison = old('comparison', $product->comparison) ?: ['columns' => ['', ''], 'rows' => [['feature' => '', 'values' => ['', '']]]];
        @endphp
        <section class="card" id="tabs">
            <h2>Tabs on the product page</h2>
            <p class="hint" style="margin:-6px 0 16px">What each tab under the product shows: Description, Additional Information, FAQ, Comparison, Warranty and Care. Use "+ Add" to add as many rows as you need.</p>

            <div class="tab-edit">
                <h3>Description</h3>
                <textarea id="details_text" name="details_text" rows="6" maxlength="10000" class="code" placeholder="# Designed for comfort&#10;A longer description of the product.&#10;- Reinforced with fibre layers&#10;- Ergonomic backrest">{{ old('details_text', $product->details_text) }}</textarea>
                <div class="hint">Start a line with "# " for a heading and "- " for a bullet point. Leave empty to show the short description from Basics.</div>
                <div class="desc-picture" data-upload="{{ route('admin.products.description-image') }}">
                    <input type="file" accept="image/jpeg,image/png,image/webp" data-desc-file>
                    <select data-desc-side>
                        <option value="">Picture on the left, text on the right</option>
                        <option value="right">Picture on the right, text on the left</option>
                    </select>
                    <button type="button" class="btn ghost small" data-desc-insert>Insert picture</button>
                    <span class="hint" data-desc-note role="status"></span>
                </div>
                <div class="hint">Click in the text where the picture should go, choose a picture and click "Insert picture". It adds an [image: ...] line: the lines below it show beside the picture, up to the next picture or a line with only ---. Delete the line to remove the picture.</div>
            </div>

            <div class="tab-edit">
                <h3>Additional Information</h3>
                <div class="rows" data-repeater="spec_rows">
                    @foreach ($specRows as $index => $row)
                        <div data-row>
                            <input type="text" name="spec_rows[{{ $index }}][name]" maxlength="80" value="{{ $row['name'] }}" placeholder="Name, e.g. Material" aria-label="Specification name">
                            <input type="text" name="spec_rows[{{ $index }}][value]" maxlength="300" value="{{ $row['value'] }}" placeholder="Value, e.g. 100% virgin acrylic" aria-label="Specification value">
                            <button type="button" class="row-x" data-remove-row aria-label="Remove this row">✕</button>
                        </div>
                    @endforeach
                    <div><button type="button" class="btn ghost small add-row" data-add-row>+ Add row</button></div>
                </div>
                <div class="hint">Category, sizes, colours and option set are added to the tab automatically.</div>
            </div>

            <div class="tab-edit">
                <h3>FAQ</h3>
                <div class="rows" data-repeater="faq">
                    @foreach ($faqRows as $index => $row)
                        <div data-row>
                            <input type="text" name="faq[{{ $index }}][question]" maxlength="200" value="{{ $row['question'] }}" placeholder="Question" aria-label="Question">
                            <textarea name="faq[{{ $index }}][answer]" rows="2" maxlength="1000" placeholder="Answer" aria-label="Answer" style="min-height:40px">{{ $row['answer'] }}</textarea>
                            <button type="button" class="row-x" data-remove-row aria-label="Remove this question">✕</button>
                        </div>
                    @endforeach
                    <div><button type="button" class="btn ghost small add-row" data-add-row>+ Add question</button></div>
                </div>
                <div class="hint">Shown first. "What warranty do I get?" and the general questions from <a href="{{ route('admin.product-page.edit') }}">Product page settings</a> follow.</div>
            </div>

            <div class="tab-edit">
                <h3>Comparison</h3>
                <input type="hidden" name="show_comparison" value="0">
                <label class="check" style="margin-bottom:10px"><input type="checkbox" name="show_comparison" value="1" @checked(old('show_comparison', $product->show_comparison ?? true))> Show the Comparison tab</label>
                <div class="compare-edit" id="compareEdit">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:26%">Feature</th>
                                @foreach ($comparison['columns'] as $column)
                                    <th><div class="col-head"><input type="text" name="comparison[columns][]" maxlength="60" value="{{ $column }}" placeholder="Column, e.g. A1" aria-label="Column name"><button type="button" class="row-x" data-remove-col aria-label="Remove this column">✕</button></div></th>
                                @endforeach
                                <th style="width:48px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($comparison['rows'] as $index => $row)
                                <tr data-compare-row>
                                    <td><input type="text" name="comparison[rows][{{ $index }}][feature]" maxlength="120" value="{{ $row['feature'] }}" placeholder="Feature, e.g. Whirlpool jets" aria-label="Feature"></td>
                                    @foreach ($comparison['columns'] as $column)
                                        <td><input type="text" name="comparison[rows][{{ $index }}][values][]" maxlength="120" value="{{ $row['values'][$loop->index] ?? '' }}" placeholder="Yes / No / 6" aria-label="Value"></td>
                                    @endforeach
                                    <td><button type="button" class="row-x" data-remove-compare-row aria-label="Remove this row">✕</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="actions" style="margin-top:10px">
                    <button type="button" class="btn ghost small" id="addCompareRow">+ Add feature row</button>
                    <button type="button" class="btn ghost small" id="addCompareCol">+ Add column</button>
                </div>
                <div class="hint">Write "Yes" for a tick and "No" for a dash, or any text. Leave the table empty to use the option set's features{{ $product->series ? ' ('.($series[$product->series[0]]['name'] ?? $product->series[0]).')' : '' }}; without an option set, an empty table hides the tab.</div>
            </div>

            <div class="tab-edit">
                <h3>Warranty</h3>
                <select id="warranty" name="warranty" style="max-width:520px">
                    <option value="standard" @selected($warranty === 'standard')>Standard warranty (from Product page settings)</option>
                    <option value="custom" @selected($warranty === 'custom')>Warranty for this product only</option>
                    <option value="none" @selected($warranty === 'none')>As stated in the quotation or invoice</option>
                </select>
                <div class="rows" data-repeater="warranty_rows" id="warrantyRows" style="margin-top:10px" @if ($warranty !== 'custom') hidden @endif>
                    @foreach ($warrantyRows as $index => $line)
                        <div data-row>
                            <input type="text" name="warranty_rows[{{ $index }}]" maxlength="200" value="{{ $line }}" placeholder="e.g. 10 years on body" aria-label="Warranty line">
                            <button type="button" class="row-x" data-remove-row aria-label="Remove this line">✕</button>
                        </div>
                    @endforeach
                    <div><button type="button" class="btn ghost small add-row" data-add-row>+ Add warranty line</button></div>
                </div>
                <div class="hint">The standard warranty also shows the warranty strip under the price.</div>
            </div>

            <div class="tab-edit">
                <h3>Care <span class="hint">(optional: shows a Care tab)</span></h3>
                <textarea id="care_text" name="care_text" rows="5" maxlength="5000" class="code" placeholder="# Cleaning&#10;- Use a mild soap and a soft cloth.&#10;A line without # or - is a paragraph.">{{ old('care_text', $product->care_text) }}</textarea>
            </div>
        </section>

        <section class="card" id="colours">
            <h2>Colours</h2>
            <div class="checks" style="flex-direction:column;gap:8px">
                <label class="check"><input type="radio" name="colors_mode" value="category" @checked($colorsMode === 'category')>
                    The category's colours{{ $defaultColors ? ' ('.implode(', ', $defaultColors).')' : ' (none set)' }}</label>
                <label class="check"><input type="radio" name="colors_mode" value="custom" @checked($colorsMode === 'custom')> Choose colours for this product</label>
                <label class="check"><input type="radio" name="colors_mode" value="none" @checked($colorsMode === 'none')> No colour choice (fixed finish)</label>
            </div>
            <div class="checks colour-picks" style="margin-top:14px;padding:12px 14px;border:1px solid var(--line);border-radius:10px;background:var(--soft)" data-category-colors="{{ json_encode($defaultColors) }}">
                @foreach ($swatches as $swatch)
                    <label><input type="checkbox" name="colors[]" value="{{ $swatch['name'] }}" @checked(in_array($swatch['name'], $pickedColors, true))>
                        <span style="display:inline-block;width:16px;height:16px;border-radius:50%;border:1px solid var(--line-strong);background:{{ $swatch['hex'] }}"></span> {{ $swatch['name'] }}</label>
                @endforeach
            </div>
            <div class="field" style="margin-top:14px">
                <label>Add a new colour</label>
                <div class="rows" data-repeater="new_colors" id="newColors">
                    @foreach (old('new_colors', [['name' => '', 'hex' => '#cccccc']]) as $index => $row)
                        <div data-row style="max-width:520px">
                            <input type="color" name="new_colors[{{ $index }}][hex]" value="{{ $row['hex'] ?? '#cccccc' }}" aria-label="New colour swatch" style="flex:none;width:46px;height:40px;padding:3px;border:1px solid var(--line-strong);border-radius:9px;background:#fff">
                            <input type="text" name="new_colors[{{ $index }}][name]" maxlength="30" value="{{ $row['name'] ?? '' }}" placeholder="Name, e.g. Champagne Gold" aria-label="New colour name">
                            <button type="button" class="row-x" data-remove-row aria-label="Remove this colour">✕</button>
                        </div>
                    @endforeach
                    <div><button type="button" class="btn ghost small add-row" data-add-row>+ Add another colour</button></div>
                </div>
                <div class="hint">New colours are offered on this product and added to the colour list, so other products can pick them too. Each category's colours are set under <a href="{{ route('admin.product-page.edit') }}">Product page settings</a>.</div>
            </div>
        </section>

        <script>
            (function() {
                var form = document.currentScript.closest('form'),
                    picks = form.querySelector('.colour-picks'),
                    defaults = JSON.parse(picks.dataset.categoryColors || '[]'),
                    mode = function(value) { return form.querySelector('input[name="colors_mode"][value="' + value + '"]'); };
                /* ticking a colour or typing a new one means "choose for this product" */
                picks.addEventListener('change', function() { mode('custom').checked = true; });
                document.getElementById('newColors').addEventListener('input', function(e) {
                    if (e.target.type === 'text' && e.target.value.trim()) mode('custom').checked = true;
                });
                form.querySelectorAll('input[name="colors_mode"]').forEach(function(radio) {
                    radio.addEventListener('change', function() {
                        picks.querySelectorAll('input').forEach(function(box) {
                            if (radio.value === 'category') box.checked = defaults.indexOf(box.value) > -1;
                            if (radio.value === 'none') box.checked = false;
                        });
                    });
                });
                var warranty = form.querySelector('#warranty'), lines = document.getElementById('warrantyRows');
                warranty.addEventListener('change', function() {
                    lines.hidden = warranty.value !== 'custom';
                    if (!lines.hidden) lines.querySelector('input').focus();
                });

                /* comparison table: columns and rows */
                var table = document.getElementById('compareEdit').querySelector('table'),
                    head = table.querySelector('thead tr'),
                    body = table.querySelector('tbody');
                function rowIndex() {
                    return Math.max.apply(null, [-1].concat([].map.call(body.rows, function(r) {
                        return +(r.querySelector('input').name.match(/\[rows\]\[(\d+)\]/) || [0, -1])[1];
                    }))) + 1;
                }
                function cell(i) {
                    var td = document.createElement('td');
                    td.innerHTML = '<input type="text" name="comparison[rows][' + i + '][values][]" maxlength="120" placeholder="Yes / No / 6" aria-label="Value">';
                    return td;
                }
                document.getElementById('addCompareRow').addEventListener('click', function() {
                    var i = rowIndex(), tr = document.createElement('tr'), columns = head.cells.length - 2;
                    tr.setAttribute('data-compare-row', '');
                    tr.innerHTML = '<td><input type="text" name="comparison[rows][' + i + '][feature]" maxlength="120" placeholder="Feature" aria-label="Feature"></td>';
                    for (var c = 0; c < columns; c++) tr.appendChild(cell(i));
                    var x = document.createElement('td');
                    x.innerHTML = '<button type="button" class="row-x" data-remove-compare-row aria-label="Remove this row">✕</button>';
                    tr.appendChild(x);
                    body.appendChild(tr);
                    tr.querySelector('input').focus();
                });
                document.getElementById('addCompareCol').addEventListener('click', function() {
                    if (head.cells.length - 2 >= 8) return alert('A comparison table can have up to 8 columns.');
                    var th = document.createElement('th');
                    th.innerHTML = '<div class="col-head"><input type="text" name="comparison[columns][]" maxlength="60" placeholder="Column" aria-label="Column name"><button type="button" class="row-x" data-remove-col aria-label="Remove this column">✕</button></div>';
                    head.insertBefore(th, head.lastElementChild);
                    [].forEach.call(body.rows, function(r) {
                        var i = +(r.querySelector('input').name.match(/\[rows\]\[(\d+)\]/) || [0, 0])[1];
                        r.insertBefore(cell(i), r.lastElementChild);
                    });
                    th.querySelector('input').focus();
                });
                table.addEventListener('click', function(e) {
                    var col = e.target.closest('[data-remove-col]'), row = e.target.closest('[data-remove-compare-row]');
                    if (col) {
                        var at = [].indexOf.call(head.cells, col.closest('th'));
                        if (head.cells.length <= 3) { head.cells[at].querySelector('input').value = ''; [].forEach.call(body.rows, function(r) { r.cells[at].querySelector('input').value = ''; }); return; }
                        head.deleteCell(at);
                        [].forEach.call(body.rows, function(r) { r.deleteCell(at); });
                    }
                    if (row) {
                        if (body.rows.length > 1) row.closest('tr').remove();
                        else row.closest('tr').querySelectorAll('input').forEach(function(f) { f.value = ''; });
                    }
                });
            })();
        </script>

        <section class="card">
            <h2>Images</h2>
            @if ($product->images)
                <div class="images">
                    @foreach ($product->images as $index => $path)
                        <figure>
                            <img src="{{ asset($path) }}" alt="">
                            <input type="hidden" name="images[]" value="{{ $path }}">
                            <div class="small muted" style="overflow-wrap:anywhere">{{ basename($path) }}</div>
                            <label class="check small"><input type="checkbox" name="remove_images[]" value="{{ $path }}"> Remove</label>
                        </figure>
                    @endforeach
                </div>
                <p class="hint muted small">The first image is the main photo. To change the order, remove images and upload them again.</p>
            @endif
            <div class="row2">
                <div class="field">
                    <label for="new_images">Add images</label>
                    <input id="new_images" name="new_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                    <div class="hint">JPG, PNG or WebP, up to 4 MB each. New images are added at the end.</div>
                </div>
                <div class="field">
                    <label for="drawing_count">Size drawings</label>
                    <input id="drawing_count" name="drawing_count" type="number" min="0" max="20" value="{{ old('drawing_count', $product->drawing_count) }}" required>
                    <div class="hint">How many of the last images are size drawings (downloadable on the professionals page).</div>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Option pictures</h2>
            @if ($optionBoxes)
                <div class="hint" style="margin:-6px 0 10px">The picture shown when a customer picks that choice. Without one, the main photo is shown.</div>
                <div class="images">
                    @foreach ($optionBoxes as $key => $label)
                        @php($picture = $product->variation_images[$key] ?? null)
                        <figure>
                            @if ($picture)<img src="{{ asset($picture) }}" alt="">@else<div style="height:110px;display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:12px">No picture</div>@endif
                            <figcaption class="small"><b>{{ $label }}</b></figcaption>
                            <input type="file" name="variation_new[{{ $key }}]" accept="image/jpeg,image/png,image/webp" style="margin-top:6px">
                            @if ($picture)<label class="check small" style="margin-top:6px"><input type="checkbox" name="variation_remove[]" value="{{ $key }}"> Remove</label>@endif
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="hint" style="margin:0">Choose an option set under Prices and save. Then you can add a picture for each choice here.</div>
            @endif
        </section>


        <section class="card">
            <h2>Delivery and tax codes</h2>
            <div class="row2">
                <div class="field"><label for="sku">SKU</label><input id="sku" name="sku" maxlength="50" value="{{ old('sku', $product->sku) }}" placeholder="{{ $product->slug ?: 'e.g. AV-RIO' }}"><div class="hint">Your stock code. Leave empty to use the web name. The chosen option is added, e.g. AV-RIO-a1.</div></div>
                <div class="field"><label for="hsn_code">HSN code</label><input id="hsn_code" name="hsn_code" maxlength="12" inputmode="numeric" value="{{ old('hsn_code', $product->hsn_code) }}" placeholder="e.g. 3922"><div class="hint">Sent to Shiprocket and couriers with the parcel.</div></div>
                <div class="field"><label for="gst_rate">GST %</label><input id="gst_rate" name="gst_rate" type="number" step="0.01" min="0" max="28" value="{{ old('gst_rate', $product->gst_rate) }}" placeholder="{{ \App\Models\Setting::group('shop')['gst_rate'] }}"><div class="hint">Leave empty for the shop rate under Settings.</div></div>
            </div>
            <h3 style="margin-top:6px">Packed size</h3>
            <p class="hint">The box as the courier sees it, used for Shiprocket. Leave empty to use the default
                ({{ config('services.shiprocket.default_package.weight') }} kg,
                {{ config('services.shiprocket.default_package.length') }} × {{ config('services.shiprocket.default_package.breadth') }} × {{ config('services.shiprocket.default_package.height') }} cm).</p>
            <div class="row2">
                <div class="field"><label for="ship_weight">Weight (kg)</label><input id="ship_weight" name="ship_weight" type="number" step="0.1" min="0.1" value="{{ old('ship_weight', $product->ship_weight) }}"></div>
                <div class="field"><label for="ship_length">Length (cm)</label><input id="ship_length" name="ship_length" type="number" min="1" value="{{ old('ship_length', $product->ship_length) }}"></div>
                <div class="field"><label for="ship_breadth">Breadth (cm)</label><input id="ship_breadth" name="ship_breadth" type="number" min="1" value="{{ old('ship_breadth', $product->ship_breadth) }}"></div>
                <div class="field"><label for="ship_height">Height (cm)</label><input id="ship_height" name="ship_height" type="number" min="1" value="{{ old('ship_height', $product->ship_height) }}"></div>
            </div>
        </section>

        @if ($categories->flatMap->subcategories->isNotEmpty())
            <section class="card">
                <h2>Also show in</h2>
                <p class="muted small">Sub-categories list products by shape or option automatically (set on the sub-category). Tick any others this product should appear in.</p>
                @foreach ($categories as $category)
                    @if ($category->subcategories->isNotEmpty())
                        <div class="field">
                            <span style="font-weight:600">{{ $category->name }}</span>
                            <div class="checks">
                                @foreach ($category->subcategories as $sub)
                                    <label><input type="checkbox" name="subcategories[]" value="{{ $sub->id }}" @checked(in_array($sub->id, $picked, true))> {{ $sub->name }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        <div class="actions">
            <button class="btn" type="submit">{{ $product->exists ? 'Save product' : 'Add product' }}</button>
            <a class="btn ghost" href="{{ route('admin.products.index') }}">Cancel</a>
        </div>
    </form>

    @if ($product->exists)
        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="card" style="margin-top:24px"
            onsubmit="return confirm('Delete {{ addslashes($product->name) }}? This cannot be undone. To take it off the website for now, untick “Show on the website” instead.')">
            @csrf
            @method('DELETE')
            <h2>Delete product</h2>
            <p class="muted">Past orders keep their own copy of the product name and price.</p>
            <button class="btn danger" type="submit">Delete {{ $product->name }}</button>
        </form>
    @endif

<script>
/* Description tab: upload a picture and put an [image: ...] line where the cursor is */
(function () {
    var box = document.querySelector('.desc-picture');
    if (!box) return;
    var text = document.getElementById('details_text'),
        file = box.querySelector('[data-desc-file]'),
        note = box.querySelector('[data-desc-note]'),
        button = box.querySelector('[data-desc-insert]');
    button.addEventListener('click', function () {
        if (!file.files.length) { note.textContent = 'Choose a picture first.'; return; }
        var form = text.form, data = new FormData();
        data.append('image', file.files[0]);
        data.append('slug', (form.querySelector('[name=slug]') || {}).value || '');
        data.append('_token', form.querySelector('[name=_token]').value);
        button.disabled = true;
        note.textContent = 'Uploading...';
        fetch(box.dataset.upload, { method: 'POST', body: data, headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.json().then(function (json) {
                    if (!response.ok) throw new Error(json.errors && json.errors.image ? json.errors.image[0] : (json.message || 'Upload failed.'));
                    return json;
                });
            })
            .then(function (json) {
                var side = box.querySelector('[data-desc-side]').value,
                    line = '[image' + (side ? ' ' + side : '') + ': ' + json.path + ']',
                    at = text.selectionStart || 0,
                    start = text.value.lastIndexOf('\n', at - 1) + 1;
                text.value = text.value.slice(0, start) + line + '\n' + text.value.slice(start);
                text.focus();
                text.selectionStart = text.selectionEnd = start + line.length + 1;
                file.value = '';
                note.textContent = 'Picture added. Type the text for beside it on the lines below, then save the product.';
            })
            .catch(function (error) { note.textContent = error.message; })
            .finally(function () { button.disabled = false; });
    });
})();
</script>

<script>
/* option set choices under Prices: show the editor of each ticked set; add choices */
(function () {
    document.querySelectorAll('[data-set-pick]').forEach(function (box) {
        box.addEventListener('change', function () {
            var editor = document.querySelector('[data-set-edit="' + box.value + '"]');
            if (editor) editor.hidden = !box.checked;
        });
    });
    document.querySelectorAll('[data-set-add]').forEach(function (button) {
        button.addEventListener('click', function () {
            var list = button.parentNode.querySelector('[data-set-choices]'),
                rows = list.querySelectorAll('[data-set-choice]'),
                copy = rows[rows.length - 1].cloneNode(true),
                next = rows.length;
            copy.querySelectorAll('input, textarea').forEach(function (field) {
                field.name = field.name.replace(/\]\[\d+\]\[/, '][' + next + '][');
                field.value = '';
            });
            list.appendChild(copy);
            copy.querySelector('input').focus();
        });
    });
})();
</script>
@endsection
