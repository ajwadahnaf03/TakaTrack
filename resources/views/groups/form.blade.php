@extends('layouts.app')
@section('title', $group->exists ? 'Rename group' : 'New group')

@section('content')
    <div class="page-head">
        <h1>{{ $group->exists ? 'Rename group' : 'New group' }}</h1>
    </div>

    <div class="card form">
        <form method="POST" action="{{ $group->exists ? route('groups.update', $group) : route('groups.store') }}">
            @csrf
            @if ($group->exists) @method('PUT') @endif

            <div class="field">
                <label for="name">Group name</label>
                <input id="name" name="name" value="{{ old('name', $group->name) }}" required maxlength="100" placeholder="e.g. Flat 4B, Cox's Bazar trip" autofocus>
                @unless ($group->exists) <div class="hint">You can add members after saving.</div> @endunless
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions" style="justify-content:flex-start">
                <button type="submit" class="btn">Save</button>
                <a href="{{ $group->exists ? route('groups.show', $group) : route('groups.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
