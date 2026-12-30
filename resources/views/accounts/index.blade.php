@extends('layouts.app')
@section('title', 'Accounts')

@section('content')
    <div class="page-head">
        <h1>Accounts</h1>
        <a href="{{ route('accounts.create') }}" class="btn">+ New account</a>
    </div>

    <div class="card stat with-icon">
        <span class="chip teal">@include('partials.icon', ['name' => 'accounts'])</span>
        <div>
            <div class="label">Total across all accounts</div>
            <div class="value">@include('partials.money', ['amount' => $total])</div>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Account</th><th>Type</th><th class="num">Opening</th><th class="num">Current balance</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr>
                        <td><span class="with-chip"><span class="chip {{ ['cash' => 'orange', 'bank' => 'blue', 'wallet' => 'pink'][$account->type] ?? 'grey' }}">@include('partials.icon', ['name' => $account->type])</span><a href="{{ route('accounts.show', $account) }}">{{ $account->name }}</a></span></td>
                        <td><span class="badge">{{ $account->typeLabel() }}</span></td>
                        <td class="num muted">@include('partials.money', ['amount' => $account->opening_balance])</td>
                        <td class="num"><strong>@include('partials.money', ['amount' => $account->currentBalance()])</strong></td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('accounts.edit', $account) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('accounts.destroy', $account) }}" class="inline" onsubmit="return confirm('Delete the account “{{ $account->name }}”?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No accounts yet. Add your cash, bank or bKash/Nagad wallet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
