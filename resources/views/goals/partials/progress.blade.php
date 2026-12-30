<div class="goal">
    <div class="ring {{ $goal->isReached() ? 'done' : '' }}" style="--percent: {{ $goal->progress() }}" role="progressbar" aria-label="{{ $goal->title }}" aria-valuenow="{{ floor($goal->progress()) }}" aria-valuemin="0" aria-valuemax="100">
        <span>{{ floor($goal->progress()) }}%</span>
    </div>
    <div>
        <div class="goal-amount">@include('partials.money', ['amount' => $goal->savedAmount()])</div>
        <div class="muted">of @include('partials.money', ['amount' => $goal->target_amount])</div>
        <div class="muted">
            @if ($goal->target_date) Target date {{ $goal->target_date->format('d M Y') }}. @endif
            @if ($goal->monthlyNeeded() !== null)
                Save about @include('partials.money', ['amount' => $goal->monthlyNeeded()]) a month to finish on time.
            @elseif (! $goal->isReached() && $goal->target_date?->lt(today()))
                <span class="expense">The date has passed with @include('partials.money', ['amount' => $goal->remaining()]) still to save.</span>
            @endif
        </div>
    </div>
</div>
