@extends('admin.layout')

@section('title', 'Home banner')

@section('content')
    <div class="top">
        <h1>Home banner</h1>
        <a class="btn" href="{{ route('admin.banners.create') }}">+ Add slide</a>
    </div>
    <p class="muted">The slides at the top of the <a href="{{ route('home') }}" target="_blank" rel="noopener">home page</a>. They change every few seconds, in this order.</p>

    <div class="card">
        @if ($banners->isEmpty())
            <p class="muted">No slides yet. The home page starts with the next section until you add one.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th></th><th>Slide</th><th>Button</th><th class="num">Order</th><th>Website</th></tr></thead>
                    <tbody>
                        @foreach ($banners as $banner)
                            <tr>
                                <td><img src="{{ asset($banner->image) }}" alt="" style="width:110px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--line)"></td>
                                <td><a href="{{ route('admin.banners.edit', $banner) }}">{{ $banner->heading }}</a>
                                    <div class="small muted">{{ $banner->label }}</div></td>
                                <td class="small">@if ($banner->button_text){{ $banner->button_text }} → {{ $banner->button_link }}@else<span class="muted">—</span>@endif</td>
                                <td class="num">{{ $banner->position }}</td>
                                <td>@if ($banner->is_active)<span class="badge confirmed">Shown</span>@else<span class="badge off">Hidden</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
