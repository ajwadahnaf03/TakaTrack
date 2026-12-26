@extends('layouts.app')
@section('title', 'Loans and debts')

@section('content')
    <div class="page-head">
        <h1>Loans and debts</h1>
        <a href="{{ route('loans.create') }}" class="btn">+ New loan</a>
    </div>

    <div class="grid">
        <div class="card stat">
            <div class="label">Others owe you</div>
            <div class="value income">@include('partials.money', ['amount' => $toReceive])</div>
        </div>
        <div class="card stat">
            <div class="label">You owe others</div>
            <div class="value expense">@include('partials.money', ['amount' => $toPay])</div>
        </div>
    </div>

    @if ($overdueCount > 0)
        <div class="alert alert-warning" role="alert">{{ $overdueCount }} {{ str('loan')->plural($overdueCount) }} {{ $overdueCount === 1 ? 'is' : 'are' }} overdue.</div>
    @endif

    <div class="card">
        <h2>Open</h2>
        @include('loans.partials.list', ['loans' => $open, 'emptyText' => 'Nothing open. Add money you lent to a friend or borrowed from someone.'])
    </div>

    @if ($closed->isNotEmpty())
        <div class="card">
            <h2>Fully repaid</h2>
            @include('loans.partials.list', ['loans' => $closed])
        </div>
    @endif
@endsection
