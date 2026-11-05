@extends('layouts.auth')

@section('title', 'Create an account')
@section('lead', 'Join the community and start building your watchlist.')

@section('content')
    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="field">
            <label for="name">Name</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                maxlength="255"
                autocomplete="name"
                autofocus
            >
        </div>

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
            >
        </div>

        <div class="field">
            <label for="password">Password (at least 8 characters)</label>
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
            <label for="password_confirmation">Confirm password</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <button class="btn btn-primary" type="submit">Register</button>
    </form>

    <div class="auth-links">
        <p>
            Already registered?
            <a href="{{ route('login') }}">Log in</a>
        </p>
    </div>
@endsection
