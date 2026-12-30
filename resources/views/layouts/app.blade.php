<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TakaTrack') · TakaTrack</title>
    @include('partials.head')
    @stack('head')
</head>
@php
    // Menu: heading => [route, active pattern, label, icon, number, what the number means]
    $menu = [
        '' => [['dashboard', 'dashboard', 'Dashboard', 'home']],
        'Money' => [
            ['transactions.index', 'transactions.*', 'Transactions', 'transactions'],
            ['transfers.index', 'transfers.*', 'Transfers', 'transfers'],
            ['accounts.index', 'accounts.*', 'Accounts', 'accounts'],
            ['categories.index', 'categories.*', 'Categories', 'categories'],
            ['recurring.index', 'recurring.*', 'Recurring', 'recurring'],
        ],
        'Plan and share' => [
            ['budgets.index', 'budgets.*', 'Budgets', 'budgets'],
            ['goals.index', 'goals.*', 'Goals', 'goals'],
            ['bills.index', 'bills.*', 'Bills', 'bills', $dueBillCount, 'Bills to pay soon'],
            ['loans.index', 'loans.*', 'Loans', 'loans'],
            ['groups.index', 'groups.*', 'Groups', 'groups'],
        ],
        'Review' => [
            ['reports.monthly', 'reports.*', 'Reports', 'reports'],
            ['recommendations.index', 'recommendations.*', 'Tips', 'tips', $unreadTipCount, 'New recommendations'],
            ['backup.index', 'backup.*', 'Backup', 'backup'],
        ],
    ];
    if (auth()->user()->isAdmin()) {
        $menu['Review'][] = ['admin.dashboard', 'admin.*', 'Admin', 'admin'];
    }
@endphp
<body class="app">
<header class="mobile-bar">
    <a href="{{ route('dashboard') }}" class="brand"><img src="{{ asset('img/logo.svg') }}" alt="" width="28" height="28">Taka<span>Track</span></a>
    <button type="button" class="menu-button" id="menu-button" aria-expanded="false" aria-controls="sidebar" aria-label="Menu">@include('partials.icon', ['name' => 'menu'])</button>
</header>
<div class="backdrop" id="backdrop"></div>

<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="brand"><img src="{{ asset('img/logo.svg') }}" alt="" width="30" height="30">Taka<span>Track</span></a>
    <nav class="nav" aria-label="Main menu">
        @foreach ($menu as $heading => $links)
            @if ($heading) <div class="nav-heading">{{ $heading }}</div> @endif
            @foreach ($links as $link)
                <a href="{{ route($link[0]) }}" @if (request()->routeIs($link[1])) class="active" aria-current="page" @endif>
                    @include('partials.icon', ['name' => $link[3]])
                    {{ $link[2] }}
                    @if (($link[4] ?? 0) > 0)<span class="count" title="{{ $link[5] }}">{{ $link[4] }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="user-menu">
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="name">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" class="logout" title="Log out" aria-label="Log out">@include('partials.icon', ['name' => 'logout'])</button>
        </form>
    </div>
</aside>

<main class="container">
    @include('partials.flash')
    @yield('content')
</main>

<script>
    // Phones: the menu slides in from the left.
    (function () {
        const button = document.getElementById('menu-button');
        function toggle(open) {
            document.body.classList.toggle('menu-open', open);
            button.setAttribute('aria-expanded', open);
        }
        button.addEventListener('click', () => toggle(!document.body.classList.contains('menu-open')));
        document.getElementById('backdrop').addEventListener('click', () => toggle(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggle(false); });
    })();
</script>
@stack('scripts')
</body>
</html>
