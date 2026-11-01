@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
    <p>
        Enter your email address to request a password reset link.
    </p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <label for="email">Email</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            required
            maxlength="255"
            autocomplete="email"
            autofocus
        >

        <button type="submit">Send reset link</button>
    </form>

    <p>
        <a href="{{ route('login') }}">Back to login</a>
    </p>
@endsection