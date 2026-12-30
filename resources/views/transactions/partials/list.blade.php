{{-- Shared transaction table. Options: $compact (dashboard), $hideAccount (account page). --}}
<div class="table-wrap">
    <table>
        @unless ($compact ?? false)
            <thead>
                <tr>
                    <th>Date</th><th>Category</th>
                    @unless ($hideAccount ?? false) <th>Account</th> @endunless
                    <th>Note</th><th class="num">Amount</th><th></th>
                </tr>
            </thead>
        @endunless
        <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="muted" style="white-space:nowrap">{{ $t->date->format('d M Y') }}</td>
                    <td><span class="with-chip">@include('partials.category-icon', ['category' => $t->category])<span>{{ $t->category->fullName() }} @if ($t->recurring_rule_id) <span class="badge" title="Created by a recurring rule">Auto</span> @endif</span></span></td>
                    @unless (($hideAccount ?? false) || ($compact ?? false)) <td>{{ $t->account->name }}</td> @endunless
                    @unless ($compact ?? false) <td class="muted">{{ $t->note }}</td> @endunless
                    <td class="num {{ $t->type }}">{{ $t->type === 'expense' ? '−' : '+' }}৳{{ number_format($t->amount, 2) }}</td>
                    @unless ($compact ?? false)
                        <td>
                            <div class="actions">
                                <a href="{{ route('transactions.edit', $t) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('transactions.destroy', $t) }}" class="inline" onsubmit="return confirm('Delete this transaction?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    @endunless
                </tr>
            @empty
                <tr><td class="muted" colspan="6">{{ $emptyText ?? 'No transactions yet.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
