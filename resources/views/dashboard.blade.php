@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <h1>Hello, {{ auth()->user()->name }}</h1>
        <div class="actions">
            <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-light">+ Income</a>
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn">+ Expense</a>
        </div>
    </div>

    <section class="hero">
        <div class="hero-main">
            <div class="label">Total balance</div>
            <div class="hero-value">@include('partials.money', ['amount' => $balance])</div>
        </div>
        <dl class="hero-stats">
            <div>
                <dt>@include('partials.icon', ['name' => 'down']) Income in {{ now()->format('F') }}</dt>
                <dd>@include('partials.money', ['amount' => $income])</dd>
            </div>
            <div>
                <dt>@include('partials.icon', ['name' => 'up']) Spent in {{ now()->format('F') }}</dt>
                <dd>@include('partials.money', ['amount' => $expense])</dd>
            </div>
            <div>
                <dt>Net this month</dt>
                <dd>@include('partials.money', ['amount' => $income - $expense])</dd>
            </div>
        </dl>
    </section>

    {{-- Accounts and their balances (R2) --}}
    <div class="account-row">
        @forelse ($accounts as $account)
            <a href="{{ route('accounts.show', $account) }}" class="account-tile">
                <span class="chip {{ ['cash' => 'orange', 'bank' => 'blue', 'wallet' => 'pink'][$account->type] ?? 'grey' }}">@include('partials.icon', ['name' => $account->type])</span>
                <span>
                    <span class="account-name">{{ $account->name }}</span>
                    <strong>@include('partials.money', ['amount' => $account->currentBalance()])</strong>
                </span>
            </a>
        @empty
            <div class="card muted">No accounts yet. <a href="{{ route('accounts.create') }}">Add one</a>.</div>
        @endforelse
    </div>

    <div class="grid two">
        {{-- Budget warnings (R8) --}}
        @if ($budgetAlerts->isNotEmpty())
            <div class="alert alert-warning" role="alert">
                @include('partials.icon', ['name' => 'warning'])
                <div>
                    <strong>Budget warnings</strong>
                    <ul>
                        @foreach ($budgetAlerts as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('budgets.status') }}">See budget progress →</a>
                </div>
            </div>
        @endif

        {{-- In-app bill reminders (R10) --}}
        @if ($dueBills->isNotEmpty())
            <div class="alert alert-warning" role="alert">
                @include('partials.icon', ['name' => 'bills'])
                <div>
                    <strong>Bills to pay</strong>
                    <ul>
                        @foreach ($dueBills as $bill)
                            <li>{{ $bill->title }}, ৳{{ number_format($bill->amount, 2) }}: {{ lcfirst($bill->dueLabel()) }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('bills.index') }}">Go to bills →</a>
                </div>
            </div>
        @endif
    </div>

    <div class="grid two">
        <div class="card">
            <h2>Income and spending, last 6 months</h2>
            @if ($trendChart['series'][0]['values']->sum() + $trendChart['series'][1]['values']->sum() == 0)
                <p class="muted">The chart appears after you add your first income or expense.</p>
            @else
                @include('partials.chart', ['chart' => $trendChart, 'height' => 270,
                    'label' => 'Income and spending per month: '.collect($trendChart['labels'])->map(fn ($m, $i) => $m.' in ৳'.number_format($trendChart['series'][0]['values'][$i]).', out ৳'.number_format($trendChart['series'][1]['values'][$i]))->implode('; ')])
            @endif
        </div>

        <div class="card">
            <h2>Where the money went in {{ now()->format('F') }}</h2>
            @include('reports.partials.categories', ['rows' => $topCategories, 'emptyText' => 'Nothing spent yet this month.'])
            <p class="card-foot"><a href="{{ route('reports.analysis') }}">See the full analysis →</a></p>
        </div>
    </div>

    <div class="card">
        <h2>Recent transactions</h2>
        @include('transactions.partials.list', ['transactions' => $recent, 'compact' => true])
        <p class="card-foot"><a href="{{ route('transactions.index') }}">See all →</a></p>
    </div>
@endsection
