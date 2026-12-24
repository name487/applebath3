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
                        <label><input type="checkbox" name="series[]" value="{{ $key }}" @checked(in_array($key, $pickedSeries, true))> {{ $info['name'] }}</label>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Sizes and specifications</h2>
            <div class="field">
                <label for="sizes_text">Sizes</label>
                <textarea id="sizes_text" name="sizes_text" class="code" rows="3" placeholder="1380 x 770 x 385 | 4.5' x 2.5' | Rio-I">{{ old('sizes_text', $sizesText) }}</textarea>
                <div class="hint">One size per line: size in mm | size in feet | name of the size. Feet and name are optional.</div>
            </div>
            <div class="field">
                <label for="specs_text">Specifications</label>
                <textarea id="specs_text" name="specs_text" class="code" rows="5" placeholder="Model code: A0001">{{ old('specs_text', $specsText) }}</textarea>
                <div class="hint">One per line, as Name: value.</div>
            </div>
            <div class="field">
                <label for="tags_text">Search words</label>
                <input id="tags_text" name="tags_text" type="text" value="{{ old('tags_text', implode(', ', $product->tags ?? [])) }}">
                <div class="hint">Extra words that find this product in search, separated by commas.</div>
            </div>
        </section>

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

        @php
            $colorsMode = old('colors_mode', $product->colors === null ? 'category' : ($product->colors === [] ? 'none' : 'custom'));
            $pickedColors = old('colors', $product->colors ?? []);
            $defaultColors = $categoryColors[$product->category?->slug ?? ''] ?? [];
            $warranty = old('warranty', $product->warranty ?? 'none');
        @endphp
        <section class="card">
            <h2>Product page</h2>
            <div class="row2">
                <div class="field">
                    <label>Colours</label>
                    <label class="check"><input type="radio" name="colors_mode" value="category" @checked($colorsMode === 'category')>
                        The category's colours{{ $defaultColors ? ' ('.implode(', ', $defaultColors).')' : ' (none set)' }}</label>
                    <label class="check" style="margin-top:6px"><input type="radio" name="colors_mode" value="custom" @checked($colorsMode === 'custom')> Choose for this product:</label>
                    <div class="checks" style="margin:6px 0 0 24px">
                        @foreach ($swatches as $swatch)
                            <label><input type="checkbox" name="colors[]" value="{{ $swatch['name'] }}" @checked(in_array($swatch['name'], $pickedColors, true))>
                                <span style="display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid var(--line-strong);background:{{ $swatch['hex'] }}"></span> {{ $swatch['name'] }}</label>
                        @endforeach
                    </div>
                    <label class="check" style="margin-top:6px"><input type="radio" name="colors_mode" value="none" @checked($colorsMode === 'none')> No colour choice (fixed finish)</label>
                    <div class="hint">Colours and category defaults are set under <a href="{{ route('admin.product-page.edit') }}">Product page settings</a>.</div>
                </div>
                <div class="field">
                    <label for="warranty">Warranty</label>
                    <select id="warranty" name="warranty">
                        <option value="standard" @selected($warranty === 'standard')>Standard warranty (from Product page settings)</option>
                        <option value="custom" @selected($warranty === 'custom')>Warranty for this product only</option>
                        <option value="none" @selected($warranty === 'none')>As stated in the quotation or invoice</option>
                    </select>
                    <textarea name="warranty_lines" rows="3" maxlength="1000" style="margin-top:8px" placeholder="One line per item, e.g. 10 years on body">{{ old('warranty_lines', $product->warranty_lines) }}</textarea>
                    <div class="hint">The lines are used only for "Warranty for this product only". The standard warranty also shows the warranty strip under the price.</div>
                </div>
            </div>
            <div class="field">
                <label for="care_text">Care instructions <span class="hint">(optional: shows a Care tab)</span></label>
                <textarea id="care_text" name="care_text" rows="6" maxlength="5000" class="code" placeholder="# Cleaning&#10;- Use a mild soap and a soft cloth.&#10;A line without # or - is a paragraph.">{{ old('care_text', $product->care_text) }}</textarea>
                <div class="hint">Start a line with "# " for a heading and "- " for a bullet point.</div>
            </div>

            <div class="field">
                <label>Option pictures</label>
                @if ($optionBoxes)
                    <div class="hint" style="margin:0 0 8px">The picture shown when a customer picks that choice. Without one, the main photo is shown.</div>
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
            </div>
        </section>

        <section class="card">
            <h2>Packed size for delivery</h2>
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
@endsection
