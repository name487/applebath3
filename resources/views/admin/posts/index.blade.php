@extends('admin.layout')

@section('title', $type->plural())

@section('content')
    <div class="top">
        <h1>{{ $type->plural() }}</h1>
        <a class="btn" href="{{ route('admin.posts.create', $type->slug()) }}">+ Add {{ $type->singular() }}</a>
    </div>
    <p class="muted">Shown on the <a href="{{ route($type->pageRoute()) }}" target="_blank" rel="noopener">{{ $type->plural() }} page</a>{{ $type === \App\Enums\PostType::News ? ', newest first' : '' }}, and on the home page when "Home page" is ticked (the first 3).</p>

    <div class="card">
        @if ($posts->isEmpty())
            <p class="muted">Nothing yet. The home page hides this section until you add one.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th></th><th>Title</th><th>{{ $type === \App\Enums\PostType::News ? 'Date' : 'Location' }}</th>@if ($type === \App\Enums\PostType::Project)<th class="num">Order</th>@endif<th>Website</th><th>Home page</th></tr></thead>
                    <tbody>
                        @foreach ($posts as $post)
                            <tr>
                                <td><img class="thumb" src="{{ asset($post->image) }}" alt=""></td>
                                <td><a href="{{ route('admin.posts.edit', [$type->slug(), $post]) }}">{{ $post->title }}</a>
                                    <div class="small muted">{{ \Illuminate\Support\Str::limit($post->summary, 80) }}</div></td>
                                <td class="small">{{ $type === \App\Enums\PostType::News ? $post->published_on?->format('j M Y') : $post->location }}</td>
                                @if ($type === \App\Enums\PostType::Project)<td class="num">{{ $post->position }}</td>@endif
                                <td>@if ($post->is_active)<span class="badge confirmed">Shown</span>@else<span class="badge off">Hidden</span>@endif</td>
                                <td>{{ $post->show_on_home && $post->is_active ? 'Yes' : 'No' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
