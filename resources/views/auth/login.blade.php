@extends('layouts.auth')

@section('title', 'Log in')
@section('lead', 'Welcome back. Sign in to pick up where you left off.')

@section('content')
    <div class="social-buttons">
        <a class="social-btn" href="{{ route('auth.google') }}">
            @include('partials.icon', ['name' => 'google'])
            Continue with Google
        </a>

        <a class="social-btn" href="{{ route('auth.github') }}">
            @include('partials.icon', ['name' => 'github'])
            Continue with GitHub
        </a>
    </div>

    <div class="divider">or with email</div>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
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
                <label for="password">Password</label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <button class="btn btn-primary" type="submit">Log in</button>
    </form>

    <div class="auth-links">
        <p>
            New here?
            <a href="{{ route('register') }}">Create an account</a>
        </p>
    </div>
@endsection
