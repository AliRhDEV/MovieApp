{{--
    Search box in the top bar (S4-16). Without JavaScript the icon is a plain link to /search.
    public/js/global-search.js opens the panel, shows suggestions as you type and follows the ARIA combobox pattern.
--}}
@php
    $searchLabels = [
        'movies' => __('Movies'),
        'people' => __('People'),
        'members' => __('Members'),
        'lists' => __('Public lists'),
        'rooms' => __('Discussion rooms'),
        'searching' => __('Searching…'),
        'noResults' => __('No results for :query', ['query' => ':query']),
        'unavailable' => __('Movies are unavailable right now.'),
        'busy' => __('Search is busy. Try again in a moment.'),
        'failed' => __('Search is not available right now.'),
        'seeAll' => __('See all results for :query', ['query' => ':query']),
        'resultsOne' => __(':count result', ['count' => ':count']),
        'resultsMany' => __(':count results', ['count' => ':count']),
    ];
@endphp
<div class="global-search" data-global-search
     data-suggest-url="{{ route('search.suggest') }}"
     data-search-url="{{ route('search.index') }}"
     data-labels="{{ json_encode($searchLabels, JSON_UNESCAPED_UNICODE) }}">
    <a class="icon-button" href="{{ route('search.index') }}" data-search-toggle
       aria-label="{{ __('Search') }}" title="{{ __('Search') }} ( / )"
       aria-expanded="false" aria-controls="global-search-panel">
        @include('partials.icon', ['name' => 'search'])
    </a>

    <div class="global-search-panel" id="global-search-panel" data-search-panel hidden>
        <form action="{{ route('search.index') }}" method="GET" role="search">
            <label class="sr-only" for="global-search-input">{{ __('Search') }}</label>
            <input id="global-search-input" type="search" name="q" autocomplete="off" maxlength="60"
                   role="combobox" aria-autocomplete="list" aria-expanded="false"
                   aria-controls="global-search-list" aria-activedescendant=""
                   placeholder="{{ __('Search movies, people, members, lists and rooms') }}">
        </form>
        <p class="global-search-note" data-search-note hidden></p>
        <div class="global-search-list" id="global-search-list" role="listbox"
             aria-label="{{ __('Suggestions') }}" hidden></div>
        <p class="sr-only" role="status" aria-live="polite" data-search-status></p>

        {{-- Icons copied by the script, one per group. --}}
        <template data-search-icons>
            <span data-icon="movies">@include('partials.icon', ['name' => 'film'])</span>
            <span data-icon="people">@include('partials.icon', ['name' => 'user'])</span>
            <span data-icon="members">@include('partials.icon', ['name' => 'users'])</span>
            <span data-icon="lists">@include('partials.icon', ['name' => 'list'])</span>
            <span data-icon="rooms">@include('partials.icon', ['name' => 'message'])</span>
        </template>
    </div>
</div>
<script src="{{ asset('js/global-search.js') }}" defer></script>
