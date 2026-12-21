@extends('admin.layout')

@section('title', 'Categories')

@section('content')
    <div class="top">
        <h1>Categories</h1>
        <a class="btn" href="{{ route('admin.categories.create') }}">+ Add category</a>
    </div>
    <p class="muted">Categories and sub-categories make up the Products menu and the filters on the products page, in the order shown here.</p>

    @foreach ($categories as $category)
        <section class="card">
            <div class="top" style="margin-bottom:10px">
                <div class="actions">
                    @if ($category->image)<img class="thumb" src="{{ asset($category->image) }}" alt="">@endif
                    <div>
                        <h2 style="margin:0">{{ $category->name }}</h2>
                        <div class="small muted">{{ $category->slug }} · {{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</div>
                    </div>
                </div>
                <div class="actions">
                    <a class="btn ghost small" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                    <a class="btn ghost small" href="{{ route('admin.subcategories.create', ['category' => $category->id]) }}">+ Sub-category</a>
                    <a class="btn ghost small" href="{{ route('admin.products.index', ['category' => $category->id]) }}">Products</a>
                </div>
            </div>
            @if ($category->subcategories->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Sub-category</th><th>Lists</th><th class="num">Order</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($category->subcategories as $sub)
                                <tr>
                                    <td><b>{{ $sub->name }}</b><div class="small muted">{{ $sub->slug }}</div></td>
                                    <td class="small">
                                        @php
                                            $rules = array_filter([
                                                $sub->match_shapes ? 'Shapes: '.collect($sub->match_shapes)->map(fn ($s) => config("shop.shapes.$s", $s))->implode(', ') : null,
                                                $sub->match_series ? 'Options: '.collect($sub->match_series)->map(fn ($s) => config("shop.series.$s.name", $s))->implode(', ') : null,
                                            ]);
                                        @endphp
                                        {{ $rules ? implode(' · ', $rules) : 'Products of type “'.$sub->name.'” and products picked by hand' }}
                                    </td>
                                    <td class="num">{{ $sub->position }}</td>
                                    <td><a class="btn ghost small" href="{{ route('admin.subcategories.edit', $sub) }}">Edit</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
@endsection
