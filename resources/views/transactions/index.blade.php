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
        @if ($searching)
            <strong>Search results: {{ $transactions->total() }} {{ Str::plural('entry', $transactions->total()) }}</strong>
        @else
            <div class="actions">
                <a class="btn btn-light btn-sm" href="{{ route('transactions.index', ['month' => $current->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
                <form method="GET" class="inline">
                    <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" style="padding:5px 8px;border:1px solid var(--border);border-radius:8px;font:inherit">
                </form>
                <a class="btn btn-light btn-sm" href="{{ route('transactions.index', ['month' => $current->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
            </div>
        @endif
        <div>
            <span class="income">In ৳{{ number_format($income, 2) }}</span> ·
            <span class="expense">Out ৳{{ number_format($expense, 2) }}</span> ·
            <strong>Net @include('partials.money', ['amount' => $income - $expense, 'signed' => true])</strong>
        </div>
    </div>

    <details class="card" @if ($searching || $errors->any()) open @endif>
        <summary style="cursor:pointer;font-weight:600">Search and filter</summary>
        <form method="GET" action="{{ route('transactions.index') }}" style="margin-top:16px">
            {{-- Keeps the chosen month when only the sorting changes. --}}
            <input type="hidden" name="month" value="{{ $month }}">
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0 16px">
                <div class="field">
                    <label for="q">Keyword</label>
                    <input id="q" name="q" value="{{ $input['q'] ?? '' }}" maxlength="100" placeholder="Note or category">
                </div>
                <div class="field">
                    <label for="type">Type</label>
                    <select id="type" name="type">
                        <option value="">Income and expense</option>
                        @foreach (\App\Models\Transaction::TYPES as $type)
                            <option value="{{ $type }}" @selected(($input['type'] ?? '') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id">
                        <option value="">All categories</option>
                        @include('categories.partials.options', ['selected' => $input['category_id'] ?? ''])
                    </select>
                </div>
                <div class="field">
                    <label for="account_id">Account</label>
                    <select id="account_id" name="account_id">
                        <option value="">All accounts</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(($input['account_id'] ?? '') === (string) $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach (['from' => ['From date', 'date'], 'to' => ['To date', 'date'], 'min' => ['Lowest amount (৳)', 'number'], 'max' => ['Highest amount (৳)', 'number']] as $field => [$label, $inputType])
                    <div class="field">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $inputType }}" @if ($inputType === 'number') step="0.01" min="0" @endif value="{{ $input[$field] ?? '' }}">
                        @error($field) <div class="error">{{ $message }}</div> @enderror
                    </div>
                @endforeach
                <div class="field">
                    <label for="sort">Sort by</label>
                    <select id="sort" name="sort">
                        @foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'highest' => 'Highest amount', 'lowest' => 'Lowest amount'] as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Search</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-light">Clear</a>
                <span class="muted">Leave the dates empty to search all months.</span>
            </div>
        </form>
    </details>

    <div class="card">
        @include('transactions.partials.list', ['transactions' => $transactions, 'emptyText' => $searching ? 'Nothing matches these filters.' : null])
        {{ $transactions->links() }}
    </div>
@endsection
