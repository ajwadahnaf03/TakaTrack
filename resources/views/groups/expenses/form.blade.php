@extends('layouts.app')
@section('title', $expense->exists ? 'Edit shared expense' : 'New shared expense')

@section('content')
    <div class="page-head">
        <h1>{{ $expense->exists ? 'Edit expense' : 'New expense' }} in {{ $group->name }}</h1>
    </div>

    @php
        // After a mistake the form shows what was typed. Otherwise it shows the saved shares.
        $splitType = old('split_type', $expense->split_type);
        $chosen = array_map('intval', (array) old('participants', $expense->exists && $expense->split_type === 'equal' ? $splits->keys()->all() : $members->modelKeys()));
        $isSaved = fn (string $type) => $expense->exists && $expense->split_type === $type;
    @endphp

    <div class="card form">
        <form method="POST" action="{{ $expense->exists ? route('groups.expenses.update', [$group, $expense]) : route('groups.expenses.store', $group) }}">
            @csrf
            @if ($expense->exists) @method('PUT') @endif

            <div class="field">
                <label for="title">What was it for?</label>
                <input id="title" name="title" value="{{ old('title', $expense->title) }}" required maxlength="100" placeholder="e.g. rent, groceries, dinner" autofocus>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                <div class="field">
                    <label for="total_amount">Amount (৳)</label>
                    <input id="total_amount" name="total_amount" type="number" step="0.01" min="0.01" value="{{ old('total_amount', $expense->total_amount) }}" required>
                    @error('total_amount') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="date">Date</label>
                    <input id="date" name="date" type="date" value="{{ old('date', $expense->date->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" required>
                    @error('date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="paid_by_member_id">Paid by</label>
                <select id="paid_by_member_id" name="paid_by_member_id" required>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) old('paid_by_member_id', $expense->paid_by_member_id) === (string) $member->id)>{{ $member->displayName() }}</option>
                    @endforeach
                </select>
                @error('paid_by_member_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label>Split</label>
                <div class="segmented">
                    @foreach (\App\Models\SharedExpense::SPLIT_TYPES as $value => $label)
                        <label><input type="radio" name="split_type" value="{{ $value }}" @checked($splitType === $value)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('split_type') <div class="error">{{ $message }}</div> @enderror
            </div>

            {{-- One part per split type. The script below shows the chosen one. --}}
            <div class="field" data-split="equal" @if ($splitType !== 'equal') hidden @endif>
                @foreach ($members as $member)
                    <div class="split-row">
                        <label for="p{{ $member->id }}">{{ $member->displayName() }}</label>
                        <input id="p{{ $member->id }}" type="checkbox" name="participants[]" value="{{ $member->id }}" @checked(in_array($member->id, $chosen, true))>
                    </div>
                @endforeach
            </div>

            <div class="field" data-split="exact" @if ($splitType !== 'exact') hidden @endif>
                @foreach ($members as $member)
                    <div class="split-row">
                        <label for="e{{ $member->id }}">{{ $member->displayName() }}</label>
                        <span>৳ <input id="e{{ $member->id }}" type="number" step="0.01" min="0" name="exact[{{ $member->id }}]" value="{{ old('exact.'.$member->id, $isSaved('exact') ? $splits->get($member->id)?->share_amount : '') }}"></span>
                    </div>
                @endforeach
            </div>

            <div class="field" data-split="percent" @if ($splitType !== 'percent') hidden @endif>
                @foreach ($members as $member)
                    <div class="split-row">
                        <label for="c{{ $member->id }}">{{ $member->displayName() }}</label>
                        <span><input id="c{{ $member->id }}" type="number" step="0.01" min="0" max="100" name="percent[{{ $member->id }}]" value="{{ old('percent.'.$member->id, $isSaved('percent') ? $splits->get($member->id)?->percent : '') }}"> %</span>
                    </div>
                @endforeach
            </div>

            <div class="field">
                <div class="hint" id="split-hint" aria-live="polite"></div>
                @foreach (['split', 'participants', 'participants.*', 'exact', 'exact.*', 'percent', 'percent.*'] as $key)
                    @error($key) <div class="error">{{ $message }}</div> @enderror
                @endforeach
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ route('groups.show', $group) }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Shows the fields of the chosen split type and says how much is still to divide.
    // This is only a help while typing: the server checks and calculates the real shares.
    (function () {
        const total = document.getElementById('total_amount');
        const hint = document.getElementById('split-hint');
        const sum = (part) => [...part.querySelectorAll('input[type=number]')].reduce((s, i) => s + Math.round((+i.value || 0) * 100), 0);
        const taka = (paisa) => '৳' + (paisa / 100).toFixed(2);

        function sync() {
            const type = document.querySelector('input[name=split_type]:checked')?.value;
            document.querySelectorAll('[data-split]').forEach(p => p.hidden = p.dataset.split !== type);

            const part = document.querySelector('[data-split="' + type + '"]');
            const paisa = Math.round((+total.value || 0) * 100);
            if (!part) return;

            if (type === 'equal') {
                const people = part.querySelectorAll('input:checked').length;
                hint.textContent = people && paisa ? 'About ' + taka(paisa / people) + ' each.' : '';
            } else {
                const left = (type === 'exact' ? paisa : 10000) - sum(part);
                const text = type === 'exact' ? taka(Math.abs(left)) : Math.abs(left) / 100 + '%';
                hint.textContent = left === 0 ? 'Everything is divided.' : text + (left > 0 ? ' left to divide.' : ' too much.');
            }
        }

        document.querySelector('.form form').addEventListener('input', sync);
        sync();
    })();
</script>
@endpush
