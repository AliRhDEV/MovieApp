@extends('layouts.auth')

@section('title', 'Reset password')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Email</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email', $email) }}"
            required
            maxlength="255"
            autocomplete="email"
        >

        <label for="password">New password</label>
        <input
            id="password"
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

        <button type="submit">Reset password</button>
    </form>

    <p>
        <a href="{{ route('password.request') }}">Request a new reset link</a>
    </p>

    <p>
        <a href="{{ route('login') }}">Back to login</a>
    </p>
@endsection