@extends('layouts.app')
@section('title', 'Groups')

@section('content')
    <div class="page-head">
        <h1>Groups</h1>
        <a href="{{ route('groups.create') }}" class="btn">+ New group</a>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr))">
        @forelse ($groups as $group)
            <div class="card stat with-icon">
                <span class="chip violet">@include('partials.icon', ['name' => 'groups'])</span>
                <div>
                    <h2><a href="{{ route('groups.show', $group) }}">{{ $group->name }}</a></h2>
                    <div class="muted">{{ $group->active_members_count }} {{ str('member')->plural($group->active_members_count) }}</div>
                    <div>{{ $myBalances[$group->id] == 0 ? 'You are' : 'You' }} @include('groups.partials.balance', ['amount' => $myBalances[$group->id], 'you' => true])</div>
                </div>
            </div>
        @empty
            <div class="card muted">No groups yet. Make one for your flat, your mess or a trip.</div>
        @endforelse
    </div>
@endsection
