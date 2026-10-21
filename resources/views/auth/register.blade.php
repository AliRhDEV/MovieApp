@extends('layouts.auth')

@section('title', 'Create an account')

@section('content')
    <form method="POST" action="{{ route('register.store') }}">
        @csrf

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

        <label for="email">Email</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            required
            maxlength="255"
            autocomplete="username"
        >

        <label for="password">Password (at least 8 characters)</label>
        <input
            id="password"
            type="password"
            name="password"
            required
            minlength="8"
            autocomplete="new-password"
        >

        <label for="password_confirmation">Confirm password</label>
        <input
            id="password_confirmation"
            type="password"
            name="password_confirmation"
            required
            minlength="8"
            autocomplete="new-password"
        >

        <button type="submit">Register</button>
    </form>

    <p>
        Already registered?
        <a href="{{ route('login') }}">Log in</a>
    </p>
@endsection