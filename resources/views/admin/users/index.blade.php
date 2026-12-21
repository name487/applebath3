@extends('admin.layout')

@section('title', 'Staff')

@section('content')
    <div class="top">
        <h1>Staff</h1>
        <a class="btn" href="{{ route('admin.users.create') }}">+ Add staff member</a>
    </div>
    <p class="muted">Everyone listed here can sign in to the admin panel and change anything in it.</p>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Added</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }} @if ($user->is(auth()->user()))<span class="badge">You</span>@endif</td>
                            <td>{{ $user->email }}</td>
                            <td class="small">{{ $user->created_at?->timezone(config('shop.timezone'))->format('j M Y') }}</td>
                            <td>
                                @unless ($user->is(auth()->user()))
                                    <form class="inline" method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Remove {{ $user->email }}? They will no longer be able to sign in.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn danger small" type="submit">Remove</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
