@extends('layouts.app')
@section('title', 'New transfer')

@section('content')
    <div class="page-head">
        <h1>New transfer</h1>
    </div>

    @if ($accounts->count() < 2)
        <div class="alert alert-error">You need at least two accounts to make a transfer. <a href="{{ route('accounts.create') }}">Add an account</a>.</div>
    @endif

    <div class="card form">
        <form method="POST" action="{{ route('transfers.store') }}">
            @csrf

            @foreach (['from_account_id' => 'From account', 'to_account_id' => 'To account'] as $field => $label)
                <div class="field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" required>
                        <option value="">Choose an account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old($field) === (string) $account->id)>{{ $account->name }} (৳{{ number_format($account->currentBalance(), 2) }})</option>
                        @endforeach
                    </select>
                    @error($field) <div class="error">{{ $message }}</div> @enderror
                </div>
            @endforeach

            <div class="row">
                <div class="field">
                    <label for="amount">Amount (৳)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" type="date" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    @error('date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="note">Note <span class="muted">(optional)</span></label>
                <input id="note" name="note" value="{{ old('note') }}" maxlength="255" placeholder="e.g. cash out from bKash">
                @error('note') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Transfer</button>
                <a href="{{ route('transfers.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
