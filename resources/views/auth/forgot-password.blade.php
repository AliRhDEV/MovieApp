@extends('layouts.auth')

@section('title', 'Forgot password')
@section('lead', 'Enter your email address to request a password reset link.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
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
                autocomplete="email"
                placeholder="you@example.com"
                autofocus
            >
        </div>

        <button class="btn btn-primary" type="submit">Send reset link</button>
    </form>

    <div class="auth-links">
        <p>
            <a href="{{ route('login') }}">Back to login</a>
        </p>
    </div>
@endsection
