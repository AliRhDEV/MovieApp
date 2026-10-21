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
        New here?
        <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection