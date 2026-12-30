@extends('layouts.app')
@section('title', 'Recurring entries')

@section('content')
    <div class="page-head">
        <h1>Recurring entries</h1>
        <div class="actions">
            <form method="POST" action="{{ route('recurring.generate') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-light">Create due entries now</button>
            </form>
            <a href="{{ route('recurring.create') }}" class="btn">+ New recurring entry</a>
        </div>
    </div>

    <p class="muted">Allowance, rent, subscriptions and other things that repeat. TakaTrack adds the transaction by itself on each date.</p>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Category</th><th>Account</th><th>Repeats</th><th>Next date</th><th>Created</th><th class="num">Amount</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($rules as $rule)
                    <tr>
                        <td><span class="with-chip">@include('partials.category-icon', ['category' => $rule->category])<span>{{ $rule->category->fullName() }} @if ($rule->note) <span class="muted sub">{{ $rule->note }}</span> @endif</span></span></td>
                        <td>{{ $rule->account->name }}</td>
                        <td>{{ \App\Models\RecurringRule::FREQUENCIES[$rule->frequency] }}</td>
                        <td style="white-space:nowrap">
                            @if ($rule->isFinished())
                                <span class="badge">Finished</span>
                            @else
                                {{ $rule->next_run->format('d M Y') }}
                                @if ($rule->end_date) <div class="muted">until {{ $rule->end_date->format('d M Y') }}</div> @endif
                            @endif
                        </td>
                        <td>{{ $rule->transactions_count }}</td>
                        <td class="num {{ $rule->type }}">{{ $rule->type === 'expense' ? '−' : '+' }}৳{{ number_format($rule->amount, 2) }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('recurring.edit', $rule) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('recurring.destroy', $rule) }}" class="inline" onsubmit="return confirm('Stop and delete this recurring entry? Transactions it already created stay.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Nothing recurring yet. Example: mess rent, ৳4,000, every month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
