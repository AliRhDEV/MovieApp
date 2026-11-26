@extends('layouts.auth')

@section('title', __('Forgot password'))
@section('lead', __('Enter your email address to request a password reset link.'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="field">
            <label for="email">{{ __('Email') }}</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                maxlength="255"
                autocomplete="email"
                placeholder="you@example.com"
                autofocus
            >
        </div>

        <button class="btn btn-primary" type="submit">{{ __('Send reset link') }}</button>
    </form>

    <div class="auth-links">
        <p>
            <a href="{{ route('login') }}">{{ __('Back to login') }}</a>
        </p>
    </div>
@endsection
