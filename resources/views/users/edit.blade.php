@extends('layouts.app')

@section('title', __('Edit profile'))
@section('container', 'container-narrow')

@section('content')
    <a class="back-link" href="{{ route('users.show', ['user' => $user->id]) }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to my profile') }}
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'user']) {{ __('Account') }}</span>
            <h1>{{ __('Edit profile') }}</h1>
            <p class="page-subtitle">{{ __('Update how other members see you.') }}</p>
        </div>
    </header>

    @if(session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="settings-layout">
        <nav class="settings-nav" aria-label="{{ __('Account') }}">
            <a href="#settings-profile">@include('partials.icon', ['name' => 'user']) {{ __('Edit profile') }}</a>
            <a href="#settings-privacy">@include('partials.icon', ['name' => 'eye-off']) {{ __('Privacy') }}</a>
            <a href="#settings-notifications">@include('partials.icon', ['name' => 'bell']) {{ __('Notifications') }}</a>
            <a href="{{ route('preferences.edit') }}">@include('partials.icon', ['name' => 'sliders']) {{ __('Preferences') }}</a>
            <a href="#settings-api">@include('partials.icon', ['name' => 'grid']) {{ __('API tokens') }}</a>
            <a href="#settings-data">@include('partials.icon', ['name' => 'bookmark']) {{ __('Download my data') }}</a>
            <a href="#settings-password">@include('partials.icon', ['name' => 'lock']) {{ __('Change password') }}</a>
            <a href="#two-factor">@include('partials.icon', ['name' => 'shield']) {{ __('Two-factor login') }}</a>
            <a class="settings-nav-danger" href="#settings-danger">@include('partials.icon', ['name' => 'trash']) {{ __('Danger zone') }}</a>
        </nav>

        <div class="settings-main">
            <form
                id="settings-profile"
                class="panel"
                method="POST"
                action="{{ route('profile.update') }}"
                enctype="multipart/form-data"
            >
                @csrf
                @method('PATCH')

                <div class="avatar-preview">
                    @if ($user->avatar_path)
                        <img
                            class="avatar avatar-xl"
                            src="{{ asset('storage/'.$user->avatar_path) }}"
                            alt="{{ __('Your current avatar') }}"
                            width="84"
                            height="84"
                        >
                    @else
                        <span class="avatar avatar-xl" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                    <div style="flex:1; min-width:0;">
                        <label for="avatar">{{ __('Avatar') }}</label>
                        <input
                            id="avatar"
                            type="file"
                            name="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            aria-describedby="avatar-help"
                        >
                        <p id="avatar-help" class="hint">
                            {{ __('JPG, PNG or WebP. Maximum 2 MB.') }}
                            {{ __('Leave empty to keep your current avatar.') }}
                        </p>
                    </div>
                </div>

                <div class="field">
                    <label for="name">{{ __('Name') }}</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        maxlength="255"
                        autocomplete="name"
                    >
                </div>

                <div class="field">
                    <label for="email">{{ __('Email') }}</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        maxlength="255"
                        autocomplete="email"
                    >
                </div>

                <div class="field">
                    <label for="bio">{{ __('Bio') }}</label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="5"
                        maxlength="2000"
                        placeholder="{{ __('Tell other members about your taste in movies') }}"
                    >{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">{{ __('Save profile') }}</button>
                </div>
            </form>

            <div class="section-title" id="settings-privacy"><h2>{{ __('Privacy') }}</h2></div>
            <form class="panel" method="POST" action="{{ route('profile.privacy.update') }}">
                @csrf
                @method('PATCH')
                <div class="privacy-option">
                    <label class="privacy-toggle" for="is-profile-public">
                        <input id="is-profile-public" type="checkbox" name="is_profile_public" value="1"
                            role="switch" aria-describedby="public-profile-help"
                            @checked(old('is_profile_public', $user->is_profile_public))>
                        <span class="privacy-toggle-track" aria-hidden="true"></span>
                        <span>{{ __('Public profile') }}</span>
                    </label>
                    <p class="hint" id="public-profile-help">{{ __('Anyone signed in can see your bio, followers and activity.') }}</p>
                </div>
                <div class="privacy-option">
                    <label class="privacy-toggle" for="show-activity">
                        <input id="show-activity" type="checkbox" name="show_activity" value="1"
                            role="switch" aria-describedby="show-activity-help"
                            @checked(old('show_activity', $user->show_activity))>
                        <span class="privacy-toggle-track" aria-hidden="true"></span>
                        <span>{{ __('Show my activity') }}</span>
                    </label>
                    <p class="hint" id="show-activity-help">{{ __('Your reviews and public lists appear on your profile and in followers\' feeds.') }}</p>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">{{ __('Save privacy settings') }}</button>
                </div>
            </form>

            <div class="section-title" id="settings-notifications"><h2>{{ __('Notifications') }}</h2></div>
            <form class="panel" method="POST" action="{{ route('profile.notifications.update') }}">
                @csrf
                @method('PATCH')
                <div class="privacy-option">
                    <label class="privacy-toggle" for="weekly-digest">
                        <input id="weekly-digest" type="checkbox" name="weekly_digest" value="1"
                            role="switch" aria-describedby="weekly-digest-help"
                            @checked(old('weekly_digest', $user->weekly_digest))>
                        <span class="privacy-toggle-track" aria-hidden="true"></span>
                        <span>{{ __('Weekly email') }}</span>
                    </label>
                    <p class="hint" id="weekly-digest-help">{{ __('Every Friday: new releases in your favourite genres, reviews from people you follow and your movie nights.') }}</p>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">{{ __('Save notification settings') }}</button>
                </div>
            </form>

            <div class="section-title" id="settings-api"><h2>{{ __('API tokens') }}</h2></div>
            <div class="panel">
                <p>{{ __('Let your own scripts and apps use your account through the MovieApplication API.') }}</p>
                <a class="btn btn-secondary" href="{{ route('api-tokens.index') }}">{{ __('Manage API tokens') }}</a>
            </div>

            <div class="section-title" id="settings-data"><h2>{{ __('Download my data') }}</h2></div>
            <div class="panel">
                <p>{{ __('Save a copy of your profile, reviews, lists, watchlist, watch history, follows, movie nights, messages and preferences.') }}</p>
                <p class="hint">{{ __('Your download is a ZIP containing JSON and CSV files. You may be asked to confirm your password first.') }}</p>
                <form method="POST" action="{{ route('profile.export') }}">
                    @csrf
                    <button class="btn btn-secondary" type="submit">{{ __('Download my data (.zip)') }}</button>
                </form>
            </div>

            <div class="section-title" id="settings-password"><h2>{{ __('Change password') }}</h2></div>

            @if ($user->password === null)
                <p class="alert alert-info">
                    {{ __('Your account uses Google or GitHub sign-in.') }}
                    {{ __('To create a local password, log out and select') }}
                    <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
                    {{ __('on the login page.') }}
                </p>
            @else
                <form
                    class="panel"
                    method="POST"
                    action="{{ route('profile.password.update') }}"
                >
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label for="current_password">{{ __('Current password') }}</label>
                        <input
                            id="current_password"
                            type="password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="new_password">{{ __('New password') }}</label>
                            <input
                                id="new_password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="field">
                            <label for="password_confirmation">{{ __('Confirm new password') }}</label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <div class="form-actions" style="margin-top:6px;">
                        <button class="btn btn-primary" type="submit">
                            @include('partials.icon', ['name' => 'lock']) {{ __('Change password') }}
                        </button>
                    </div>
                </form>
            @endif

            @include('users.partials.two-factor')

            <div class="section-title" id="settings-danger"><h2>{{ __('Danger zone') }}</h2></div>
            <section class="panel account-danger-zone">
                <p>{{ __('Deleting your account permanently removes your profile and related data.') }}</p>
                <details class="delete-confirmation"
                    @if($errors->has('current_password') || $errors->has('confirm_text') || $errors->has('account')) open @endif>
                    <summary>{{ __('Delete my account') }}</summary>
                    <form method="POST" action="{{ route('profile.destroy') }}">
                        @csrf
                        @method('DELETE')
                        @if($user->password === null)
                            {{-- The word to type stays DELETE in every language (DeleteAccountRequest checks it). --}}
                            <label for="confirm-text">{{ __('Type DELETE to confirm') }}</label>
                            <input id="confirm-text" type="text" name="confirm_text" autocomplete="off" required @error('confirm_text') aria-invalid="true" aria-describedby="error-confirm-text" @enderror>
                            @error('confirm_text') <p class="field-error" id="error-confirm-text">{{ $message }}</p> @enderror
                        @else
                            <label for="delete-current-password">{{ __('Current password') }}</label>
                            <input id="delete-current-password" type="password" name="current_password"
                                autocomplete="current-password" required @error('current_password') aria-invalid="true" aria-describedby="error-current-password" @enderror>
                            @error('current_password') <p class="field-error" id="error-current-password">{{ $message }}</p> @enderror
                        @endif
                        @error('account') <p class="field-error">{{ $message }}</p> @enderror
                        <button class="btn btn-danger" type="submit">{{ __('Delete my account permanently') }}</button>
                    </form>
                </details>
            </section>
        </div>
    </div>
@endsection
