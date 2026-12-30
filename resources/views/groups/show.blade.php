@extends('layouts.app')
@section('title', $group->name)

@section('content')
    @php($isCreator = $group->created_by === auth()->id())

    <div class="page-head">
        <h1>{{ $group->name }}</h1>
        <div class="actions" style="flex-wrap:wrap">
            <a href="{{ route('groups.settlements.index', $group) }}" class="btn btn-light">Settle up</a>
            <a href="{{ route('groups.expenses.create', $group) }}" class="btn">+ Expense</a>
        </div>
    </div>

    <div class="card">
        <h2>Members and balances</h2>
        <div class="table-wrap">
            <table>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td><span class="with-chip">@include('partials.avatar', ['name' => $member->user->name])
                                <span>{{ $member->displayName() }}
                                    @if ($member->user_id === $group->created_by) <span class="badge">Creator</span> @endif
                                    <span class="muted sub">{{ $member->user->email }}</span></span></span></td>
                            <td class="num">@include('groups.partials.balance', ['amount' => $balances[$member->id], 'you' => $member->is($me)])</td>
                            <td>
                                <div class="actions">
                                    @if ($member->user_id !== $group->created_by && ($isCreator || $member->is($me)))
                                        <form method="POST" action="{{ route('groups.members.destroy', [$group, $member]) }}" class="inline" onsubmit="return confirm('{{ $member->is($me) ? 'Leave this group?' : 'Remove this member?' }}')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">{{ $member->is($me) ? 'Leave' : 'Remove' }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($isCreator)
            <form method="POST" action="{{ route('groups.members.store', $group) }}" style="margin-top:16px;max-width:520px">
                @csrf
                <div class="field" style="margin-bottom:0">
                    <label for="email">Add a member by email</label>
                    <div class="actions">
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" placeholder="friend@example.com">
                        <button type="submit" class="btn">Add</button>
                    </div>
                    <div class="hint">Your friend needs a TakaTrack account first.</div>
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Shared expenses</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Date</th><th>Expense</th><th>Split</th><th class="num">Amount</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td class="muted" style="white-space:nowrap">{{ $expense->date->format('d M Y') }}</td>
                            <td>{{ $expense->title }} <div class="muted">{{ $expense->paidBy->displayName() }} paid</div></td>
                            <td class="muted">
                                @foreach ($expense->splits as $split)
                                    <div style="white-space:nowrap">{{ $split->member->displayName() }}: ৳{{ number_format($split->share_amount, 2) }}{{ $split->percent !== null ? ' ('.(float) $split->percent.'%)' : '' }}</div>
                                @endforeach
                            </td>
                            <td class="num">@include('partials.money', ['amount' => $expense->total_amount])</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('groups.expenses.edit', [$group, $expense]) }}" class="btn btn-light btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('groups.expenses.destroy', [$group, $expense]) }}" class="inline" onsubmit="return confirm('Delete this expense? Everyone\'s balance changes.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No shared expenses yet. Add rent, groceries or a dinner.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $expenses->links() }}
    </div>

    @if ($isCreator)
        <div class="actions" style="justify-content:flex-start">
            <a href="{{ route('groups.edit', $group) }}" class="btn btn-light">Rename group</a>
            <form method="POST" action="{{ route('groups.destroy', $group) }}" class="inline" onsubmit="return confirm('Delete this group with all its expenses and payments?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete group</button>
            </form>
        </div>
    @endif
@endsection
