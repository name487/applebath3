@extends('admin.layout')

@section('title', $post->exists ? "Edit {$post->title}" : 'Add '.$type->singular())

@section('content')
    @php($isNews = $type === \App\Enums\PostType::News)
    <div class="top">
        <h1>{{ $post->exists ? $post->title : 'Add '.$type->singular() }}</h1>
        <a class="btn ghost" href="{{ route('admin.posts.index', $type->slug()) }}">‹ All {{ strtolower($type->plural()) }}</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data"
        action="{{ $post->exists ? route('admin.posts.update', [$type->slug(), $post]) : route('admin.posts.store', $type->slug()) }}">
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif
        <div class="row2">
            <div class="field">
                <label for="title">Title</label>
                <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $post->title) }}"
                    placeholder="{{ $isNews ? 'AVIVO at Acetech Mumbai 2026' : 'The Taj Lands End, Mumbai' }}">
            </div>
            @if ($isNews)
                <div class="field">
                    <label for="published_on">Date</label>
                    <input id="published_on" name="published_on" type="date" required value="{{ old('published_on', $post->published_on?->format('Y-m-d')) }}">
                    <div class="hint">News is listed newest first.</div>
                </div>
            @else
                <div class="field">
                    <label for="location">Location</label>
                    <input id="location" name="location" type="text" maxlength="100" value="{{ old('location', $post->location) }}" placeholder="Bandra, Mumbai">
                </div>
            @endif
        </div>
        <div class="field">
            <label for="summary">{{ $isNews ? 'Text' : 'Description' }}</label>
            <textarea id="summary" name="summary" rows="3" maxlength="1000"
                placeholder="{{ $isNews ? 'A short news item about the company, a new product, an event or an offer.' : 'What was supplied, for example 24 Cosmo bathtubs and 6 steam rooms.' }}">{{ old('summary', $post->summary) }}</textarea>
        </div>
        <div class="row2">
            <div class="field">
                <label for="new_image">Picture {{ $post->exists ? '' : '(required)' }}</label>
                @if ($post->image)<img src="{{ asset($post->image) }}" alt="" style="display:block;max-height:150px;margin-bottom:6px;border-radius:6px;border:1px solid var(--line)">@endif
                <input id="new_image" name="new_image" type="file" accept="image/jpeg,image/png,image/webp" @required(! $post->exists)>
                <div class="hint">JPG, PNG or WebP, up to 4 MB. A landscape picture works best.</div>
            </div>
            <div class="field">
                <label for="link">"Read more" link (optional)</label>
                <input id="link" name="link" type="text" maxlength="255" value="{{ old('link', $post->link) }}" placeholder="https://… or /products?cat=bathtubs">
                <div class="hint">For example a newspaper article, a video or a product page.</div>
            </div>
            @unless ($isNews)
                <div class="field">
                    <label for="position">Order</label>
                    <input id="position" name="position" type="number" min="0" max="1000" required value="{{ old('position', $post->position) }}">
                    <div class="hint">Lower numbers come first.</div>
                </div>
            @else
                <input type="hidden" name="position" value="{{ old('position', $post->position ?? 0) }}">
            @endunless
            <div class="field">
                <label class="check" style="margin-top:28px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $post->is_active))> Show on the website</label>
                <label class="check" style="margin-top:8px"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $post->show_on_home))> Also show on the home page</label>
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">{{ $post->exists ? 'Save' : 'Add '.$type->singular() }}</button>
            <a class="btn ghost" href="{{ route('admin.posts.index', $type->slug()) }}">Cancel</a>
        </div>
    </form>

    @if ($post->exists)
        <form method="POST" action="{{ route('admin.posts.destroy', [$type->slug(), $post]) }}" class="card" onsubmit="return confirm('Delete {{ addslashes($post->title) }}?')">
            @csrf
            @method('DELETE')
            <h2>Delete {{ $type->singular() }}</h2>
            <p class="muted">It is removed from the website. An uploaded picture is deleted too.</p>
            <button class="btn danger" type="submit">Delete</button>
        </form>
    @endif
@endsection
