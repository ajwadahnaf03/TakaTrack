{{-- The three report pages: R15 monthly, R16 analysis, R17 compare --}}
<nav class="tabs" aria-label="Reports">
    <a href="{{ route('reports.monthly') }}" class="{{ request()->routeIs('reports.monthly') ? 'active' : '' }}">Monthly report</a>
    <a href="{{ route('reports.analysis') }}" class="{{ request()->routeIs('reports.analysis') ? 'active' : '' }}">Analysis</a>
    <a href="{{ route('reports.compare') }}" class="{{ request()->routeIs('reports.compare') ? 'active' : '' }}">Compare periods</a>
</nav>
