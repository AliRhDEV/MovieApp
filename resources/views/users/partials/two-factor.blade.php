{{-- Two-factor login card on the account page (S3-34 FR-1, FR-3). --}}
@inject('twoFactor', 'App\Services\TwoFactorService')
@php
    $pendingSecret = $user->two_factor_secret !== null && ! $user->hasTwoFactorEnabled();
    $recoveryCodes = session('two_factor_recovery_codes');
@endphp

<div class="section-title" id="two-factor"><h2>{{ __('Two-factor login') }}</h2></div>
<section class="panel two-factor-panel">
    @error('two_factor')
        <p class="alert alert-error" role="alert">{{ $message }}</p>
    @enderror

    @if ($user->password === null)
        <p class="muted">{{ __('Your account uses Google or GitHub sign-in, which has its own two-factor protection.') }}</p>
    @elseif ($user->hasTwoFactorEnabled())
        <p>
            <span class="badge badge-success">{{ __('On') }}</span>
            {{ __('Since :date. At login you will be asked for a code from your authenticator app.', ['date' => $user->two_factor_confirmed_at->translatedFormat('M j, Y')]) }}
        </p>

        @if ($recoveryCodes)
            <div class="alert alert-info" role="status">
                <p><strong>{{ __('Save these recovery codes now. They will not be shown again.') }}</strong></p>
                <p>{{ __('Each code works once, if you lose your phone.') }}</p>
                <ul class="recovery-codes">
                    @foreach ($recoveryCodes as $recoveryCode)
                        <li><code>{{ $recoveryCode }}</code></li>
                    @endforeach
                </ul>
            </div>
        @else
            <p class="muted">{{ __('Recovery codes left: :count', ['count' => count($user->two_factor_recovery_codes ?? [])]) }}</p>
        @endif

        <div class="two-factor-actions">
            <form method="POST" action="{{ route('two-factor.recovery') }}">
                @csrf
                <label for="two-factor-regenerate-password">{{ __('Current password') }}</label>
                <input id="two-factor-regenerate-password" type="password" name="two_factor_password" required autocomplete="current-password">
                <button class="btn btn-secondary" type="submit">{{ __('Regenerate codes') }}</button>
            </form>

            <form method="POST" action="{{ route('two-factor.disable') }}">
                @csrf
                @method('DELETE')
                <label for="two-factor-disable-password">{{ __('Current password') }}</label>
                <input id="two-factor-disable-password" type="password" name="two_factor_password" required autocomplete="current-password">
                <button class="btn btn-danger" type="submit">{{ __('Disable two-factor') }}</button>
            </form>
        </div>
    @elseif ($pendingSecret)
        <p>{{ __('Scan this QR code with Google Authenticator or Microsoft Authenticator, or type the key by hand.') }}</p>
        <div class="two-factor-setup">
            <div class="two-factor-qr" role="img" aria-label="{{ __('QR code for your authenticator app') }}">
                {!! $twoFactor->qrCodeSvg($twoFactor->otpauthUrl($user, $user->two_factor_secret)) !!}
            </div>
            <p>{{ __('Key') }}: <code class="two-factor-secret">{{ $user->two_factor_secret }}</code></p>
        </div>

        <form method="POST" action="{{ route('two-factor.confirm') }}">
            @csrf
            <div class="field">
                <label for="two-factor-code">{{ __('6-digit code') }}</label>
                <input id="two-factor-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                       pattern="[0-9 ]*" maxlength="7" required
                       @error('code') aria-invalid="true" aria-describedby="error-two-factor-code" @enderror>
                @error('code')<p class="field-error" id="error-two-factor-code">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary" type="submit">{{ __('Confirm') }}</button>
        </form>
    @else
        <p>{{ __('Protect your account with a code from an authenticator app, asked after your password.') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <div class="field">
                <label for="two-factor-enable-password">{{ __('Current password') }}</label>
                <input id="two-factor-enable-password" type="password" name="two_factor_password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary" type="submit">
                @include('partials.icon', ['name' => 'lock']) {{ __('Enable two-factor') }}
            </button>
        </form>
    @endif
</section>
