<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Test' }}</title>
    <style>
        body { font-family: sans-serif; padding: 2rem; }
        h1 { color: #2a2769; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>Serial: {{ $serial }}</p>
</body>
</html>
