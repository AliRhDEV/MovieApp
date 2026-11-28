@extends('layouts.auth')

{{-- Second login step (S3-34 FR-2, UI-1). The recovery code field opens with <details>, so no script is needed. --}}
@section('title', __('Two-factor login'))
@section('lead', __('Open your authenticator app and enter the 6-digit code for MovieApplication.'))

@section('content')
    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div class="field">
            <label for="code">{{ __('6-digit code') }}</label>
            <input
                id="code"
                type="text"
                name="code"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9 ]*"
                maxlength="7"
                autofocus
                @error('code') aria-invalid="true" aria-describedby="error-code" @enderror
            >
            @error('code')<p class="field-error" id="error-code">{{ $message }}</p>@enderror
        </div>

        <details class="two-factor-recovery" @error('recovery_code') open @enderror>
            <summary>{{ __('Use a recovery code') }}</summary>
            <div class="field">
                <label for="recovery_code">{{ __('Recovery code') }}</label>
                <input
                    id="recovery_code"
                    type="text"
                    name="recovery_code"
                    autocomplete="off"
                    maxlength="30"
                    @error('recovery_code') aria-invalid="true" aria-describedby="error-recovery-code" @enderror
                >
                @error('recovery_code')<p class="field-error" id="error-recovery-code">{{ $message }}</p>@enderror
            </div>
        </details>

        <button class="btn btn-primary" type="submit">{{ __('Verify') }}</button>
    </form>

    <div class="auth-links">
        <p><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></p>
    </div>
@endsection
