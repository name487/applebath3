@extends('admin.layout')

@section('title', $banner->exists ? 'Edit slide' : 'Add slide')

@section('content')
    <div class="top">
        <h1>{{ $banner->exists ? 'Edit slide' : 'Add slide' }}</h1>
        <a class="btn ghost" href="{{ route('admin.banners.index') }}">‹ All slides</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data"
        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
        @csrf
        @if ($banner->exists)
            @method('PUT')
        @endif
        <div class="field">
            <label for="new_image">Picture {{ $banner->exists ? '' : '(required)' }}</label>
            @if ($banner->image)<img src="{{ asset($banner->image) }}" alt="" style="display:block;width:100%;max-width:560px;aspect-ratio:21/9;object-fit:cover;margin-bottom:6px;border-radius:8px">@endif
            <input id="new_image" name="new_image" type="file" accept="image/jpeg,image/png,image/webp" @required(! $banner->exists)>
            <div class="hint">A wide picture, about 1920 × 800 pixels. JPG, PNG or WebP, up to 6 MB. The text sits on the left, so keep that side calm.</div>
        </div>
        <div class="row2">
            <div class="field">
                <label for="label">Small label above the heading</label>
                <input id="label" name="label" type="text" maxlength="60" value="{{ old('label', $banner->label) }}" placeholder="Avivo Bathtubs">
            </div>
            <div class="field">
                <label for="heading">Heading</label>
                <input id="heading" name="heading" type="text" maxlength="120" required value="{{ old('heading', $banner->heading) }}" placeholder="The Purest Form of Bathing Luxury">
            </div>
        </div>
        <div class="field">
            <label for="text">Text</label>
            <input id="text" name="text" type="text" maxlength="250" value="{{ old('text', $banner->text) }}" placeholder="Built-in, corner, round and free standing acrylic bathtubs.">
        </div>
        <div class="row2">
            <div class="field">
                <label for="button_text">Button text</label>
                <input id="button_text" name="button_text" type="text" maxlength="40" value="{{ old('button_text', $banner->button_text) }}">
            </div>
            <div class="field">
                <label for="button_link">Button link</label>
                <input id="button_link" name="button_link" type="text" maxlength="255" value="{{ old('button_link', $banner->button_link) }}" placeholder="/products?cat=bathtubs">
                <div class="hint">A page on this site starting with / , or a full address. Leave both empty for no button.</div>
            </div>
            <div class="field">
                <label for="position">Order</label>
                <input id="position" name="position" type="number" min="0" max="1000" required value="{{ old('position', $banner->position) }}">
                <div class="hint">Lower numbers come first. The first slide's heading is the page's main heading.</div>
            </div>
            <div class="field">
                <label class="check" style="margin-top:28px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> Show on the website</label>
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">{{ $banner->exists ? 'Save slide' : 'Add slide' }}</button>
            <a class="btn ghost" href="{{ route('admin.banners.index') }}">Cancel</a>
        </div>
    </form>

    @if ($banner->exists)
        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="card" onsubmit="return confirm('Delete this slide?')">
            @csrf
            @method('DELETE')
            <h2>Delete slide</h2>
            <p class="muted">It is removed from the home page. An uploaded picture is deleted too.</p>
            <button class="btn danger" type="submit">Delete slide</button>
        </form>
    @endif
@endsection
