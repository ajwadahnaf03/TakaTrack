@extends('layouts.app')
@section('title', 'Savings goals')

@section('content')
    <div class="page-head">
        <h1>Savings goals</h1>
        <a href="{{ route('goals.create') }}" class="btn">+ New goal</a>
    </div>

    <div class="card stat with-icon">
        <span class="chip teal">@include('partials.icon', ['name' => 'goals'])</span>
        <div>
            <div class="label">Saved in all goals</div>
            <div class="value">@include('partials.money', ['amount' => $totalSaved])</div>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))">
        @forelse ($goals as $goal)
            <div class="card">
                <h2><a href="{{ route('goals.show', $goal) }}">{{ $goal->title }}</a> @if ($goal->isReached()) <span class="badge ok">Reached</span> @endif</h2>
                @include('goals.partials.progress', ['goal' => $goal])
            </div>
        @empty
            <div class="card muted">No goals yet. Example: new laptop, ৳60,000 by next June.</div>
        @endforelse
    </div>
@endsection
