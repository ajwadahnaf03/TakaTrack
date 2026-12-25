@extends('layouts.app')
@section('title', $account->name)

@section('content')
    <div class="page-head">
        <h1>{{ $account->name }} <span class="badge">{{ $account->typeLabel() }}</span></h1>
        <div class="actions">
            <a href="{{ route('accounts.edit', $account) }}" class="btn btn-light">Edit</a>
            <a href="{{ route('transactions.create') }}" class="btn">+ Transaction</a>
        </div>
    </div>

    <div class="grid">
        <div class="card stat">
            <div class="label">Current balance</div>
            <div class="value">@include('partials.money', ['amount' => $account->currentBalance()])</div>
        </div>
        <div class="card stat">
            <div class="label">Opening balance</div>
            <div class="value muted">@include('partials.money', ['amount' => $account->opening_balance])</div>
        </div>
        <div class="card stat">
            <div class="label">Transfers in and out</div>
            <div class="value">@include('partials.money', ['amount' => $account->transfersIn()->sum('amount') - $account->transfersOut()->sum('amount'), 'signed' => true])</div>
        </div>
        <div class="card stat">
            <div class="label">Put into savings goals</div>
            <div class="value">@include('partials.money', ['amount' => $account->goalContributions()->sum('amount')])</div>
        </div>
    </div>

    <div class="card">
        <h2>Transactions</h2>
        @include('transactions.partials.list', ['transactions' => $transactions, 'hideAccount' => true])
        {{ $transactions->links() }}
    </div>
@endsection
