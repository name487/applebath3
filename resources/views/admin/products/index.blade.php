@extends('admin.layout')

@section('title', 'Products')

@section('content')
    <div class="top">
        <h1>Products</h1>
        <a class="btn" href="{{ route('admin.products.create') }}">+ Add product</a>
    </div>

    <form class="filters" method="GET" action="{{ route('admin.products.index') }}" role="search">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name or web address" aria-label="Search products">
        <select name="category" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'category']))
            <a class="btn ghost" href="{{ route('admin.products.index') }}">Clear</a>
        @endif
    </form>

    <div class="card">
        @if ($products->isEmpty())
            <p class="muted">No products found.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th></th><th>Name</th><th>Category</th><th class="num">Price</th><th>On website</th><th class="num">Order</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>@if ($product->images)<img class="thumb" src="{{ asset($product->images[0]) }}" alt="">@endif</td>
                                <td><a href="{{ route('admin.products.edit', $product) }}"><b>{{ $product->name }}</b></a><div class="small muted">{{ $product->slug }}</div></td>
                                <td>{{ $product->category->name }}</td>
                                <td class="num">
                                    @if ($product->hasPrice())
                                        {{ count($product->prices) > 1 ? 'From ' : '' }}{{ \App\Support\Money::format(min($product->prices)) }}
                                    @else
                                        <span class="muted">On request</span>
                                    @endif
                                </td>
                                <td>@if ($product->is_active)<span class="badge confirmed">Shown</span>@else<span class="badge off">Hidden</span>@endif</td>
                                <td class="num">{{ $product->position }}</td>
                                <td class="actions">
                                    <a class="btn ghost small" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                    @if ($product->is_active)
                                        <a class="btn ghost small" href="{{ route('product', ['id' => $product->slug]) }}" target="_blank" rel="noopener">View</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $products->links() }}
        @endif
    </div>
@endsection
