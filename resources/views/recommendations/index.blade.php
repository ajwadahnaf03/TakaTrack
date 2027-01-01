@extends('layouts.app')
@section('title', 'Recommendations')

@section('content')
    <div class="page-head">
        <h1>Recommendations</h1>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('recommendations.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
            <strong>{{ $month->format('F Y') }}</strong>
            @unless ($isCurrent)
                <a class="btn btn-light btn-sm" href="{{ route('recommendations.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
            @endunless
        </div>
        <span class="muted">Tips come from fixed rules about your budgets, goals and spending.</span>
    </div>

    @forelse ($recommendations as $tip)
        <div class="card tip {{ $tip->is_read ? 'read' : '' }}">
            @php([$icon, $tone] = ['overspent_category' => ['warning', 'pink'], 'goal_behind' => ['goals', 'orange'], 'high_share' => ['budgets', 'blue']][$tip->type] ?? ['tips', 'grey'])
            <span class="chip {{ $tone }}">@include('partials.icon', ['name' => $icon])</span>
            <div class="tip-text">
                <span class="badge">{{ $tip->typeLabel() }}</span>
                <p>{{ $tip->message }}</p>
            </div>
            @if ($tip->is_read)
                <span class="muted">Read</span>
            @else
                <form method="POST" action="{{ route('recommendations.read', $tip) }}">
                    @csrf @method('PUT')
                    <button type="submit" class="btn btn-light btn-sm" style="white-space:nowrap">Mark as read</button>
                </form>
            @endif
        </div>
    @empty
        <div class="card muted">No tips for this month. No category is over its budget{{ $isCurrent ? ' and your savings goals are on schedule' : '' }}.</div>
    @endforelse

    <div class="card">
        <h2>How the tips work</h2>
        <ul style="margin:0;padding-left:18px">
            <li><strong>Over budget:</strong> you spent more than the <a href="{{ route('budgets.index') }}">budget</a> of a category.</li>
            <li><strong>Goal behind schedule:</strong> a <a href="{{ route('goals.index') }}">savings goal</a> with a target date has less money than an even pace needs.</li>
            <li><strong>Large share of spending:</strong> one category takes {{ \App\Services\BudgetAdvisor::HIGH_SHARE_PERCENT }}% or more of the month's spending.</li>
        </ul>
    </div>
@endsection
