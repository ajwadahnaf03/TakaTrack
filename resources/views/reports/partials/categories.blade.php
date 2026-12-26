{{-- Totals per main category with a bar for each share. Needs $rows and $emptyText. --}}
@forelse ($rows as $row)
    <div style="display:flex;justify-content:space-between;gap:12px">
        <span>{{ $row['name'] }}</span>
        <span>@include('partials.money', ['amount' => $row['amount']]) <span class="muted">{{ $row['percent'] }}%</span></span>
    </div>
    <div class="progress" aria-hidden="true"><span style="width: {{ $row['percent'] }}%"></span></div>
@empty
    <p class="muted">{{ $emptyText }}</p>
@endforelse
