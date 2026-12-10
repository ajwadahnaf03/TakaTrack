@extends('layouts.app')
@section('title', 'Transactions')

@php
    $current = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01');
@endphp

@section('content')
    <div class="page-head">
        <h1>Transactions</h1>
        <div class="actions">
            <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-light">+ Income</a>
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn">+ Expense</a>
        </div>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('transactions.index', ['month' => $current->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
            <form method="GET" class="inline">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" style="padding:5px 8px;border:1px solid var(--border);border-radius:8px;font:inherit">
            </form>
            <a class="btn btn-light btn-sm" href="{{ route('transactions.index', ['month' => $current->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
        </div>
        <div>
            <span class="income">In ৳{{ number_format($income, 2) }}</span> ·
            <span class="expense">Out ৳{{ number_format($expense, 2) }}</span> ·
            <strong>Net @include('partials.money', ['amount' => $income - $expense, 'signed' => true])</strong>
        </div>
    </div>

    {{-- Search and filter form (R5) goes here. --}}

    <div class="card">
        @include('transactions.partials.list', ['transactions' => $transactions])
        {{ $transactions->links() }}
    </div>
@endsection
