@extends('layouts.app')
@section('title', 'Users')

@section('content')
    <div class="page-head">
        <h1>Admin</h1>
    </div>
    @include('admin.tabs')

    <div class="card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="filters">
            <div class="field">
                <label for="q">Name or email</label>
                <input id="q" type="search" name="q" value="{{ $search }}" maxlength="100">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="blocked" @selected($status === 'blocked')>Blocked</option>
                </select>
            </div>
            <button type="submit" class="btn">Search</button>
        </form>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Joined</th><th class="num">Transactions</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><span class="with-chip">@include('partials.avatar', ['name' => $user->name])<span>{{ $user->name }} @if ($user->isAdmin()) <span class="badge">Admin</span> @endif</span></span></td>
                            <td>{{ $user->email }}</td>
                            <td style="white-space:nowrap">{{ $user->created_at?->format('j M Y') }}</td>
                            <td class="num">{{ number_format($user->transactions_count) }}</td>
                            <td><span class="badge {{ $user->is_blocked ? 'reached' : 'ok' }}">{{ $user->is_blocked ? 'Blocked' : 'Active' }}</span></td>
                            <td>
                                @unless ($user->isAdmin())
                                    <div class="actions">
                                        <form method="POST" action="{{ route($user->is_blocked ? 'admin.users.unblock' : 'admin.users.block', $user) }}" class="inline">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn btn-light btn-sm">{{ $user->is_blocked ? 'Unblock' : 'Block' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                              data-confirm="Delete {{ $user->name }} and all their data? This cannot be undone."
                                              onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
@endsection
