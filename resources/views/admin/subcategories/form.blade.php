@extends('admin.layout')

@section('title', $subcategory->exists ? "Edit {$subcategory->name}" : 'Add sub-category')

@section('content')
    <div class="top">
        <h1>{{ $subcategory->exists ? $subcategory->name : 'Add sub-category' }}</h1>
        <a class="btn ghost" href="{{ route('admin.categories.index') }}">‹ All categories</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data"
        action="{{ $subcategory->exists ? route('admin.subcategories.update', $subcategory) : route('admin.subcategories.store') }}">
        @csrf
        @if ($subcategory->exists)
            @method('PUT')
        @endif
        <div class="row2">
            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $subcategory->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $subcategory->name) }}" required maxlength="120">
            </div>
            <div class="field">
                <label for="slug">Web address</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $subcategory->slug) }}" maxlength="60">
                <div class="hint">Used in links, e.g. products?cat=bathtubs&amp;sub=<b>drop-in</b>. Leave empty to make one from the name.</div>
            </div>
            <div class="field">
                <label for="position">Order in the menu</label>
                <input id="position" name="position" type="number" min="0" value="{{ old('position', $subcategory->position) }}" required>
            </div>
        </div>

        <h2>Which products it lists</h2>
        <p class="muted small">Products of the shapes and options ticked here are listed automatically. With nothing ticked, it lists products whose type is this sub-category. You can also tick it on individual products under “Also show in”.</p>
        <div class="field">
            <span style="font-weight:600">Shapes</span>
            <div class="checks">
                @foreach ($shapes as $key => $name)
                    <label><input type="checkbox" name="match_shapes[]" value="{{ $key }}" @checked(in_array($key, old('match_shapes', $subcategory->match_shapes ?? []), true))> {{ $name }}</label>
                @endforeach
            </div>
        </div>
        <div class="field">
            <span style="font-weight:600">Options</span>
            <div class="checks">
                @foreach ($series as $key => $info)
                    <label><input type="checkbox" name="match_series[]" value="{{ $key }}" @checked(in_array($key, old('match_series', $subcategory->match_series ?? []), true))> {{ $info['name'] }}</label>
                @endforeach
            </div>
        </div>
        @if ($pickedProducts->isNotEmpty())
            <p class="small">Picked by hand: {{ $pickedProducts->pluck('name')->implode(', ') }}</p>
        @endif

        <div class="field">
            <label for="new_image">Image for an empty sub-category</label>
            @if ($subcategory->image)
                <img class="thumb" src="{{ asset($subcategory->image) }}" alt="" style="display:block;margin-bottom:6px">
                <label class="check small"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>
            @endif
            <input id="new_image" name="new_image" type="file" accept="image/jpeg,image/png,image/webp">
            <div class="hint">Shown with an enquiry button when the sub-category has no products yet.</div>
        </div>

        <div class="actions">
            <button class="btn" type="submit">{{ $subcategory->exists ? 'Save sub-category' : 'Add sub-category' }}</button>
            <a class="btn ghost" href="{{ route('admin.categories.index') }}">Cancel</a>
        </div>
    </form>

    @if ($subcategory->exists)
        <form method="POST" action="{{ route('admin.subcategories.destroy', $subcategory) }}" class="card"
            onsubmit="return confirm('Delete {{ addslashes($subcategory->name) }}?')">
            @csrf
            @method('DELETE')
            <h2>Delete sub-category</h2>
            <p class="muted">Its products stay in their category.</p>
            <button class="btn danger" type="submit">Delete {{ $subcategory->name }}</button>
        </form>
    @endif
@endsection
