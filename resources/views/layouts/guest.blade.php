<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') · TakaTrack</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="auth">
    <span class="brand">Taka<span>Track</span></span>
    <p class="tag">Know where your money goes each month.</p>
    @include('partials.flash')
    <div class="card">
        @yield('content')
    </div>
</main>
</body>
</html>
