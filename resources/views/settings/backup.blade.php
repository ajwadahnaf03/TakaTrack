@extends('layouts.app')
@section('title', 'Export and backup')

@section('content')
    <div class="page-head">
        <h1>Export and backup</h1>
    </div>

    <div class="card">
        <h2 class="with-chip"><span class="chip teal">@include('partials.icon', ['name' => 'file'])</span> Export transactions (CSV)</h2>
        <p class="muted">Opens in Excel or Google Sheets. You have {{ number_format($count) }} {{ str('transaction')->plural($count) }}. Leave the dates empty to export all of them.</p>
        <form method="GET" action="{{ route('backup.csv') }}" class="filters">
            <div class="field">
                <label for="from">From</label>
                <input id="from" type="date" name="from" value="{{ old('from') }}">
                @error('from') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="to">To</label>
                <input id="to" type="date" name="to" value="{{ old('to') }}">
                @error('to') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn">Download CSV</button>
        </form>
    </div>

    <div class="card">
        <h2 class="with-chip"><span class="chip blue">@include('partials.icon', ['name' => 'download'])</span> Create a backup</h2>
        <p class="muted">One file with your accounts, categories, transactions, transfers, recurring entries, budgets, goals, bills and loans. Shared groups are not included, because they belong to all members. The file is not locked with a password, so keep it in a safe place.</p>
        <a href="{{ route('backup.download') }}" class="btn">Download backup</a>
    </div>

    <div class="card">
        <h2 class="with-chip"><span class="chip orange">@include('partials.icon', ['name' => 'restore'])</span> Restore a backup</h2>
        <div class="alert alert-warning">@include('partials.icon', ['name' => 'warning'])<div>Restoring <strong>replaces everything</strong> listed above with the data in the file. Download a backup of your current data first. Shared groups stay as they are.</div></div>
        <form method="POST" action="{{ route('backup.restore') }}" enctype="multipart/form-data" class="form">
            @csrf
            <div class="field">
                <label for="backup">Backup file (.json)</label>
                <input id="backup" type="file" name="backup" accept=".json,application/json" required>
                @error('backup') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label class="check"><input type="checkbox" name="confirm" value="1" required> Replace my current data with this backup</label>
                @error('confirm') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-danger">Restore backup</button>
        </form>
    </div>
@endsection
