{{-- Usage: @include('partials.money', ['amount' => 1234.5]) → ৳1,234.50 --}}
<span class="{{ ($signed ?? false) ? ($amount < 0 ? 'expense' : 'income') : '' }}">{{ $amount < 0 ? '−' : '' }}৳{{ number_format(abs((float) $amount), 2) }}</span>
