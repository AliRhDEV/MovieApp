@extends('layouts.app')

@section('title', $night->title)

@section('content')
    <a class="back-link" href="{{ route('movie-nights.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) Movie nights
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) Movie night</span>
            <h1>{{ $night->title }}</h1>
            <p class="meta">
                @include('movie-nights.partials.status', ['night' => $night])
                <span>Hosted by {{ $night->host?->name ?? 'a former member' }}</span>
            </p>
        </div>

        <div class="actions">
            @if($canExportCalendar ?? false)
                @include('movie-nights.partials.add-to-calendar')
            @endif
            @can('update', $night)
                <a class="btn btn-secondary" href="{{ route('movie-nights.edit', $night) }}">
                    @include('partials.icon', ['name' => 'edit']) Edit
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
            This movie night was cancelled{{ $night->cancelled_at ? ' on '.$night->cancelled_at->timezone(config('app.timezone'))->format('j M Y') : '' }}.
        </div>
    @endif

    @if($calendarOutOfDate ?? false)
        <div class="alert alert-error" role="status">
            Your calendar copy is out of date — download again.
        </div>
    @endif

    @if($night->status === \App\Support\MovieNightStatus::CONFIRMED && $night->selectedMovie)
        <section class="panel" aria-label="We are watching">
            <h2>We are watching</h2>
            <a href="{{ route('movies.show', $night->selectedMovie->tmdb_id) }}">{{ $night->selectedMovie->title }}</a>
        </section>
    @endif

    <section class="panel">
        <div class="fact-grid facts">
            <p class="fact">
                <strong>When:</strong>
                <time datetime="{{ $night->starts_at->toIso8601String() }}">
                    {{ $night->starts_at->timezone(config('app.timezone'))->format('l j F Y, H:i') }}
                </time>
                <span class="faint">({{ config('app.timezone') }})</span>
            </p>
            @if($night->location)
                <p class="fact"><strong>Where:</strong> {{ $night->location }}</p>
            @endif
            @if($night->meeting_url)
                <p class="fact">
                    <strong>Link:</strong>
                    <a href="{{ $night->meeting_url }}" target="_blank" rel="noopener noreferrer">{{ $night->meeting_url }}</a>
                </p>
            @endif
            @if($night->selectedMovie)
                <p class="fact">
                    <strong>Watching:</strong>
                    <a href="{{ route('movies.show', $night->selectedMovie->tmdb_id) }}">{{ $night->selectedMovie->title }}</a>
                </p>
            @endif
        </div>

        @if($night->description)
            <div class="overview">
                <h2>About</h2>
                <p>{!! nl2br(e($night->description)) !!}</p>
            </div>
        @endif
    </section>

    @include('movie-nights.partials.candidates')

    <div class="section-title"><h2 id="participants">Participants ({{ $night->participants->count() }})</h2></div>
    @include('movie-nights.partials.participants')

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
        <details class="delete-confirmation" @if($errors->has('confirm_cancel')) open @endif>
            <summary>Cancel this movie night</summary>
            <form method="POST" action="{{ route('movie-nights.cancel', $night) }}">
                @csrf
                <p>The night stays in the list as «Cancelled» and can no longer be edited.</p>
                <label class="checkbox">
                    <input type="checkbox" name="confirm_cancel" value="1"> Yes, cancel «{{ $night->title }}»
                </label>
                @error('confirm_cancel') <div class="field-error">{{ $message }}</div> @enderror
                <button class="btn btn-danger btn-sm" type="submit">Cancel movie night</button>
            </form>
        </details>
    @endcan
@endsection
