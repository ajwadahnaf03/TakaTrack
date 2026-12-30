@extends('layouts.app')
@section('title', 'Loans and debts')

@section('content')
    <div class="page-head">
        <h1>Loans and debts</h1>
        <a href="{{ route('loans.create') }}" class="btn">+ New loan</a>
    </div>

    <div class="grid">
        <div class="card stat with-icon">
            <span class="chip teal">@include('partials.icon', ['name' => 'down'])</span>
            <div>
                <div class="label">Others owe you</div>
                <div class="value income">@include('partials.money', ['amount' => $toReceive])</div>
            </div>
        </div>
        <div class="card stat with-icon">
            <span class="chip pink">@include('partials.icon', ['name' => 'up'])</span>
            <div>
                <div class="label">You owe others</div>
                <div class="value expense">@include('partials.money', ['amount' => $toPay])</div>
            </div>
        </div>
    </div>

    @if ($overdueCount > 0)
        <div class="alert alert-warning" role="alert">@include('partials.icon', ['name' => 'warning'])<div>{{ $overdueCount }} {{ str('loan')->plural($overdueCount) }} {{ $overdueCount === 1 ? 'is' : 'are' }} overdue.</div></div>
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
