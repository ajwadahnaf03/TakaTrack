@extends('layouts.app')
@section('title', 'Transfers')

@section('content')
    <div class="page-head">
        <h1>Transfers</h1>
        <a href="{{ route('transfers.create') }}" class="btn">+ New transfer</a>
    </div>

    <p class="muted">Moving money between your own accounts. Transfers don't count as income or expense.</p>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th>Date</th><th>From</th><th>To</th><th>Note</th><th class="num">Amount</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($transfers as $transfer)
                    <tr>
                        <td class="muted" style="white-space:nowrap">{{ $transfer->date->format('d M Y') }}</td>
                        <td>{{ $transfer->fromAccount->name }}</td>
                        <td>{{ $transfer->toAccount->name }}</td>
                        <td class="muted">{{ $transfer->note }}</td>
                        <td class="num">@include('partials.money', ['amount' => $transfer->amount])</td>
                        <td>
                            <div class="actions">
                                <form method="POST" action="{{ route('transfers.destroy', $transfer) }}" class="inline" onsubmit="return confirm('Delete this transfer? The money goes back to the first account.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No transfers yet. Example: moving cash from Bank to bKash.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $transfers->links() }}
    </div>
@endsection
