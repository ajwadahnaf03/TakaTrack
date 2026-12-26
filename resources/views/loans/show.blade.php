@extends('layouts.app')
@section('title', $loan->person_name)

@section('content')
    <div class="page-head">
        <h1>{{ $loan->direction === 'lent' ? 'You lent to' : 'You borrowed from' }} {{ $loan->person_name }}
            @if ($loan->isOverdue()) <span class="badge reached">Overdue</span> @endif
            @if ($loan->status === \App\Models\DebtLoan::CLOSED) <span class="badge ok">Fully repaid</span> @endif
        </h1>
        <div class="actions">
            <a href="{{ route('loans.edit', $loan) }}" class="btn btn-light">Edit</a>
            <form method="POST" action="{{ route('loans.destroy', $loan) }}" class="inline" onsubmit="return confirm('Delete this loan and its repayments?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div>
            <strong>@include('partials.money', ['amount' => $loan->remaining()]) left</strong>
            <span class="muted">of @include('partials.money', ['amount' => $loan->principal]) (@include('partials.money', ['amount' => $loan->repaid()]) repaid)</span>
        </div>
        <div class="progress" role="progressbar" aria-label="Repaid" aria-valuenow="{{ floor($loan->progress()) }}" aria-valuemin="0" aria-valuemax="100">
            <span style="width: {{ $loan->progress() }}%"></span>
        </div>
        <div class="muted">{{ $loan->due_date ? 'Due '.$loan->due_date->format('d M Y').'.' : 'No due date.' }} {{ $loan->note }}</div>
    </div>

    @if ($loan->status === \App\Models\DebtLoan::OPEN)
        <div class="card form">
            <h2>Add a repayment</h2>
            <form method="POST" action="{{ route('loans.repayments.store', $loan) }}">
                @csrf
                <div class="row">
                    <div class="field">
                        <label for="amount">Amount (৳)</label>
                        <input id="amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $loan->remaining() }}" value="{{ old('amount') }}" required>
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
    @endif

    <div class="card table-wrap">
        <h2>Repayments</h2>
        <table>
            <tbody>
                @forelse ($repayments as $repayment)
                    <tr>
                        <td class="muted">{{ $repayment->date->format('d M Y') }}</td>
                        <td class="num">@include('partials.money', ['amount' => $repayment->amount])</td>
                        <td>
                            <div class="actions">
                                <form method="POST" action="{{ route('loans.repayments.destroy', [$loan, $repayment]) }}" class="inline" onsubmit="return confirm('Remove this repayment?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="muted">No repayments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
