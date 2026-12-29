<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in | AVIVO Admin</title>
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <div class="login-page">
        <div class="login-art">
            <img src="{{ asset('images/brand/avivo-logo.png') }}" alt="AVIVO">
            <div>
                <h2>Run the AVIVO store from one place.</h2>
                <p>Orders, payments and deliveries, products and prices, and everything on the website.</p>
            </div>
            <small style="color:#8fa29b">Apple Thermo Sanitation Pvt Ltd</small>
        </div>
        <div class="login-form">
            <form method="POST" action="{{ route('admin.login.store') }}" class="login">
                @csrf
        @formguard
                <h1>Staff sign in</h1>
                <p class="lead">Welcome back. Sign in to the admin panel.</p>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@company.com">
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
    </div>
</body>

</html>
