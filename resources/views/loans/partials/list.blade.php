{{-- Table of loans, used for the open and the repaid ones. --}}
<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Person</th><th>Type</th><th>Due</th><th class="num">Amount</th><th class="num">Remaining</th></tr>
        </thead>
        <tbody>
            @forelse ($loans as $loan)
                <tr>
                    <td><a href="{{ route('loans.show', $loan) }}">{{ $loan->person_name }}</a> @if ($loan->note) <div class="muted">{{ $loan->note }}</div> @endif</td>
                    <td>{{ $loan->direction === 'lent' ? 'You lent' : 'You borrowed' }}</td>
                    <td style="white-space:nowrap">{{ $loan->due_date?->format('d M Y') ?? 'No date' }}
                        @if ($loan->isOverdue()) <span class="badge reached">Overdue</span> @endif</td>
                    <td class="num">@include('partials.money', ['amount' => $loan->principal])</td>
                    <td class="num"><strong>@include('partials.money', ['amount' => $loan->remaining()])</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ $emptyText ?? '' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
