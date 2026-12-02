@extends('layouts.app')

@section('title', __('Actor connections'))

@php
    // Every sentence the script shows, translated here so public/js/connections-graph.js has no text of its own.
    $labels = [
        'searching' => __('Searching…'),
        'noResults' => __('No results for :query', ['query' => ':query']),
        'pickerFailed' => __('Search is not available right now.'),
        'pickBoth' => __('Pick both people from the suggestions.'),
        'pickOne' => __('Pick a person from the suggestions.'),
        'pickDifferent' => __('Pick two different people.'),
        'working' => __('Looking for a connection…'),
        'exploring' => __('Loading co-stars…'),
        'degreesOne' => __(':count degree', ['count' => ':count']),
        'degreesMany' => __(':count degrees', ['count' => ':count']),
        'connected' => __(':from and :to are connected.', ['from' => ':from', 'to' => ':to']),
        'busy' => __('Too many searches. Try again in a minute.'),
        'failed' => __('Something went wrong. Please try again.'),
        'unavailable' => __('Movie data is temporarily unavailable. Please try again later.'),
        'linkCopied' => __('Link copied.'),
        'copyFailed' => __('Copy the address from your browser to share this connection.'),
        'person' => __('Person'),
        'movie' => __('Movie'),
        'pathGraph' => __('Connection graph. The same chain is listed below.'),
        'exploreGraph' => __('Co-star network. Use Tab to move between people, Enter to show their co-stars.'),
        'sharedOne' => __(':count shared movie', ['count' => ':count']),
        'sharedMany' => __(':count shared movies', ['count' => ':count']),
        'sharedWith' => __('Movies with :name', ['name' => ':name']),
        'showCostars' => __('Show co-stars'),
        'openPage' => __('Open page'),
        'maxPeople' => __('The graph shows at most :count people.', ['count' => ':count']),
        'peopleShown' => __(':count people shown', ['count' => ':count']),
        'noCostars' => __('No co-stars found for this person.'),
        'selected' => __(':name selected', ['name' => ':name']),
    ];
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('Actor connections') }}</h1>
            <p class="page-sub">{{ __('How is one actor connected to another? Find the shortest chain of movies, or explore who someone has worked with.') }}</p>
        </div>
    </div>

    <div data-connections
         data-path-url="{{ route('connections.path') }}"
         data-explore-url="{{ route('connections.explore', ['tmdbId' => 0]) }}"
         data-suggest-url="{{ route('search.suggest') }}"
         data-page-url="{{ route('connections.index') }}"
         data-from="{{ $from }}" data-to="{{ $to }}"
         data-from-name="{{ $fromPerson['title'] ?? '' }}" data-to-name="{{ $toPerson['title'] ?? '' }}"
         data-max-nodes="60"
         data-labels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}">

        <div class="cx-tabs" role="tablist" aria-label="{{ __('Mode') }}">
            <button class="chip" type="button" role="tab" id="cx-tab-path" aria-controls="cx-panel-path" aria-selected="true" data-tab="path">{{ __('Find a connection') }}</button>
            <button class="chip" type="button" role="tab" id="cx-tab-explore" aria-controls="cx-panel-explore" aria-selected="false" data-tab="explore" tabindex="-1">{{ __('Explore') }}</button>
        </div>

        {{-- ---- Mode 1: the shortest chain between two people ---- --}}
        <section class="card cx-panel" id="cx-panel-path" role="tabpanel" aria-labelledby="cx-tab-path" data-panel="path">
            <form class="cx-form" data-path-form novalidate>
                @include('connections.partials.picker', ['key' => 'from', 'label' => __('First person')])
                @include('connections.partials.picker', ['key' => 'to', 'label' => __('Second person')])
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'users']) {{ __('Find the connection') }}
                </button>
            </form>

            <p class="cx-message" data-path-message hidden></p>

            <div class="cx-result" data-path-result hidden>
                <div class="cx-summary">
                    <span class="cx-badge" data-degrees></span>
                    <button class="btn btn-secondary" type="button" data-share>
                        @include('partials.icon', ['name' => 'globe']) {{ __('Share this connection') }}
                    </button>
                </div>
                <div class="cx-graph cx-path-graph" data-path-graph></div>
                <ol class="cx-list" data-path-list aria-label="{{ __('The chain of movies') }}"></ol>
            </div>
        </section>

        {{-- ---- Mode 2: one person's co-stars ---- --}}
        <section class="card cx-panel" id="cx-panel-explore" role="tabpanel" aria-labelledby="cx-tab-explore" data-panel="explore" hidden>
            <form class="cx-form" data-explore-form novalidate>
                @include('connections.partials.picker', ['key' => 'explore', 'label' => __('Person')])
                <button class="btn btn-primary" type="submit">
                    @include('partials.icon', ['name' => 'search']) {{ __('Explore') }}
                </button>
            </form>

            <p class="cx-message" data-explore-message hidden></p>

            <div class="cx-explore" data-explore-result hidden>
                <div class="cx-graph cx-explore-graph" data-explore-graph></div>
                <aside class="cx-detail" data-explore-detail aria-live="polite"></aside>
            </div>
            <p class="muted text-sm" data-explore-count hidden></p>
        </section>

        <p class="sr-only" role="status" aria-live="polite" data-status></p>

        <p class="attribution muted text-sm">
            {{ __('Movie and people data comes from TMDB. This product uses the TMDB API but is not endorsed or certified by TMDB.') }}
        </p>
    </div>

    <script src="{{ asset('js/vendor/d3.min.js') }}" defer></script>
    <script src="{{ asset('js/connections-graph.js') }}" defer></script>
@endsection
