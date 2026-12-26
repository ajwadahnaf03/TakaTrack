{{-- "gets back ৳50.00", "owes ৳50.00" or "settled up". Needs $amount. --}}
@if ($amount > 0)
    <span class="income">{{ ($you ?? false) ? 'get' : 'gets' }} back ৳{{ number_format($amount, 2) }}</span>
@elseif ($amount < 0)
    <span class="expense">{{ ($you ?? false) ? 'owe' : 'owes' }} ৳{{ number_format(-$amount, 2) }}</span>
@else
    <span class="muted">settled up</span>
@endif
