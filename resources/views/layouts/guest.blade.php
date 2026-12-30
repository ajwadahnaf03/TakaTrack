<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') · TakaTrack</title>
    @include('partials.head')
</head>
<body class="guest">
<section class="welcome">
    <span class="brand"><img src="{{ asset('img/logo.svg') }}" alt="" width="34" height="34">Taka<span>Track</span></span>
    <div class="welcome-text">
        <p class="headline">Know where your money goes each month.</p>
        <ul>
            <li>@include('partials.icon', ['name' => 'accounts']) Cash, bank and mobile wallet in one place</li>
            <li>@include('partials.icon', ['name' => 'budgets']) Budgets that warn you before you overspend</li>
            <li>@include('partials.icon', ['name' => 'groups']) Shared bills split fairly with your flatmates</li>
        </ul>
    </div>
    <span class="big-taka" aria-hidden="true">৳</span>
</section>
<main class="auth">
    <div class="auth-box">
        @include('partials.flash')
        @yield('content')
    </div>
</main>
</body>
</html>
