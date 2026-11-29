@extends('layouts.app')

@section('title', __('API tokens'))
@section('container', 'container-tight')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/api-tokens.css') }}">
@endpush

@section('content')
    <a class="back-link" href="{{ route('profile.edit') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to edit profile') }}
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'lock']) {{ __('Account') }}</span>
            <h1>{{ __('API tokens') }}</h1>
            <p class="page-subtitle">{{ __('Let your own scripts and apps use your account through the MovieApplication API.') }}</p>
        </div>
    </header>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    {{-- UI-1: the plain token is shown once, right after it was created. --}}
    @if ($plainToken)
        <section class="panel api-token-new" data-feature="api-token-plain">
            <p><strong>{{ __('Copy it now, you will not see it again.') }}</strong></p>
            <label for="api-token-plain">{{ __('Your new token') }}</label>
            <div class="api-token-copy">
                <input id="api-token-plain" type="text" value="{{ $plainToken }}" readonly dir="ltr" spellcheck="false" autocomplete="off">
                <button class="btn btn-secondary" type="button" data-copy-target="api-token-plain" data-copied-label="{{ __('Copied') }}">
                    {{ __('Copy') }}
                </button>
            </div>
            <p class="hint">{{ __('Send it in the Authorization header: Bearer followed by the token.') }}</p>
        </section>
    @endif

    <div class="section-title"><h2>{{ __('Create a token') }}</h2></div>
    <form class="panel" method="POST" action="{{ route('api-tokens.store') }}">
        @csrf
        <div class="field">
            <label for="token-name">{{ __('Token name') }}</label>
            <input id="token-name" type="text" name="name" value="{{ old('name') }}" required minlength="3" maxlength="40"
                aria-describedby="token-name-help" @error('name') aria-invalid="true" @enderror>
            <p class="hint" id="token-name-help">{{ __('For example the app or script that will use it. 3 to 40 characters.') }}</p>
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="field api-token-access">
            <legend>{{ __('Access') }}</legend>
            <label>
                <input type="radio" name="access" value="read" @checked(old('access', 'read') === 'read')>
                {{ __('Read only') }} <span class="hint">{{ __('Your profile, watchlist, reviews, lists and feed.') }}</span>
            </label>
            <label>
                <input type="radio" name="access" value="write" @checked(old('access') === 'write')>
                {{ __('Read and write') }} <span class="hint">{{ __('Also add or remove watchlist movies and write, edit or delete your reviews.') }}</span>
            </label>
            @error('access')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit" @disabled($tokens->count() >= $maxTokens)>
                @include('partials.icon', ['name' => 'plus']) {{ __('Create token') }}
            </button>
            <span class="hint">{{ __(':used of :max tokens used.', ['used' => $tokens->count(), 'max' => $maxTokens]) }}</span>
        </div>
    </form>

    <div class="section-title"><h2>{{ __('Your tokens') }}</h2></div>
    @if ($tokens->isEmpty())
        <div class="empty-state">
            <p>{{ __('You have no API tokens.') }}</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table" data-feature="api-token-list">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Name') }}</th>
                        <th scope="col">{{ __('Access') }}</th>
                        <th scope="col">{{ __('Last used') }}</th>
                        <th scope="col">{{ __('Created') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tokens as $token)
                        <tr>
                            <td dir="auto">{{ $token->name }}</td>
                            <td>
                                @if ($token->can('write'))
                                    <span class="badge badge-accent">{{ __('Read and write') }}</span>
                                @else
                                    <span class="badge">{{ __('Read only') }}</span>
                                @endif
                            </td>
                            <td>{{ $token->last_used_at ? $token->last_used_at->diffForHumans() : __('Never') }}</td>
                            <td>{{ $token->created_at->translatedFormat('M j, Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}"
                                    data-confirm="{{ __('Revoke this token? Apps using it stop working at once.') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">{{ __('Revoke') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="hint">{{ __('How to use the API: see docs/api.md in the project repository.') }}</p>
@endsection

@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
@endpush
