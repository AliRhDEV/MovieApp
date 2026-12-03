@extends('layouts.app')

@section('title', __('Ask MovieApp'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assistant.css') }}">
@endpush

@section('content')
    <header class="page-header page-intro">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'sparkles']) {{ __('AI assistant') }}</span>
            <h1>{{ __('Ask MovieApp') }}</h1>
            <p class="page-subtitle">{{ __('Describe what you feel like watching, in your own words.') }}</p>
        </div>
    </header>

    @if (! $enabled || session('assistant_resting'))
        {{-- FR-9: no key or provider down. --}}
        <div class="alert alert-info" role="status" data-feature="assistant-resting">
            {{ __('The assistant is resting. Try «For you» instead.') }}
            &middot; <a href="{{ route('for-you.index') }}">{{ __('For you') }}</a>
        </div>
    @else
        @if ($expired)
            <p class="alert alert-info" role="status">{{ __('This answer has expired. Please ask again.') }}</p>
        @endif
                @if (session('assistant_done'))
            <p class="alert alert-success" role="status">
                {{ session('assistant_done') }}
                @if (session('assistant_done_url'))
                    &middot; <a href="{{ session('assistant_done_url') }}">{{ __('See it') }}</a>
                @endif
            </p>
        @endif

        @if ($proposal)
            @include('assistant.partials.proposal', ['proposal' => $proposal, 'actionsLeft' => $actionsLeft])
        @endif

        <form class="panel assistant-form" method="POST" action="{{ route('assistant.ask') }}" data-assistant-form>
            @csrf
            <label for="assistant-prompt">{{ __('What do you feel like watching?') }}</label>
            <textarea id="assistant-prompt" data-ask-input name="prompt" rows="3" minlength="5" maxlength="300" required dir="auto"
                aria-describedby="assistant-prompt-help" @error('prompt') aria-invalid="true" @enderror>{{ old('prompt', $result['prompt'] ?? '') }}</textarea>
            <p class="hint" id="assistant-prompt-help">
                {{ __('5 to 300 characters.') }}
                {{ trans_choice(':count question left today.|:count questions left today.', $questionsLeft) }}
            </p>
            @error('prompt')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <div class="assistant-examples" aria-label="{{ __('Examples') }}">
                @foreach ([
                    __('A short sci-fi movie with a twist ending, like Inception but easier to follow'),
                    __('Something funny for a family night tonight'),
                    __('A feel-good romance from the 90s'),
                    __('A tense thriller under two hours'),
                ] as $example)
                    <button class="chip" type="button" data-example="{{ $example }}">{{ $example }}</button>
                @endforeach
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit" @disabled($questionsLeft === 0)>
                    @include('partials.icon', ['name' => 'search']) {{ __('Ask') }}
                </button>
                {{-- NFR-2: the three steps while the answer is prepared. --}}
                <p class="assistant-progress hint" aria-live="polite" hidden
                   data-steps="{{ json_encode([__('Understanding...'), __('Searching...'), __('Explaining...')], JSON_UNESCAPED_UNICODE) }}"></p>
            </div>
        </form>

        @if ($result)
            <section class="assistant-answer" data-feature="assistant-answer" aria-labelledby="assistant-answer-title">
                <div class="assistant-bubble" dir="auto">{{ $result['prompt'] }}</div>

                <h2 id="assistant-answer-title" class="sr-only">{{ __('Suggestions') }}</h2>

                @if ($result['picks'] === [])
                    <div class="empty-state">
                        <p>{{ __('No movies matched. Try asking in other words.') }}</p>
                    </div>
                @else
                    <div class="movie-grid">
                        @foreach ($result['picks'] as $movie)
                            <div class="assistant-pick">
                                @include('movies.partials.movie-card', ['movie' => $movie, 'watchlistTmdbIds' => $watchlistTmdbIds])
                                <p class="assistant-reason" dir="auto">{{ $movie['reason'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($result['more_available'])
                        <form method="POST" action="{{ route('assistant.more') }}" data-assistant-form>
                            @csrf
                            <input type="hidden" name="request_id" value="{{ $requestId }}">
                            <button class="btn btn-secondary" type="submit" @disabled($questionsLeft === 0)>{{ __('Show me something else') }}</button>
                        </form>
                    @endif
                @endif

                {{-- FR-11 --}}
                <p class="hint assistant-disclaimer"><span class="badge">{{ __('AI') }}</span> {{ __('AI-generated, based on TMDB data and member reviews.') }}</p>
            </section>
        @endif

        {{-- Final defense: ask MovieApp to DO something. Nothing happens before the member confirms. --}}
        <form class="panel assistant-form assistant-act-form" method="POST" action="{{ route('assistant.act') }}" data-action-form>
            @csrf
            @if ($requestId)
                <input type="hidden" name="request_id" value="{{ $requestId }}">
            @endif
            <label for="assistant-action">{{ __('Or ask MovieApp to do something') }}</label>
            <input id="assistant-action" name="action" minlength="3" maxlength="300" required dir="auto"
                value="{{ old('action') }}" aria-describedby="assistant-action-help">
            <p class="hint" id="assistant-action-help">
                {{ __('Add a movie to your watchlist, rate a movie or create a movie night. You will confirm before anything happens.') }}
            </p>

            <div class="assistant-examples" aria-label="{{ __('Examples') }}">
                @foreach ([
                    __('Add the second one to my watchlist'),
                    __('Rate Dune 4 stars'),
                    __('Create a movie night on Friday with Sara and Omar'),
                ] as $example)
                    <button class="chip" type="button" data-action-example="{{ $example }}">{{ $example }}</button>
                @endforeach
            </div>

            <div class="form-actions">
                <button class="btn btn-secondary" type="submit" @disabled($questionsLeft === 0)>{{ __('Prepare') }}</button>
            </div>
        </form>
    @endif

    @include('movies.partials.preview-dialog')
@endsection

@push('scripts')
    <script src="{{ asset('js/assistant.js') }}" defer></script>
@endpush
