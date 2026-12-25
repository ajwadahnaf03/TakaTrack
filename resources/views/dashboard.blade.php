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

    <div class="grid">
        <div class="card stat">
            <div class="label">Total balance</div>
            <div class="value">@include('partials.money', ['amount' => $balance])</div>
        </div>
        <div class="card stat">
            <div class="label">Income in {{ now()->format('F') }}</div>
            <div class="value income">@include('partials.money', ['amount' => $income])</div>
        </div>
        <div class="card stat">
            <div class="label">Spent in {{ now()->format('F') }}</div>
            <div class="value expense">@include('partials.money', ['amount' => $expense])</div>
        </div>
        <div class="card stat">
            <div class="label">Net this month</div>
            <div class="value">@include('partials.money', ['amount' => $income - $expense, 'signed' => true])</div>
        </div>
    </div>

    {{-- Budget warnings (R8) --}}
    @if ($budgetAlerts->isNotEmpty())
        <div class="alert alert-warning" role="alert">
            <strong>Budget warnings</strong>
            <ul>
                @foreach ($budgetAlerts as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
            <a href="{{ route('budgets.status') }}">See budget progress →</a>
        </div>
    @endif

    {{-- In-app bill reminders (R10) --}}
    @if ($dueBills->isNotEmpty())
        <div class="alert alert-warning" role="alert">
            <strong>Bills to pay</strong>
            <ul>
                @foreach ($dueBills as $bill)
                    <li>{{ $bill->title }}, ৳{{ number_format($bill->amount, 2) }}: {{ lcfirst($bill->dueLabel()) }}</li>
                @endforeach
            </ul>
            <a href="{{ route('bills.index') }}">Go to bills →</a>
        </div>
    @endif

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        <div class="card">
            <h2>Accounts</h2>
            <table>
                @forelse ($accounts as $account)
                    <tr>
                        <td><a href="{{ route('accounts.show', $account) }}">{{ $account->name }}</a> <span class="badge">{{ $account->typeLabel() }}</span></td>
                        <td class="num">@include('partials.money', ['amount' => $account->currentBalance()])</td>
                    </tr>
                @empty
                    <tr><td class="muted">No accounts yet. <a href="{{ route('accounts.create') }}">Add one</a>.</td></tr>
                @endforelse
            </table>
        </div>

        <div class="card">
            <h2>Recent transactions</h2>
            @include('transactions.partials.list', ['transactions' => $recent, 'compact' => true])
            <p style="margin-bottom:0"><a href="{{ route('transactions.index') }}">See all →</a></p>
        </div>
    </div>
@endsection
