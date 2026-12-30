@extends('layouts.app')
@section('title', 'Budget progress')

@section('content')
    <div class="page-head">
        <h1>Budget progress</h1>
        <a href="{{ route('budgets.index', ['month' => $month]) }}" class="btn btn-light">Edit budgets</a>
    </div>

    @php($current = \Illuminate\Support\Carbon::parse($month.'-01'))
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('budgets.status', ['month' => $current->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
            <strong>{{ $current->format('F Y') }}</strong>
            <a class="btn btn-light btn-sm" href="{{ route('budgets.status', ['month' => $current->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
        </div>
        <span class="muted">Warnings appear at 80% and at 100% of a limit.</span>
    </div>

    @forelse ($items as $item)
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <span class="with-chip">@include('partials.category-icon', ['category' => $item['budget']->category])<strong>{{ $item['budget']->category->fullName() }}</strong></span>
                <span>
                    @include('partials.money', ['amount' => $item['spent']])
                    <span class="muted">of @include('partials.money', ['amount' => $item['budget']->limit_amount])</span>
                    <span class="badge {{ $item['level'] }}">{{ floor($item['percent']) }}%</span>
                </span>
            </div>
            <div class="progress {{ $item['level'] }}" role="progressbar" aria-label="{{ $item['budget']->category->fullName() }}" aria-valuenow="{{ min(100, floor($item['percent'])) }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ min(100, $item['percent']) }}%"></span>
            </div>
            @if ($item['level'] === \App\Models\Budget::OK)
                <span class="muted">@include('partials.money', ['amount' => $item['budget']->limit_amount - $item['spent']]) left</span>
            @else
                <span class="{{ $item['level'] === \App\Models\Budget::REACHED ? 'expense' : '' }}">⚠ {{ $monitor->message($item) }}</span>
            @endif
        </div>
    @empty
        <div class="card muted">No budgets for this month. <a href="{{ route('budgets.create', ['month' => $month]) }}">Add one</a>.</div>
    @endforelse
@endsection
