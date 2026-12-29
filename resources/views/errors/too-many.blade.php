<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Please wait | AVIVO</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f6f5f2; color: #22302b; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        main { max-width: 460px; background: #fff; border-radius: 14px; padding: 32px; box-shadow: 0 8px 30px rgba(0, 0, 0, .08); text-align: center; }
        h1 { font-size: 22px; margin: 0 0 10px; }
        p { line-height: 1.6; color: #4a5751; }
        a { color: #b07a18; font-weight: 600; }
    </style>
</head>

<body>
    <main>
        <h1>Please wait a moment</h1>
        <p>{{ $message ?? 'Too many attempts. Please wait a minute and try again.' }}</p>
        <p><a href="{{ url('/') }}">Back to the website</a></p>
    </main>
</body>

</html>
