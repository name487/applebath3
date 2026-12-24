@extends('admin.layout')

@section('title', $set->exists ? $set->name : 'Add option set')

@section('content')
    @php
        $options = old('options') !== null
            ? collect(old('options'))->map(fn ($option) => [...$option, 'features' => (array) ($option['features'] ?? [])])->all()
            : collect($set->options)->map(fn ($option) => [...$option, 'price' => $option['price'] === null ? '' : $option['price'] + 1])->all();
        $layout = old('layout', $set->layout);
    @endphp
    <div class="top">
        <h1>{{ $set->exists ? $set->name : 'Add option set' }}</h1>
        <a class="btn ghost" href="{{ route('admin.option-sets.index') }}">‹ All option sets</a>
    </div>
    @if ($usedBy)
        <p class="muted">Used by {{ $usedBy }} {{ \Illuminate\Support\Str::plural('product', $usedBy) }}. Changes show on their pages straight away. Add new choices at the end, so carts customers already filled keep the choice they picked.</p>
    @endif

    <form method="POST" action="{{ $set->exists ? route('admin.option-sets.update', $set) : route('admin.option-sets.store') }}">
        @csrf
        @if ($set->exists)
            @method('PUT')
        @endif

        <section class="card">
            <h2>Option set</h2>
            <div class="row2">
                <div class="field">
                    <label for="name">Name in the admin panel</label>
                    <input id="name" name="name" type="text" maxlength="120" required value="{{ old('name', $set->name) }}" placeholder="B Series hydromassage">
                </div>
                <div class="field">
                    <label for="display_name">Name on the website</label>
                    <input id="display_name" name="display_name" type="text" maxlength="120" required value="{{ old('display_name', $set->display_name) }}" placeholder="B Series Hydrotherapy">
                </div>
                @unless ($set->exists)
                    <div class="field">
                        <label for="slug">Web name</label>
                        <input id="slug" name="slug" type="text" maxlength="60" value="{{ old('slug') }}" placeholder="b-series">
                        <div class="hint">Leave empty to make one from the name. It cannot be changed later.</div>
                    </div>
                @endunless
                <div class="field">
                    <label for="box_title">Heading above the choices</label>
                    <input id="box_title" name="box_title" type="text" maxlength="60" value="{{ old('box_title', $set->box_title) }}" placeholder="Variations Available">
                </div>
                <div class="field">
                    <label for="layout">Layout</label>
                    <select id="layout" name="layout">
                        @foreach (\App\Models\OptionSet::LAYOUTS as $value => $label)
                            <option value="{{ $value }}" @selected($layout === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="hint">The A Series layout shows choices with a box label as plain tubs, the others as massage packages, with an intro card.</div>
                </div>
                <div class="field">
                    <label for="position">Order</label>
                    <input id="position" name="position" type="number" min="0" max="1000" required value="{{ old('position', $set->position) }}">
                </div>
            </div>
            <div class="row2" data-hydro-only @if ($layout !== 'hydro') hidden @endif>
                <div class="field">
                    <label for="intro_title">Intro card heading</label>
                    <textarea id="intro_title" name="intro_title" rows="2" maxlength="150" style="min-height:60px">{{ old('intro_title', $set->intro_title) }}</textarea>
                    <div class="hint">A new line in the heading starts a new line on the page.</div>
                </div>
                <div class="field">
                    <label for="intro_text">Intro card text</label>
                    <textarea id="intro_text" name="intro_text" rows="2" maxlength="500" style="min-height:60px">{{ old('intro_text', $set->intro_text) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Choices</h2>
            <p class="hint" style="margin:-6px 0 14px">In the order shown on the page. <b>Price no.</b> is which price of the product's list the choice uses: 1 for the first price, 2 for the second, and so on. Leave it empty for "Price on Request". To remove a choice, clear its name.</p>
            <div id="choices">
                @foreach ($options as $index => $option)
                    <div class="choice-row card" style="padding:14px;margin-bottom:12px;box-shadow:none;background:var(--soft)">
                        <div class="row2">
                            <div class="field" style="margin-bottom:8px">
                                <label>Name</label>
                                <input type="text" name="options[{{ $index }}][name]" maxlength="80" value="{{ $option['name'] }}" placeholder="A1">
                            </div>
                            <div class="field" style="margin-bottom:8px">
                                <label>Box label <span class="hint">(A Series plain tubs)</span></label>
                                <input type="text" name="options[{{ $index }}][box]" maxlength="10" value="{{ $option['box'] }}" placeholder="B">
                            </div>
                            <div class="field" style="margin-bottom:8px">
                                <label>Price no.</label>
                                <input type="number" name="options[{{ $index }}][price]" min="1" max="30" value="{{ $option['price'] }}" placeholder="On request">
                            </div>
                        </div>
                        <div class="field" style="margin:0">
                            <label>Features <span class="hint">(one per line)</span></label>
                            <textarea name="options[{{ $index }}][features]" rows="3" maxlength="2400">{{ implode("\n", $option['features']) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
            <button class="btn ghost" type="button" id="addChoice">+ Add a choice</button>
        </section>

        <div class="actions">
            <button class="btn" type="submit">{{ $set->exists ? 'Save option set' : 'Add option set' }}</button>
            <a class="btn ghost" href="{{ route('admin.option-sets.index') }}">Cancel</a>
        </div>
    </form>

    @if ($set->exists)
        <form method="POST" action="{{ route('admin.option-sets.destroy', $set) }}" class="card" style="margin-top:20px" onsubmit="return confirm('Delete {{ addslashes($set->name) }}?')">
            @csrf
            @method('DELETE')
            <h2>Delete option set</h2>
            <p class="muted">Only a set no product uses can be deleted.</p>
            <button class="btn danger" type="submit">Delete option set</button>
        </form>
    @endif

    <script>
        (function() {
            var list = document.getElementById('choices');
            document.getElementById('addChoice').addEventListener('click', function() {
                var rows = list.querySelectorAll('.choice-row'), last = rows[rows.length - 1], copy = last.cloneNode(true), next = rows.length;
                copy.querySelectorAll('input, textarea').forEach(function(field) {
                    field.name = field.name.replace(/options\[\d+\]/, 'options[' + next + ']');
                    field.value = '';
                });
                list.appendChild(copy);
                copy.querySelector('input').focus();
            });
            var layout = document.getElementById('layout');
            layout.addEventListener('change', function() {
                document.querySelector('[data-hydro-only]').hidden = layout.value !== 'hydro';
            });
        })();
    </script>
@endsection
