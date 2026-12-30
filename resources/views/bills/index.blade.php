@extends('layouts.app')
@section('title', 'Bills')

@section('content')
    <div class="page-head">
        <h1>Bills</h1>
        <a href="{{ route('bills.create') }}" class="btn">+ New bill</a>
    </div>

    <p class="muted">You get a reminder here, on the dashboard and by email from {{ \App\Models\Bill::REMIND_DAYS }} days before the due date.</p>

    <div class="card table-wrap">
        <h2>To pay</h2>
        <table>
            <thead>
                <tr><th>Bill</th><th>Due</th><th>Repeats</th><th class="num">Amount</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($unpaid as $bill)
                    @php($soon = $bill->due_date->lte(today()->addDays(\App\Models\Bill::REMIND_DAYS)))
                    <tr>
                        <td><span class="with-chip">@include('partials.category-icon', ['category' => $bill->category])<span>{{ $bill->title }} <span class="muted sub">{{ $bill->category?->fullName() ?? 'No category' }}</span></span></span></td>
                        <td style="white-space:nowrap">{{ $bill->due_date->format('d M Y') }}
                            <div><span class="badge {{ $bill->isOverdue() ? 'reached' : ($soon ? 'near' : '') }}">{{ $bill->dueLabel() }}</span></div></td>
                        <td>{{ \App\Models\Bill::REPEATS[$bill->repeat] }}</td>
                        <td class="num">@include('partials.money', ['amount' => $bill->amount])</td>
                        <td>
                            <div class="actions" style="flex-wrap:wrap">
                                <form method="POST" action="{{ route('bills.pay', $bill) }}" class="actions">
                                    @csrf
                                    <select name="account_id" aria-label="Pay {{ $bill->title }} from" style="padding:4px 8px;border:1px solid var(--border);border-radius:8px;font:inherit;font-size:.85rem">
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">from {{ $account->name }}</option>
                                        @endforeach
                                        <option value="">don't record an expense</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm">Mark paid</button>
                                </form>
                                <a href="{{ route('bills.edit', $bill) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('bills.destroy', $bill) }}" class="inline" onsubmit="return confirm('Delete this bill?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No bills to pay. Add one such as Wi-Fi or electricity.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($paid->isNotEmpty())
        <div class="card table-wrap">
            <h2>Paid</h2>
            <table>
                <tbody>
                    @foreach ($paid as $bill)
                        <tr>
                            <td><span class="with-chip">@include('partials.category-icon', ['category' => $bill->category])<span>{{ $bill->title }}</span></span></td>
                            <td class="muted">due {{ $bill->due_date->format('d M Y') }}</td>
                            <td class="muted">{{ $bill->transaction ? 'Paid from '.$bill->transaction->account->name.' on '.$bill->transaction->date->format('d M Y') : 'Paid' }}</td>
                            <td class="num">@include('partials.money', ['amount' => $bill->amount])</td>
                            <td>
                                <div class="actions">
                                <form method="POST" action="{{ route('bills.destroy', $bill) }}" class="inline" onsubmit="return confirm('Remove this bill from the list? The recorded expense stays.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $paid->links() }}
        </div>
    @endif
@endsection
