{{-- Monthly report for the PDF. dompdf only knows simple CSS (no flex or grid), so this page uses tables. --}}
{{-- The PDF font has no ৳ sign, so amounts are written with "Tk". --}}
@php($tk = fn ($amount) => ($amount < 0 ? '-' : '').'Tk '.number_format(abs((float) $amount), 2))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>TakaTrack report {{ $month->format('F Y') }}</title>
    <style>
        @page { margin: 40px 45px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1f2933; }
        h1 { font-size: 20px; margin: 0; color: #0f766e; }
        h2 { font-size: 13px; margin: 22px 0 6px; }
        .muted { color: #616e7c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #e4e7eb; text-align: left; }
        th { font-size: 9px; text-transform: uppercase; color: #616e7c; }
        tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .summary { margin-top: 18px; }
        .summary td { width: 33%; border: 1px solid #e4e7eb; padding: 10px; }
        .summary strong { font-size: 15px; }
        .income { color: #15803d; }
        .expense { color: #b91c1c; }
    </style>
</head>
<body>
    <h1>TakaTrack monthly report</h1>
    <div>{{ $month->format('F Y') }}, {{ $user->name }}</div>
    <div class="muted">Made on {{ now()->format('d M Y') }}. {{ $count }} {{ str('transaction')->plural($count) }}.</div>

    <table class="summary">
        <tr>
            <td>Income<br><strong class="income">{{ $tk($income) }}</strong></td>
            <td>Expenses<br><strong class="expense">{{ $tk($expense) }}</strong></td>
            <td>Net savings<br><strong class="{{ $net < 0 ? 'expense' : 'income' }}">{{ $tk($net) }}</strong></td>
        </tr>
    </table>
    @if ($savedPercent !== null && $net >= 0)
        <p class="muted">You saved {{ $savedPercent }}% of your income.</p>
    @endif

    @foreach (['Expenses by category' => [$expenseByCategory, 'No expenses this month.'], 'Income by category' => [$incomeByCategory, 'No income this month.']] as $heading => [$rows, $emptyText])
        <h2>{{ $heading }}</h2>
        <table>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['percent'] }}%</td>
                    <td class="num" style="width:130px">{{ $tk($row['amount']) }}</td>
                </tr>
            @empty
                <tr><td class="muted">{{ $emptyText }}</td></tr>
            @endforelse
        </table>
    @endforeach

    <h2>Budgets</h2>
    <table>
        @if ($budgets->isNotEmpty())
            <tr><th>Category</th><th class="num">Limit</th><th class="num">Spent</th><th class="num">Left</th><th class="num">Used</th></tr>
        @endif
        @forelse ($budgets as $item)
            <tr>
                <td>{{ $item['budget']->category->fullName() }}</td>
                <td class="num">{{ $tk($item['budget']->limit_amount) }}</td>
                <td class="num">{{ $tk($item['spent']) }}</td>
                <td class="num">{{ $tk($item['budget']->limit_amount - $item['spent']) }}</td>
                <td class="num {{ $item['level'] === \App\Models\Budget::REACHED ? 'expense' : '' }}">{{ floor($item['percent']) }}%</td>
            </tr>
        @empty
            <tr><td class="muted">No budgets for this month.</td></tr>
        @endforelse
    </table>

    <h2>Biggest expenses</h2>
    <table>
        @forelse ($biggest as $transaction)
            <tr>
                <td style="width:75px">{{ $transaction->date->format('d M Y') }}</td>
                <td>{{ $transaction->category->fullName() }}</td>
                <td class="muted">{{ $transaction->note }}</td>
                <td class="num">{{ $tk($transaction->amount) }}</td>
            </tr>
        @empty
            <tr><td class="muted">No expenses this month.</td></tr>
        @endforelse
    </table>
</body>
</html>
