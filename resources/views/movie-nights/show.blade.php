@extends('layouts.app')

@section('title', $night->title)

@section('content')
    <a class="back-link" href="{{ route('movie-nights.index') }}">
        <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Movie nights') }}
    </a>

    @php $nightStart = $night->starts_at->timezone(config('app.timezone')); @endphp
    <header class="page-header night-hero">
        <span class="night-date night-date-lg" aria-hidden="true">
            <span class="night-date-month">{{ $nightStart->translatedFormat('M') }}</span>
            <strong>{{ $nightStart->format('j') }}</strong>
            <span class="night-date-day">{{ $nightStart->format('H:i') }}</span>
        </span>
        <div class="night-hero-info">
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) {{ __('Movie night') }}</span>
            <h1>{{ $night->title }}</h1>
            <p class="meta">
                @include('movie-nights.partials.status', ['night' => $night])
                <span>{{ __('Hosted by :name', ['name' => $night->host?->name ?? __('a former member')]) }}</span>
            </p>
        </div>

        <div class="actions">
            @if($canExportCalendar ?? false)
                @include('movie-nights.partials.add-to-calendar')
            @endif
            @can('update', $night)
                <a class="btn btn-secondary" href="{{ route('movie-nights.edit', $night) }}">
                    @include('partials.icon', ['name' => 'edit']) {{ __('Edit') }}
                </a>
            @endcan
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('night') <div class="alert alert-error" role="alert">{{ $message }}</div> @enderror

    @if($night->isCancelled())
        <div class="alert alert-error" role="status">
            {{ $night->cancelled_at
                ? __('This movie night was cancelled on :date.', ['date' => $night->cancelled_at->timezone(config('app.timezone'))->translatedFormat('j M Y')])
                : __('This movie night was cancelled.') }}
        </div>
    @endif

    @if($calendarOutOfDate ?? false)
        <div class="alert alert-error" role="status">
            {{ __('Your calendar copy is out of date — download again.') }}
        </div>
    @endif

    @if($night->status === \App\Support\MovieNightStatus::CONFIRMED && $night->selectedMovie)
        {{-- The selected movie's poster comes from its candidate row, which already has the artwork loaded. --}}
        @php $watchingMovie = $candidates->firstWhere('movie_id', $night->selectedMovie->id)?->movie ?? $night->selectedMovie; @endphp
        <section class="panel night-watching" aria-label="{{ __('We are watching') }}">
            <span class="night-watching-poster" aria-hidden="true">@include('users.partials.poster', ['movie' => $watchingMovie, 'size' => 'w342'])</span>
            <div>
                <h2>@include('partials.icon', ['name' => 'play']) {{ __('We are watching') }}</h2>
                <a href="{{ route('movies.show', $night->selectedMovie->tmdb_id) }}">{{ $night->selectedMovie->title }}</a>
            </div>
        </section>
    @endif

    <section class="panel night-facts">
        <div class="fact-grid facts">
            <p class="fact">
                <strong>{{ __('When:') }}</strong>
                <time datetime="{{ $night->starts_at->toIso8601String() }}">
                    {{ $night->starts_at->timezone(config('app.timezone'))->translatedFormat('l j F Y, H:i') }}
                </time>
                <span class="faint">({{ config('app.timezone') }})</span>
            </p>
            @if($night->location)
                <p class="fact"><strong>{{ __('Where:') }}</strong> {{ $night->location }}</p>
            @endif
            @if($night->meeting_url)
                <p class="fact">
                    <strong>{{ __('Link:') }}</strong>
                    <a href="{{ $night->meeting_url }}" target="_blank" rel="noopener noreferrer">{{ $night->meeting_url }}</a>
                </p>
            @endif
            @if($night->selectedMovie)
                <p class="fact">
                    <strong>{{ __('Watching:') }}</strong>
                    <a href="{{ route('movies.show', $night->selectedMovie->tmdb_id) }}">{{ $night->selectedMovie->title }}</a>
                </p>
            @endif
        </div>

        @if($night->description)
            <div class="overview">
                <h2>{{ __('About') }}</h2>
                <p>{!! nl2br(e($night->description)) !!}</p>
            </div>
        @endif
    </section>

    @include('movie-nights.partials.candidates')

    <div class="section-title"><h2 id="participants">{{ __('Participants (:count)', ['count' => $night->participants->count()]) }}</h2></div>
    <div class="participant-groups">
        @include('movie-nights.partials.participants')
    </div>

    @can('respond', $night)
        @if(in_array($night->status, \App\Support\MovieNightStatus::EDITABLE, true) && ! $night->hasStarted())
            @include('movie-nights.partials.respond')
        @endif
    @endcan

    @can('invite', $night)
        @if(in_array($night->status, \App\Support\MovieNightStatus::EDITABLE, true) && ! $night->hasStarted())
            @include('movie-nights.partials.invite-form')
        @endif
    @endcan

    @can('cancel', $night)
        {{-- A <details> confirmation like «Delete movie» (S2-29), never a JS confirm(). --}}
        <details class="delete-confirmation night-cancel" @if($errors->has('confirm_cancel')) open @endif>
            <summary>{{ __('Cancel this movie night') }}</summary>
            <form method="POST" action="{{ route('movie-nights.cancel', $night) }}">
                @csrf
                <p>{{ __('The night stays in the list as «Cancelled» and can no longer be edited.') }}</p>
                <label class="checkbox">
                    <input type="checkbox" name="confirm_cancel" value="1"> {{ __('Yes, cancel «:title»', ['title' => $night->title]) }}
                </label>
                @error('confirm_cancel') <div class="field-error">{{ $message }}</div> @enderror
                <button class="btn btn-danger btn-sm" type="submit">{{ __('Cancel movie night') }}</button>
            </form>
        </details>
    @endcan
@endsection
