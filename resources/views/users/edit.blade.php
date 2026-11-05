@extends('layouts.app')

@section('title', 'Edit profile')
@section('container', 'container-tight')

@section('content')
    <a class="back-link" href="{{ route('users.show', ['user' => $user->id]) }}">
        @include('partials.icon', ['name' => 'arrow-left']) Back to my profile
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'user']) Account</span>
            <h1>Edit profile</h1>
            <p class="page-subtitle">Update how other members see you.</p>
        </div>
    </header>

    @if(session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        class="panel"
        method="POST"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PATCH')

        <div class="avatar-preview">
            @if ($user->avatar_path)
                <img
                    class="avatar avatar-xl"
                    src="{{ asset('storage/'.$user->avatar_path) }}"
                    alt="Your current avatar"
                    width="84"
                    height="84"
                >
            @else
                <span class="avatar avatar-xl" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <div style="flex:1; min-width:0;">
                <label for="avatar">Avatar</label>
                <input
                    id="avatar"
                    type="file"
                    name="avatar"
                    accept="image/jpeg,image/png,image/webp"
                    aria-describedby="avatar-help"
                >
                <p id="avatar-help" class="hint">
                    JPG, PNG or WebP. Maximum 2 MB.
                    Leave empty to keep your current avatar.
                </p>
            </div>
        </div>

        <div class="field">
            <label for="name">Name</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                maxlength="255"
                autocomplete="name"
            >
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $user->email) }}"
                required
                maxlength="255"
                autocomplete="email"
            >
        </div>

        <div class="field">
            <label for="bio">Bio</label>
            <textarea
                id="bio"
                name="bio"
                rows="5"
                maxlength="2000"
                placeholder="Tell other members about your taste in movies"
            >{{ old('bio', $user->bio) }}</textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save profile</button>
        </div>
    </form>

    <div class="section-title"><h2>Change password</h2></div>

    @if ($user->password === null)
        <p class="alert alert-info">
            Your account uses Google or GitHub sign-in.
            To create a local password, log out and select
            <a href="{{ route('password.request') }}">Forgot password?</a>
            on the login page.
        </p>
    @else
        <form
            class="panel"
            method="POST"
            action="{{ route('profile.password.update') }}"
        >
            @csrf
            @method('PUT')

            <div class="field">
                <label for="current_password">Current password</label>
                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="new_password">New password</label>
                    <input
                        id="new_password"
                        type="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>
            </div>

            <div class="form-actions" style="margin-top:6px;">
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'lock']) Change password
                </button>
            </div>
        </form>
    @endif
@endsection
