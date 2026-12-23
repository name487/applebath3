@extends('admin.layout')

@section('title', $certificate->exists ? "Edit {$certificate->title}" : 'Add certificate')

@section('content')
    <div class="top">
        <h1>{{ $certificate->exists ? $certificate->title : 'Add certificate' }}</h1>
        <a class="btn ghost" href="{{ route('admin.certificates.index') }}">‹ All certificates</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data"
        action="{{ $certificate->exists ? route('admin.certificates.update', $certificate) : route('admin.certificates.store') }}">
        @csrf
        @if ($certificate->exists)
            @method('PUT')
        @endif
        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $certificate->title) }}" required maxlength="150" placeholder="ISO 9001:2015 Quality Management System">
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Who issued it, the certificate number and how long it is valid.">{{ old('description', $certificate->description) }}</textarea>
        </div>
        <div class="row2">
            <div class="field">
                <label for="new_image">Image {{ $certificate->exists ? '' : '(required)' }}</label>
                @if ($certificate->image)<img src="{{ asset($certificate->image) }}" alt="" style="display:block;max-height:160px;margin-bottom:6px;border:1px solid var(--line);border-radius:6px">@endif
                <input id="new_image" name="new_image" type="file" accept="image/jpeg,image/png,image/webp" @required(! $certificate->exists)>
                <div class="hint">A photo or scan of the certificate. JPG, PNG or WebP, up to 4 MB.{{ $certificate->exists ? ' Choose a file to replace the current one.' : '' }}</div>
            </div>
            <div class="field">
                <label for="new_pdf">PDF (optional)</label>
                @if ($certificate->pdf)
                    <div style="margin-bottom:6px"><a href="{{ asset($certificate->pdf) }}" target="_blank" rel="noopener">Current PDF ↗</a></div>
                @endif
                <input id="new_pdf" name="new_pdf" type="file" accept="application/pdf">
                <div class="hint">Visitors open it by clicking the certificate. Up to 10 MB.</div>
                @if ($certificate->pdf)
                    <label class="check" style="margin-top:6px"><input type="checkbox" name="remove_pdf" value="1"> Remove the PDF</label>
                @endif
            </div>
            <div class="field">
                <label for="position">Order</label>
                <input id="position" name="position" type="number" min="0" max="1000" value="{{ old('position', $certificate->position) }}" required>
                <div class="hint">Lower numbers come first.</div>
            </div>
            <div class="field">
                <label class="check" style="margin-top:28px"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $certificate->is_active))> Show on the website</label>
                <label class="check" style="margin-top:8px"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $certificate->show_on_home))> Also show on the home page</label>
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">{{ $certificate->exists ? 'Save certificate' : 'Add certificate' }}</button>
            <a class="btn ghost" href="{{ route('admin.certificates.index') }}">Cancel</a>
        </div>
    </form>

    @if ($certificate->exists)
        <form method="POST" action="{{ route('admin.certificates.destroy', $certificate) }}" class="card"
            onsubmit="return confirm('Delete {{ addslashes($certificate->title) }}?')">
            @csrf
            @method('DELETE')
            <h2>Delete certificate</h2>
            <p class="muted">It is removed from the website. Uploaded files are deleted too.</p>
            <button class="btn danger" type="submit">Delete certificate</button>
        </form>
    @endif
@endsection
