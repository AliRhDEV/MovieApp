@extends('layouts.auth')

@section('title', __('Log in'))
@section('lead', __('Welcome back. Sign in to pick up where you left off.'))

@section('content')
    <div class="social-buttons">
        <a class="social-btn" href="{{ route('auth.google') }}">
            @include('partials.icon', ['name' => 'google'])
            {{ __('Continue with Google') }}
        </a>

        <a class="social-btn" href="{{ route('auth.github') }}">
            @include('partials.icon', ['name' => 'github'])
            {{ __('Continue with GitHub') }}
        </a>
    </div>

    <div class="divider">{{ __('or with email') }}</div>

    <form method="POST" action="{{ route('login.store') }}">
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
                autocomplete="username"
                placeholder="you@example.com"
                autofocus
            >
        </div>

        <div class="field">
            <div class="label-row">
                <label for="password">{{ __('Password') }}</label>
                <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            {{ __('Remember me') }}
        </label>

        <button class="btn btn-primary" type="submit">{{ __('Log in') }}</button>
    </form>

    <div class="auth-links">
        <p>
            {{ __('New here?') }}
            <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
        </p>
    </div>
@endsection
