@extends('layouts.app')
@section('title', 'Monthly report')

@section('content')
    <div class="page-head">
        <h1>Monthly report</h1>
        <a href="{{ route('reports.monthly.pdf', ['month' => $month->format('Y-m')]) }}" class="btn">Download PDF</a>
    </div>
    @include('reports.partials.tabs')

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('reports.monthly', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}">← Prev</a>
            <strong>{{ $month->format('F Y') }}</strong>
            <a class="btn btn-light btn-sm" href="{{ route('reports.monthly', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}">Next →</a>
        </div>
        <span class="muted">{{ $count }} {{ str('transaction')->plural($count) }}</span>
    </div>

    <div class="grid">
        <div class="card stat with-icon">
            <span class="chip teal">@include('partials.icon', ['name' => 'down'])</span>
            <div>
                <div class="label">Income</div>
                <div class="value income">@include('partials.money', ['amount' => $income])</div>
            </div>
        </div>
        <div class="card stat with-icon">
            <span class="chip pink">@include('partials.icon', ['name' => 'up'])</span>
            <div>
                <div class="label">Expenses</div>
                <div class="value expense">@include('partials.money', ['amount' => $expense])</div>
            </div>
        </div>
        <div class="card stat with-icon">
            <span class="chip orange">@include('partials.icon', ['name' => 'accounts'])</span>
            <div>
                <div class="label">Net savings</div>
                <div class="value">@include('partials.money', ['amount' => $net, 'signed' => true])</div>
                @if ($savedPercent !== null && $net >= 0) <div class="muted">{{ $savedPercent }}% of your income</div> @endif
            </div>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr))">
        <div class="card">
            <h2>Expenses by category</h2>
            @include('reports.partials.categories', ['rows' => $expenseByCategory, 'emptyText' => 'No expenses this month.'])
        </div>
        <div class="card">
            <h2>Income by category</h2>
            @include('reports.partials.categories', ['rows' => $incomeByCategory, 'emptyText' => 'No income this month.'])
        </div>
    </div>

    <div class="card">
        <h2>Budgets</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Category</th><th class="num">Limit</th><th class="num">Spent</th><th class="num">Left</th><th class="num">Used</th></tr></thead>
                <tbody>
                    @forelse ($budgets as $item)
                        <tr>
                            <td>{{ $item['budget']->category->fullName() }}</td>
                            <td class="num">@include('partials.money', ['amount' => $item['budget']->limit_amount])</td>
                            <td class="num">@include('partials.money', ['amount' => $item['spent']])</td>
                            <td class="num">@include('partials.money', ['amount' => $item['budget']->limit_amount - $item['spent']])</td>
                            <td class="num"><span class="badge {{ $item['level'] }}">{{ floor($item['percent']) }}%</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No budgets for this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Biggest expenses</h2>
        @include('transactions.partials.list', ['transactions' => $biggest, 'compact' => true, 'emptyText' => 'No expenses this month.'])
    </div>
@endsection
