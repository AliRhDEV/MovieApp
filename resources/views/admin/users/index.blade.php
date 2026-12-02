@extends('layouts.admin')

@section('title', __('Manage users'))

@section('content')
    <header class="page-header">
        <div>
            <h1>{{ __('Manage users') }}</h1>
            <p class="page-subtitle">{{ __(':count matching account(s).', ['count' => $users->total()]) }}</p>
        </div>
    </header>

    <form
        class="toolbar admin-toolbar user-search"
        method="GET"
        action="{{ route('admin.users.index') }}"
    >
        <label for="user-search">{{ __('Search by name or email') }}</label>

        <input
            id="user-search"
            type="search"
            name="q"
            value="{{ $search }}"
            maxlength="255"
        >

        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">{{ __('Clear search') }}</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('User') }}</th>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col">{{ __('Role') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <span>
                                    <a href="{{ route('users.show', ['user' => $user->id]) }}">
                                        {{ $user->name }}
                                    </a>

                                    @if (auth()->user()->is($user))
                                        <span class="faint">{{ __('(you)') }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="muted">{{ $user->email }}</td>
                        {{-- Role names are stored keys ("admin", "user"); only the label is translated (S3-31 BR-2). --}}
                        <td><span class="badge">{{ $user->role?->name ? __($user->role->name) : __('Unassigned') }}</span></td>
                        <td>
                            @if ($user->is_blocked)
                                <span class="badge badge-danger account-blocked">{{ __('Blocked') }}</span>
                            @else
                                <span class="badge badge-success account-active">{{ __('Active') }}</span>
                            @endif
                        </td>
                        <td>
                            @if (auth()->user()->is($user))
                                <span class="faint text-sm protected-note">@include('partials.icon', ['name' => 'lock']) {{ __('Your own account is protected.') }}</span>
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
                                                {{ __('Unblock') }}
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
                                                {{ __('Block') }}
                                            </button>
                                        </form>
                                    @endif

                                    <details class="delete-confirmation">
                                        <summary>{{ __('Delete account') }}</summary>

                                        <p>
                                            {{ __('Permanently delete this account and its related records? This cannot be undone.') }}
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
                                                {{ __('I confirm deletion of :name.', ['name' => $user->email]) }}
                                            </label>

                                            <button
                                                class="btn btn-danger btn-sm"
                                                type="submit"
                                            >
                                                {{ __('Permanently delete account') }}
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">
                            <x-empty-state icon="search" :title="__('No users found.')"
                                :action="['label' => __('Clear filters'), 'url' => route('admin.users.index')]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $users])
@endsection
