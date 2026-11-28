@extends('layouts.auth')

@section('title', __('Confirm password'))
@section('lead', __('Please confirm your password before downloading your account data.'))

@section('content')
    @if(auth()->user()->password === null)
        <p>{{ __('Your account uses Google or GitHub sign-in.') }}
            {{ __('To create a local password, log out and select') }}
            <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            {{ __('on the login page.') }}</p>
    @else
        <form method="POST" action="{{ route('password.confirm.store') }}">
            @csrf
            <div class="field">
                <label for="password">{{ __('Current password') }}</label>
                <input id="password" type="password" name="password"
                    autocomplete="current-password" required autofocus>
            </div>
            <button class="btn btn-primary" type="submit">{{ __('Confirm password') }}</button>
        </form>
    @endif

    <div class="auth-links">
        <a href="{{ route('profile.edit') }}">{{ __('Back to profile settings') }}</a>
    </div>
@endsection
