@extends('layouts.app')
@section('title', 'Spending analysis')

@section('content')
    <div class="page-head">
        <h1>Spending analysis</h1>
    </div>
    @include('reports.partials.tabs')

    <div class="card">
        <form method="GET" action="{{ route('reports.analysis') }}" class="filters">
            <div class="field">
                <label for="range">Show</label>
                <select id="range" name="range">
                    @foreach ($ranges as $option)
                        <option value="{{ $option }}" @selected($option === $range)>{{ $option }} months</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="month">Up to</label>
                <input id="month" type="month" name="month" value="{{ $month }}">
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($only?->id === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Show</button>
        </form>
    </div>

    @if ($rows->isEmpty())
        <div class="card muted">No expenses{{ $only ? ' in '.$only->name : '' }} in these months. <a href="{{ route('transactions.create') }}">Add an expense</a> or choose other months.</div>
    @else
        <div class="card">
            <h2>{{ $only ? 'Inside '.$only->name : 'Share by category' }}</h2>
            <p class="muted">৳{{ number_format($total, 2) }} spent from {{ $months->first()->format('F Y') }} to {{ $months->last()->format('F Y') }}.</p>
            @include('partials.chart', ['chart' => $shareChart, 'label' => 'Spending per category, listed in the table below', 'height' => 60 + 36 * $rows->count()])
        </div>

        <div class="card">
            <h2>Month by month</h2>
            @include('partials.chart', ['chart' => $trendChart, 'label' => 'Spending per month, listed in the table below', 'height' => 320])
        </div>

        <div class="card">
            <h2>All numbers</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            @foreach ($months as $m) <th class="num">{{ $m->format('M Y') }}</th> @endforeach
                            <th class="num">Total</th>
                            <th class="num">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>
                                    @if ($only) {{ $row['name'] }}
                                    @else <a href="{{ route('reports.analysis', ['range' => $range, 'month' => $month, 'category' => $row['id']]) }}">{{ $row['name'] }}</a>
                                    @endif
                                </td>
                                @foreach ($row['months'] as $amount) <td class="num">@include('partials.money', ['amount' => $amount])</td> @endforeach
                                <td class="num"><strong>@include('partials.money', ['amount' => $row['amount']])</strong></td>
                                <td class="num">{{ $row['percent'] }}%</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td><strong>Total</strong></td>
                            @foreach ($monthTotals as $amount) <td class="num"><strong>@include('partials.money', ['amount' => $amount])</strong></td> @endforeach
                            <td class="num"><strong>@include('partials.money', ['amount' => $total])</strong></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
