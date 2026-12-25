@extends('layouts.app')
@section('title', $goal->title)

@section('content')
    <div class="page-head">
        <h1>{{ $goal->title }} @if ($goal->isReached()) <span class="badge ok">Reached</span> @endif</h1>
        <div class="actions">
            <a href="{{ route('goals.edit', $goal) }}" class="btn btn-light">Edit</a>
            <form method="POST" action="{{ route('goals.destroy', $goal) }}" class="inline" onsubmit="return confirm('Delete this goal? Its savings go back to your accounts.')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        @include('goals.partials.progress', ['goal' => $goal])
    </div>

    <div class="card form">
        <h2>Add a contribution</h2>
        <form method="POST" action="{{ route('goals.contributions.store', $goal) }}">
            @csrf
            <div class="field">
                <label for="account_id">From account</label>
                <select id="account_id" name="account_id" required>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->name }} (৳{{ number_format($account->currentBalance(), 2) }})</option>
                    @endforeach
                </select>
                <div class="hint">The money leaves this account's balance, but it isn't counted as an expense.</div>
                @error('account_id') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="row">
                <div class="field">
                    <label for="amount">Amount (৳)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" type="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    @error('date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
            <button type="submit" class="btn">Add</button>
        </form>
    </div>

    <div class="card table-wrap">
        <h2>Contributions</h2>
        <table>
            <tbody>
                @forelse ($contributions as $contribution)
                    <tr>
                        <td class="muted">{{ $contribution->date->format('d M Y') }}</td>
                        <td>{{ $contribution->account->name }}</td>
                        <td class="num">@include('partials.money', ['amount' => $contribution->amount])</td>
                        <td>
                            <div class="actions">
                                <form method="POST" action="{{ route('goals.contributions.destroy', [$goal, $contribution]) }}" class="inline" onsubmit="return confirm('Remove this contribution? The money goes back to the account.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="muted">No contributions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
