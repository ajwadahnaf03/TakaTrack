{{-- Usage: @include('partials.chart', ['chart' => [...], 'label' => 'what it shows', 'height' => 300]). Drawn by public/js/charts.js. --}}
<div class="chart" style="height: {{ $height ?? 300 }}px">
    <canvas data-chart="{{ json_encode($chart) }}" role="img" aria-label="{{ $label }}"></canvas>
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/chart.umd.min.js') }}"></script>
        <script src="{{ asset('js/charts.js') }}"></script>
    @endpush
@endonce
