@extends('layouts.app')
@section('title', $account->exists ? 'Edit account' : 'New account')

@section('content')
    <div class="page-head">
        <h1>{{ $account->exists ? 'Edit account' : 'New account' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $account->exists ? route('accounts.update', $account) : route('accounts.store') }}">
            @csrf
            @if ($account->exists) @method('PUT') @endif

            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $account->name) }}" required maxlength="60" placeholder="e.g. bKash, DBBL savings" autofocus>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="type">Type</label>
                <select id="type" name="type">
                    @foreach (\App\Models\Account::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $account->type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="opening_balance">Opening balance (৳)</label>
                <input id="opening_balance" name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance', $account->opening_balance) }}" required>
                <div class="hint">How much was in this account before you started using TakaTrack.</div>
                @error('opening_balance') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('accounts.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
