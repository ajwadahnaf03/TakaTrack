@extends('layouts.app')
@section('title', 'Settle up')

@section('content')
    <div class="page-head">
        <h1>Settle up: {{ $group->name }}</h1>
        <a href="{{ route('groups.show', $group) }}" class="btn btn-light">Back to group</a>
    </div>

    <div class="card">
        <h2>Who owes whom</h2>
        <div class="table-wrap">
            <table>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td><span class="pay">@include('partials.avatar', ['name' => $payment['from']->user->name]) {{ $payment['from']->displayName() }} <span class="muted">pays</span> @include('partials.avatar', ['name' => $payment['to']->user->name]) {{ $payment['to']->displayName() }}</span></td>
                            <td class="num"><strong>@include('partials.money', ['amount' => $payment['amount']])</strong></td>
                            <td>
                                <div class="actions">
                                    <form method="POST" action="{{ route('groups.settlements.store', $group) }}" class="inline" onsubmit="return confirm('Was this full amount paid?')">
                                        @csrf
                                        <input type="hidden" name="from_member_id" value="{{ $payment['from']->id }}">
                                        <input type="hidden" name="to_member_id" value="{{ $payment['to']->id }}">
                                        <input type="hidden" name="amount" value="{{ number_format($payment['amount'], 2, '.', '') }}">
                                        <input type="hidden" name="date" value="{{ today()->toDateString() }}">
                                        <button type="submit" class="btn btn-sm">Mark as paid</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="muted">Everyone is settled up.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments !== [])
            <p class="muted" style="margin-bottom:0">Debts are combined, so the group needs fewer payments.</p>
        @endif
    </div>

    @if ($payments !== [])
        <div class="card form">
            <h2>Record a part payment</h2>
            <form method="POST" action="{{ route('groups.settlements.store', $group) }}">
                @csrf
                <div class="row">
                    @foreach (['from_member_id' => ['Who paid', $payments[0]['from']->id], 'to_member_id' => ['Who received it', $payments[0]['to']->id]] as $field => [$label, $default])
                        <div class="field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <select id="{{ $field }}" name="{{ $field }}" required>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) old($field, $default) === (string) $member->id)>{{ $member->displayName() }}</option>
                                @endforeach
                            </select>
                            @error($field) <div class="error">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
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
                <button type="submit" class="btn">Record payment</button>
            </form>
        </div>
    @endif

    <div class="card">
        <h2>Payments</h2>
        <div class="table-wrap">
            <table>
                <tbody>
                    @forelse ($settlements as $settlement)
                        <tr>
                            <td class="muted" style="white-space:nowrap">{{ $settlement->date->format('d M Y') }}</td>
                            <td>{{ $settlement->fromMember->displayName() }} → {{ $settlement->toMember->displayName() }}</td>
                            <td class="num">@include('partials.money', ['amount' => $settlement->amount])</td>
                            <td>
                                <div class="actions">
                                    <form method="POST" action="{{ route('groups.settlements.destroy', [$group, $settlement]) }}" class="inline" onsubmit="return confirm('Delete this payment? The debt opens again.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="muted">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $settlements->links() }}
    </div>
@endsection
