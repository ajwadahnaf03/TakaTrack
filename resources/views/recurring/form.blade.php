@extends('layouts.app')
@section('title', $rule->exists ? 'Edit recurring entry' : 'New recurring entry')

@section('content')
    <div class="page-head">
        <h1>{{ $rule->exists ? 'Edit recurring entry' : 'New recurring entry' }}</h1>
    </div>

    @if ($accounts->isEmpty())
        <div class="alert alert-error">You need an account first. <a href="{{ route('accounts.create') }}">Add an account</a>.</div>
    @endif

    <div class="card form">
        <form method="POST" action="{{ $rule->exists ? route('recurring.update', $rule) : route('recurring.store') }}">
            @csrf
            @if ($rule->exists) @method('PUT') @endif

            <div class="field">
                <label>Type</label>
                <div class="segmented">
                    @foreach (\App\Models\Transaction::TYPES as $type)
                        <label><input type="radio" name="type" value="{{ $type }}" @checked(old('type', $rule->type) === $type)><span>{{ ucfirst($type) }}</span></label>
                    @endforeach
                </div>
                @error('type') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="amount">Amount (৳)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $rule->amount) }}" required>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="frequency">Repeats</label>
                    <select id="frequency" name="frequency">
                        @foreach (\App\Models\RecurringRule::FREQUENCIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('frequency', $rule->frequency) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('frequency') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="account_id">Account</label>
                <select id="account_id" name="account_id" required>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('account_id', $rule->account_id) === (string) $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                @error('account_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose a category</option>
                    @include('categories.partials.options', ['selected' => old('category_id', $rule->category_id)])
                </select>
                @error('category_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="next_run">{{ $rule->exists ? 'Next date' : 'First date' }}</label>
                    <input id="next_run" name="next_run" type="date" value="{{ old('next_run', $rule->next_run?->format('Y-m-d')) }}" required>
                    @error('next_run') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="end_date">End date <span class="muted">(optional)</span></label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $rule->end_date?->format('Y-m-d')) }}">
                    @error('end_date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="hint muted" style="margin-top:0">If the date is today or earlier, the entries due so far are created as soon as you save.</p>

            <div class="field">
                <label for="note">Note <span class="muted">(optional)</span></label>
                <input id="note" name="note" value="{{ old('note', $rule->note) }}" maxlength="255" placeholder="e.g. mess rent">
                @error('note') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('recurring.index') }}" class="btn btn-light">Cancel</a>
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
