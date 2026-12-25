@extends('layouts.app')
@section('title', $bill->exists ? 'Edit bill' : 'New bill')

@section('content')
    <div class="page-head">
        <h1>{{ $bill->exists ? 'Edit bill' : 'New bill' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $bill->exists ? route('bills.update', $bill) : route('bills.store') }}">
            @csrf
            @if ($bill->exists) @method('PUT') @endif

            <div class="field">
                <label for="title">Bill</label>
                <input id="title" name="title" value="{{ old('title', $bill->title) }}" required maxlength="100" placeholder="e.g. Wi-Fi, electricity" autofocus>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="amount">Amount (৳)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $bill->amount) }}" required>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="due_date">Due date</label>
                    <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $bill->due_date?->format('Y-m-d')) }}" required>
                    @error('due_date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose a category</option>
                    @include('categories.partials.options', ['selected' => old('category_id', $bill->category_id)])
                </select>
                @error('category_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="repeat">Repeats</label>
                <select id="repeat" name="repeat">
                    @foreach (\App\Models\Bill::REPEATS as $value => $label)
                        <option value="{{ $value }}" @selected(old('repeat', $bill->repeat) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="hint">When you mark a repeating bill as paid, the next one is added for you.</div>
                @error('repeat') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('bills.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
