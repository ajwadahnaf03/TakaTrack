@extends('layouts.app')
@section('title', $goal->exists ? 'Edit goal' : 'New goal')

@section('content')
    <div class="page-head">
        <h1>{{ $goal->exists ? 'Edit goal' : 'New goal' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $goal->exists ? route('goals.update', $goal) : route('goals.store') }}">
            @csrf
            @if ($goal->exists) @method('PUT') @endif

            <div class="field">
                <label for="title">What are you saving for?</label>
                <input id="title" name="title" value="{{ old('title', $goal->title) }}" required maxlength="100" placeholder="e.g. new laptop" autofocus>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="target_amount">Target amount (৳)</label>
                    <input id="target_amount" name="target_amount" type="number" step="0.01" min="0.01" value="{{ old('target_amount', $goal->target_amount) }}" required>
                    @error('target_amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="target_date">Target date <span class="muted">(optional)</span></label>
                    <input id="target_date" name="target_date" type="date" value="{{ old('target_date', $goal->target_date?->format('Y-m-d')) }}">
                    @error('target_date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ $goal->exists ? route('goals.show', $goal) : route('goals.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
