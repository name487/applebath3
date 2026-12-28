@extends('admin.layout')

@section('title', 'Certificates')

@section('content')
    <div class="top">
        <h1>Certificates</h1>
        <a class="btn" href="{{ route('admin.certificates.create') }}">+ Add certificate</a>
    </div>
    <p class="muted">Shown on the <a href="{{ route('certificates') }}" target="_blank" rel="noopener">Certificates page</a>, and on the home page when "Home page" is ticked (the first 4).</p>

    <div class="card">
        @if ($certificates->isEmpty())
            <p class="muted">No certificates yet. The Certificates page is empty until you add one.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th></th><th>Certificate</th><th class="num">Order</th><th>PDF</th><th>Website</th><th>Home page</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($certificates as $certificate)
                            <tr>
                                <td><img class="thumb" src="{{ asset($certificate->image) }}" alt=""></td>
                                <td><a href="{{ route('admin.certificates.edit', $certificate) }}">{{ $certificate->title }}</a>
                                    <div class="small muted">{{ \Illuminate\Support\Str::limit($certificate->description, 90) }}</div></td>
                                <td class="num">{{ $certificate->position }}</td>
                                <td>@if ($certificate->pdf)<a href="{{ asset($certificate->pdf) }}" target="_blank" rel="noopener">Open ↗</a>@else <span class="muted">—</span>@endif</td>
                                <td>@if ($certificate->is_active)<span class="badge confirmed">Shown</span>@else<span class="badge off">Hidden</span>@endif</td>
                                <td>{{ $certificate->show_on_home && $certificate->is_active ? 'Yes' : 'No' }}</td>
                                <td class="num">
                                    <form method="POST" action="{{ route('admin.certificates.duplicate', $certificate) }}">
                                        @csrf
                                        <button class="btn ghost small" type="submit" title="Show this certificate once more on the website">Duplicate</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
