@extends('layouts.auth')

@section('title', 'Edit profile')

@section('content')
    <p>
        <a href="{{ route('users.show', ['user' => $user->id]) }}">
            Back to my profile
        </a>
    </p>

    @if ($user->avatar_path)
        <img
            src="{{ asset('storage/'.$user->avatar_path) }}"
            alt="Your current avatar"
            width="84"
            height="84"
            style="border-radius:50%; object-fit:cover;"
        >
    @endif

    <form
        method="POST"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PATCH')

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

        <label for="bio">Bio</label>
        <textarea
            id="bio"
            name="bio"
            rows="5"
            maxlength="2000"
            style="width:100%; padding:12px; border:1px solid #9ca3af; border-radius:6px; font:inherit; resize:vertical;"
        >{{ old('bio', $user->bio) }}</textarea>

        <label for="avatar">Avatar</label>
        <input
            id="avatar"
            type="file"
            name="avatar"
            accept="image/jpeg,image/png,image/webp"
            aria-describedby="avatar-help"
        >

        <p id="avatar-help">
            JPG, PNG or WebP. Maximum 2 MB.
            Leave empty to keep your current avatar.
        </p>

        <button type="submit">Save profile</button>
    </form>

    <hr style="margin:32px 0; border:0; border-top:1px solid #4b5563;">

    <h2>Change password</h2>

    @if ($user->password === null)
        <p>
            Your account uses Google or GitHub sign-in.
            To create a local password, log out and select
            <a href="{{ route('password.request') }}">Forgot password?</a>
            on the login page.
        </p>
    @else
        <form
            method="POST"
            action="{{ route('profile.password.update') }}"
        >
            @csrf
            @method('PUT')

            <label for="current_password">Current password</label>
            <input
                id="current_password"
                type="password"
                name="current_password"
                required
                autocomplete="current-password"
            >

            <label for="new_password">New password</label>
            <input
                id="new_password"
                type="password"
                name="password"
                required
                minlength="8"
                autocomplete="new-password"
            >

            <label for="password_confirmation">Confirm new password</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                minlength="8"
                autocomplete="new-password"
            >

            <button type="submit">Change password</button>
        </form>
    @endif
@endsection