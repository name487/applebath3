@extends('admin.layout')

@section('title', $category->exists ? "Edit {$category->name}" : 'Add category')

@section('content')
    <div class="top">
        <h1>{{ $category->exists ? $category->name : 'Add category' }}</h1>
        <a class="btn ghost" href="{{ route('admin.categories.index') }}">‹ All categories</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif
        <div class="row2">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required maxlength="120">
            </div>
            <div class="field">
                <label for="slug">Web address</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" maxlength="60">
                <div class="hint">Used in links, e.g. products?cat=<b>bathtubs</b>. Leave empty to make one from the name.</div>
            </div>
            <div class="field">
                <label for="position">Order in the menu</label>
                <input id="position" name="position" type="number" min="0" value="{{ old('position', $category->position) }}" required>
            </div>
            <div class="field">
                <label for="new_image">Image</label>
                @if ($category->image)<img class="thumb" src="{{ asset($category->image) }}" alt="" style="display:block;margin-bottom:6px">@endif
                <input id="new_image" name="new_image" type="file" accept="image/jpeg,image/png,image/webp">
                <div class="hint">Shown on the products page. JPG, PNG or WebP, up to 4 MB.</div>
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">{{ $category->exists ? 'Save category' : 'Add category' }}</button>
            <a class="btn ghost" href="{{ route('admin.categories.index') }}">Cancel</a>
        </div>
    </form>

    @if ($category->exists)
        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="card"
            onsubmit="return confirm('Delete {{ addslashes($category->name) }} and its sub-categories?')">
            @csrf
            @method('DELETE')
            <h2>Delete category</h2>
            <p class="muted">Only a category without products can be deleted. Its sub-categories are deleted with it.</p>
            <button class="btn danger" type="submit">Delete {{ $category->name }}</button>
        </form>
    @endif
@endsection
