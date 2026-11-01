@extends('layouts.auth')

@section('title', 'Log in')

@section('content')
    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label for="email">Email</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            required
            maxlength="255"
            autocomplete="username"
            autofocus
        >

        <label for="password">Password</label>
        <input
            id="password"
            type="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">Log in</button>
    </form>

    <p>
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </p>

    <p style="text-align:center;">
        <a
            href="{{ route('auth.google') }}"
            style="display:block; padding:12px; border:1px solid #9ca3af; border-radius:6px; text-decoration:none; text-align:center;"
        >
            Continue with Google
        </a>
    </p>

    <p style="text-align:center;">
        <a
            href="{{ route('auth.github') }}"
            style="display:block; padding:12px; border:1px solid #9ca3af; border-radius:6px; text-decoration:none; text-align:center;"
        >
            Continue with GitHub
        </a>
    </p>

    <p>
        New here?
        <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection