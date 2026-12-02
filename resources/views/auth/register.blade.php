@extends('layouts.auth')

@section('title', __('Create an account'))
@section('lead', __('Join the community and start building your watchlist.'))

@section('content')
    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="field">
            <label for="name">{{ __('Name') }}</label>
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
            >
        </div>

        <div class="field">
            <label for="password">{{ __('Password (at least 8 characters)') }}</label>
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
            <label for="password_confirmation">{{ __('Confirm password') }}</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <p class="hint terms-note">
            {!! __('By creating an account you agree to the :terms and the :privacy.', [
                'terms' => '<a href="'.e(route('pages.terms')).'" target="_blank" rel="noopener">'.e(__('Terms of use')).'</a>',
                'privacy' => '<a href="'.e(route('pages.privacy')).'" target="_blank" rel="noopener">'.e(__('Privacy policy')).'</a>',
            ]) !!}
        </p>

        <button class="btn btn-primary" type="submit">{{ __('Register') }}</button>
    </form>

    <div class="auth-links">
        <p>
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        </p>
    </div>
@endsection
