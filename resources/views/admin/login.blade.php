<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in | AVIVO Admin</title>
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <div class="login">
        <div class="brand">AVIVO</div>
        <form method="POST" action="{{ route('admin.login.store') }}" class="card">
            @csrf
            <h1 style="margin-bottom:14px">Staff sign in</h1>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label></div>
            <button class="btn" type="submit">Sign in</button>
        </form>
    </div>
</body>

</html>
