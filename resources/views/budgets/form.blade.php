@extends('layouts.app')
@section('title', $budget->exists ? 'Edit budget' : 'New budget')

@section('content')
    <div class="page-head">
        <h1>{{ $budget->exists ? 'Edit budget' : 'New budget' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $budget->exists ? route('budgets.update', $budget) : route('budgets.store') }}">
            @csrf
            @if ($budget->exists) @method('PUT') @endif

            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose a category</option>
                    @include('categories.partials.options', ['selected' => old('category_id', $budget->category_id)])
                </select>
                <div class="hint">A budget for Food also counts its subcategories, such as Food › Snacks.</div>
                @error('category_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="month">Month</label>
                    <input id="month" name="month" type="month" value="{{ old('month', $budget->month) }}" placeholder="YYYY-MM" required>
                    @error('month') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="limit_amount">Limit (৳)</label>
                    <input id="limit_amount" name="limit_amount" type="number" step="0.01" min="0.01" value="{{ old('limit_amount', $budget->limit_amount) }}" required>
                    @error('limit_amount') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('budgets.index', ['month' => $budget->month]) }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
