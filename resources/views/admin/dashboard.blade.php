@extends('layouts.app')
@section('title', 'Admin')

@section('content')
    <div class="page-head">
        <h1>Admin</h1>
    </div>
    @include('admin.tabs')

    <div class="grid">
        <div class="card stat with-icon">
            <span class="chip blue">@include('partials.icon', ['name' => 'groups'])</span>
            <div><div class="label">Users</div><div class="value">{{ number_format($users) }}</div></div>
        </div>
        <div class="card stat with-icon">
            <span class="chip teal">@include('partials.icon', ['name' => 'user-new'])</span>
            <div><div class="label">New this month</div><div class="value">{{ number_format($newUsers) }}</div></div>
        </div>
        <div class="card stat with-icon">
            <span class="chip violet">@include('partials.icon', ['name' => 'active'])</span>
            <div><div class="label">Added a transaction in the last 30 days</div><div class="value">{{ number_format($activeUsers) }}</div></div>
        </div>
        <div class="card stat with-icon">
            <span class="chip pink">@include('partials.icon', ['name' => 'blocked'])</span>
            <div><div class="label">Blocked</div><div class="value">{{ number_format($blocked) }}</div></div>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr))">
        @foreach (['New users per month' => $userChart, 'Transactions added per month' => $entryChart] as $title => $chart)
            <div class="card">
                <h2>{{ $title }}</h2>
                @include('partials.chart', ['chart' => $chart, 'height' => 220,
                    'label' => $title.': '.collect($chart['labels'])->zip($chart['series'][0]['values'])->map(fn ($pair) => $pair[0].' '.$pair[1])->implode(', ')])
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2>Everything in the system</h2>
        <p class="muted">Only counts are shown. Amounts and notes of users are private.</p>
        <table>
            @foreach ($counts as $name => $count)
                <tr><td>{{ $name }}</td><td class="num">{{ number_format($count) }}</td></tr>
            @endforeach
        </table>
    </div>
@endsection
