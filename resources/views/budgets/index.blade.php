@extends('layouts.app')
@section('title', 'Budgets')

@section('content')
    <div class="page-head">
        <h1>Monthly budgets</h1>
        <div class="actions">
            <a href="{{ route('budgets.status', ['month' => $month]) }}" class="btn btn-light">See progress</a>
            <a href="{{ route('budgets.create', ['month' => $month]) }}" class="btn">+ New budget</a>
        </div>
    </div>

    @php($current = \Illuminate\Support\Carbon::parse($month.'-01'))
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('budgets.index', ['month' => $current->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
            <strong>{{ $current->format('F Y') }}</strong>
            <a class="btn btn-light btn-sm" href="{{ route('budgets.index', ['month' => $current->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
        </div>
        @if ($lastMonthCount > 0)
            <form method="POST" action="{{ route('budgets.copy') }}" class="inline">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <button type="submit" class="btn btn-light btn-sm">Copy last month's budgets ({{ $lastMonthCount }})</button>
            </form>
        @endif
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Category</th><th class="num">Limit</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($budgets as $budget)
                    <tr>
                        <td><span class="with-chip">@include('partials.category-icon', ['category' => $budget->category])<span>{{ $budget->category->fullName() }}</span></span></td>
                        <td class="num">@include('partials.money', ['amount' => $budget->limit_amount])</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('budgets.edit', $budget) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('budgets.destroy', $budget) }}" class="inline" onsubmit="return confirm('Delete this budget?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No budgets for this month yet. Set a limit for a category such as Food.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
