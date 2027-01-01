@extends('layouts.app')
@section('title', 'Compare periods')

@section('content')
    <div class="page-head">
        <h1>Compare periods</h1>
    </div>
    @include('reports.partials.tabs')

    <div class="card">
        <form method="GET" action="{{ route('reports.compare') }}" id="compare-form">
            <div class="field">
                <div class="segmented">
                    <label><input type="radio" name="mode" value="months" @checked($input['mode'] !== 'dates')><span>Two months</span></label>
                    <label><input type="radio" name="mode" value="dates" @checked($input['mode'] === 'dates')><span>Custom dates</span></label>
                </div>
            </div>

            <fieldset class="filters" data-mode="months">
                @foreach (['month_a' => 'First month', 'month_b' => 'Second month'] as $name => $label)
                    <div class="field">
                        <label for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" type="month" name="{{ $name }}" value="{{ $input[$name] }}">
                        @error($name) <div class="error">{{ $message }}</div> @enderror
                    </div>
                @endforeach
                <button type="submit" class="btn">Compare</button>
            </fieldset>

            <fieldset class="filters" data-mode="dates">
                @foreach (['from_a' => 'First period from', 'to_a' => 'to', 'from_b' => 'Second period from', 'to_b' => 'to'] as $name => $label)
                    <div class="field">
                        <label for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" type="date" name="{{ $name }}" value="{{ $input[$name] ?? '' }}">
                        @error($name) <div class="error">{{ $message }}</div> @enderror
                    </div>
                @endforeach
                <button type="submit" class="btn">Compare</button>
            </fieldset>
        </form>
    </div>

    @if ($result)
        <div class="card">
            <h2>{{ $labelA }} and {{ $labelB }}</h2>
            @if ($notFinished)
                <p class="muted">One of these periods is not over yet, so the average per day is the fairer number.</p>
            @endif
            <div class="table-wrap">
                <table>
                    <thead><tr><th></th><th class="num">{{ $labelA }}</th><th class="num">{{ $labelB }}</th><th class="num">Difference</th></tr></thead>
                    <tbody>
                        @foreach ([['Income', $result['income'], 'up'], ['Expenses', $result['expense'], 'down'], ['Net savings', $result['net'], 'up'], ['Spent per day', $result['perDay'], 'down']] as [$name, $row, $goodWhen])
                            <tr>
                                <td><span class="with-chip"><span class="chip {{ ['Income' => 'teal', 'Expenses' => 'pink', 'Net savings' => 'orange'][$name] ?? 'blue' }}">@include('partials.icon', ['name' => ['Income' => 'down', 'Expenses' => 'up', 'Net savings' => 'accounts'][$name] ?? 'calendar'])</span><strong>{{ $name }}</strong></span></td>
                                <td class="num">@include('partials.money', ['amount' => $row['a']])</td>
                                <td class="num">@include('partials.money', ['amount' => $row['b']])</td>
                                <td class="num">@include('reports.partials.difference')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($result['expenseRows']->isNotEmpty())
            <div class="card">
                <h2>Expenses side by side</h2>
                @if ($result['expenseRows']->count() > 10) <p class="muted">The 10 biggest categories. All of them are in the table below.</p> @endif
                @include('partials.chart', ['chart' => $chart, 'label' => 'Expenses per category in both periods, listed in the table below', 'height' => 90 + 56 * count($chart['labels'])])
            </div>
        @endif

        @foreach ([['Expenses by category', $result['expenseRows'], 'down', 'No expenses in either period.'], ['Income by category', $result['incomeRows'], 'up', 'No income in either period.']] as [$title, $rows, $goodWhen, $emptyText])
            <div class="card">
                <h2>{{ $title }}</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Category</th><th class="num">{{ $labelA }}</th><th class="num">{{ $labelB }}</th><th class="num">Difference</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="num">@include('partials.money', ['amount' => $row['a']])</td>
                                    <td class="num">@include('partials.money', ['amount' => $row['b']])</td>
                                    <td class="num">@include('reports.partials.difference')</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">{{ $emptyText }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
@endsection

@push('scripts')
<script>
    // Show only the fields of the chosen mode. Disabled fields are not sent.
    const compareForm = document.getElementById('compare-form');
    function showMode() {
        const mode = compareForm.querySelector('input[name=mode]:checked').value;
        compareForm.querySelectorAll('fieldset').forEach(function (set) {
            set.hidden = set.disabled = set.dataset.mode !== mode;
        });
    }
    compareForm.addEventListener('change', showMode);
    showMode();
</script>
@endpush
