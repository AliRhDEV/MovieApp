@extends('layouts.auth')

@section('title', __('Reset password'))
@section('lead', __('Choose a new password for your account.'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label for="email">{{ __('Email') }}</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $email) }}"
                required
                maxlength="255"
                autocomplete="email"
            >
        </div>

        <div class="field">
            <label for="password">{{ __('New password') }}</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <div class="field">
            <label for="password_confirmation">{{ __('Confirm new password') }}</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <button class="btn btn-primary" type="submit">{{ __('Reset password') }}</button>
    </form>

    <div class="auth-links">
        <p>
            <a href="{{ route('password.request') }}">{{ __('Request a new reset link') }}</a>
        </p>
        <p>
            <a href="{{ route('login') }}">{{ __('Back to login') }}</a>
        </p>
    </div>
@endsection
