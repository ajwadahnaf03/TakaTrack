@extends('layouts.app')
@section('title', $transaction->exists ? 'Edit transaction' : 'New transaction')

@php($selectedType = old('type', $transaction->type))

@section('content')
    <div class="page-head">
        <h1>{{ $transaction->exists ? 'Edit transaction' : 'New transaction' }}</h1>
    </div>

    @if ($accounts->isEmpty())
        <div class="alert alert-error">You need an account first. <a href="{{ route('accounts.create') }}">Add an account</a>.</div>
    @endif

    <div class="card form">
        <form method="POST" action="{{ $transaction->exists ? route('transactions.update', $transaction) : route('transactions.store') }}">
            @csrf
            @if ($transaction->exists) @method('PUT') @endif

            <div class="field">
                <label>Type</label>
                <div class="segmented">
                    @foreach (\App\Models\Transaction::TYPES as $type)
                        <label><input type="radio" name="type" value="{{ $type }}" @checked($selectedType === $type)><span>{{ ucfirst($type) }}</span></label>
                    @endforeach
                </div>
                @error('type') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="amount">Amount (৳)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $transaction->amount) }}" required autofocus>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" type="date" value="{{ old('date', $transaction->date?->format('Y-m-d')) }}" required>
                    @error('date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="account_id">Account</label>
                <select id="account_id" name="account_id" required>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('account_id', $transaction->account_id) === (string) $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                @error('account_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $type => $parents)
                        <optgroup label="{{ ucfirst($type) }}" data-type="{{ $type }}">
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('category_id', $transaction->category_id) === (string) $parent->id)>{{ $parent->name }}</option>
                                @foreach ($parent->children as $child)
                                    <option value="{{ $child->id }}" @selected((string) old('category_id', $transaction->category_id) === (string) $child->id)>&nbsp;&nbsp;&nbsp;{{ $parent->name }} › {{ $child->name }}</option>
                                @endforeach
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="hint">Need another one? <a href="{{ route('categories.create') }}">Add a category</a>.</div>
                @error('category_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="note">Note <span class="muted">(optional)</span></label>
                <input id="note" name="note" value="{{ old('note', $transaction->note) }}" maxlength="255" placeholder="e.g. lunch at TSC">
                @error('note') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                @unless ($transaction->exists)
                    <button type="submit" name="add_another" value="1" class="btn btn-light">Save and add another</button>
                @endunless
                <a href="{{ route('transactions.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Show only the categories that match the chosen type.
    (function () {
        const select = document.getElementById('category_id');
        function sync() {
            const type = document.querySelector('input[name=type]:checked')?.value;
            select.querySelectorAll('optgroup').forEach(g => {
                const show = g.dataset.type === type;
                g.hidden = !show;
                g.disabled = !show;
                if (!show && g.contains(select.selectedOptions[0])) select.value = '';
            });
        }
        document.querySelectorAll('input[name=type]').forEach(r => r.addEventListener('change', sync));
        sync();
    })();
</script>
@endpush
