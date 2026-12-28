{{-- "+৳500.00 (+25%)". Needs $row (a, b, diff, percent) and $goodWhen ("up" or "down"). --}}
@php($good = $row['diff'] == 0 ? '' : (($row['diff'] > 0) === ($goodWhen === 'up') ? 'income' : 'expense'))
<span class="{{ $good }}">{{ $row['diff'] > 0 ? '+' : ($row['diff'] < 0 ? '−' : '') }}৳{{ number_format(abs($row['diff']), 2) }}</span>
@if ($row['percent'] !== null)
    <span class="muted">({{ $row['percent'] > 0 ? '+' : ($row['percent'] < 0 ? '−' : '') }}{{ abs($row['percent']) }}%)</span>
@elseif ($row['a'] == 0 && $row['b'] > 0)
    <span class="muted">(new)</span>
@endif
