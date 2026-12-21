@if (session('status'))
    <div class="flash" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="form-errors" role="alert">
        <b>Please check the following:</b>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
