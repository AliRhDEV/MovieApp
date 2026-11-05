@extends('layouts.admin')

@section('title', 'Manage users')

@section('content')
    <header class="page-header">
        <div>
            <h1>Manage users</h1>
            <p class="page-subtitle">{{ $users->total() }} matching account(s).</p>
        </div>
    </header>

    <form
        class="toolbar user-search"
        method="GET"
        action="{{ route('admin.users.index') }}"
    >
        <label for="user-search">Search by name or email</label>

        <input
            id="user-search"
            type="search"
            name="q"
            value="{{ $search }}"
            maxlength="255"
        >

        <button class="btn btn-primary" type="submit">Search</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Clear search</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <span>
                                    <a href="{{ route('users.show', ['user' => $user->id]) }}">
                                        {{ $user->name }}
                                    </a>

                                    @if (auth()->user()->is($user))
                                        <span class="faint">(you)</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="muted">{{ $user->email }}</td>
                        <td><span class="badge">{{ $user->role?->name ?? 'Unassigned' }}</span></td>
                        <td>
                            @if ($user->is_blocked)
                                <span class="badge badge-danger account-blocked">Blocked</span>
                            @else
                                <span class="badge badge-success account-active">Active</span>
                            @endif
                        </td>
                        <td>
                            @if (auth()->user()->is($user))
                                <span class="faint text-sm">Your own account is protected.</span>
                            @else
                                <div class="cell-actions">
                                    @if ($user->is_blocked)
                                        <form
                                            class="user-action"
                                            method="POST"
                                            action="{{ route('admin.users.unblock', ['user' => $user->id]) }}"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button class="btn btn-secondary btn-sm" type="submit">
                                                Unblock
                                            </button>
                                        </form>
                                    @else
                                        <form
                                            class="user-action"
                                            method="POST"
                                            action="{{ route('admin.users.block', ['user' => $user->id]) }}"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button class="btn btn-secondary btn-sm" type="submit">
                                                Block
                                            </button>
                                        </form>
                                    @endif

                                    <details class="delete-confirmation">
                                        <summary>Delete account</summary>

                                        <p>
                                            Permanently delete this account and its
                                            related records? This cannot be undone.
                                        </p>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.destroy', ['user' => $user->id]) }}"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <label>
                                                <input
                                                    type="checkbox"
                                                    name="confirm_delete"
                                                    value="1"
                                                    required
                                                >
                                                I confirm deletion of {{ $user->email }}.
                                            </label>

                                            <button
                                                class="btn btn-danger btn-sm"
                                                type="submit"
                                            >
                                                Permanently delete account
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $users])
@endsection
