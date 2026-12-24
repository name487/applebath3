@extends('admin.layout')

@section('title', 'Option sets')

@section('content')
    <div class="top">
        <h1>Option sets</h1>
        <a class="btn" href="{{ route('admin.option-sets.create') }}">+ Add option set</a>
    </div>
    <p class="muted">The choices a product page offers, such as massage packages or models, with their features and which price each one uses. A product picks its set under Prices.</p>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Option set</th><th>On the website</th><th>Choices</th><th class="num">Products</th></tr></thead>
                <tbody>
                    @foreach ($sets as $set)
                        <tr>
                            <td><a href="{{ route('admin.option-sets.edit', $set) }}">{{ $set->name }}</a><div class="small muted">{{ $set->slug }}</div></td>
                            <td>{{ $set->display_name }}</td>
                            <td class="small">{{ collect($set->options)->pluck('name')->implode(', ') }}</td>
                            <td class="num">{{ $usage[$set->slug] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
