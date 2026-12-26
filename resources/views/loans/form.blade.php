@extends('layouts.app')
@section('title', $loan->exists ? 'Edit loan' : 'New loan')

@section('content')
    <div class="page-head">
        <h1>{{ $loan->exists ? 'Edit loan' : 'New loan' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $loan->exists ? route('loans.update', $loan) : route('loans.store') }}">
            @csrf
            @if ($loan->exists) @method('PUT') @endif

            <div class="field">
                <label>Type</label>
                <div class="segmented">
                    @foreach (\App\Models\DebtLoan::DIRECTIONS as $value => $label)
                        <label><input type="radio" name="direction" value="{{ $value }}" @checked(old('direction', $loan->direction) === $value)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('direction') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="person_name">Person</label>
                <input id="person_name" name="person_name" value="{{ old('person_name', $loan->person_name) }}" required maxlength="100" placeholder="Who is it with?" autofocus>
                @error('person_name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="principal">Amount (৳)</label>
                    <input id="principal" name="principal" type="number" step="0.01" min="0.01" value="{{ old('principal', $loan->principal) }}" required>
                    @error('principal') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="due_date">Due date <span class="muted">(optional)</span></label>
                    <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $loan->due_date?->format('Y-m-d')) }}">
                    @error('due_date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="note">Note <span class="muted">(optional)</span></label>
                <input id="note" name="note" value="{{ old('note', $loan->note) }}" maxlength="255" placeholder="e.g. for the semester fee">
                <div class="hint">Loans are only a record of who owes what. They don't change your account balances.</div>
                @error('note') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ $loan->exists ? route('loans.show', $loan) : route('loans.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
