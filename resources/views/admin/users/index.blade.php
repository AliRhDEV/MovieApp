@extends('layouts.admin')

@section('title', 'Manage users')

@push('styles')
    <style>
        .user-search {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .user-search input {
            padding: 10px;
            border: 1px solid #6b7280;
            border-radius: 6px;
            font: inherit;
        }

        .users-table-wrapper {
            overflow-x: auto;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table th,
        .users-table td {
            padding: 14px;
            border-bottom: 1px solid #374151;
            text-align: left;
            vertical-align: top;
        }

        .users-table th {
            background: #1f2937;
        }

        .users-table a,
        .user-search a {
            color: #fca5a5;
        }

        .user-action {
            display: inline-block;
            margin: 0 8px 8px 0;
        }

        .admin-button {
            padding: 9px 12px;
            border: 0;
            border-radius: 6px;
            background: #374151;
            color: white;
            font: inherit;
            cursor: pointer;
        }

        .admin-button-danger {
            background: #b91c1c;
        }

        .delete-confirmation {
            margin-top: 8px;
        }

        .delete-confirmation summary {
            color: #fca5a5;
            cursor: pointer;
        }

        .delete-confirmation label {
            display: block;
            margin: 12px 0;
            line-height: 1.5;
        }

        .account-active {
            color: #a7f3d0;
        }

        .account-blocked {
            color: #fca5a5;
        }
    </style>
@endpush

@section('content')
    <h1>Manage users</h1>

    <form
        class="user-search"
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

        <button class="admin-button" type="submit">Search</button>

        @if ($search !== '')
            <a href="{{ route('admin.users.index') }}">Clear search</a>
        @endif
    </form>

    <p>{{ $users->total() }} matching account(s).</p>

    <div class="users-table-wrapper">
        <table class="users-table">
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
                            <a href="{{ route('users.show', ['user' => $user->id]) }}">
                                {{ $user->name }}
                            </a>

                            @if (auth()->user()->is($user))
                                <span>(you)</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role?->name ?? 'Unassigned' }}</td>
                        <td>
                            @if ($user->is_blocked)
                                <span class="account-blocked">Blocked</span>
                            @else
                                <span class="account-active">Active</span>
                            @endif
                        </td>
                        <td>
                            @if (auth()->user()->is($user))
                                <span>Your own account is protected.</span>
                            @else
                                @if ($user->is_blocked)
                                    <form
                                        class="user-action"
                                        method="POST"
                                        action="{{ route('admin.users.unblock', ['user' => $user->id]) }}"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button class="admin-button" type="submit">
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

                                        <button class="admin-button" type="submit">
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
                                            class="admin-button admin-button-danger"
                                            type="submit"
                                        >
                                            Permanently delete account
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $users])
@endsection