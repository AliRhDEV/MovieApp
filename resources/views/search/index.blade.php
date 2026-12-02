@extends('layouts.app')

@section('title', $query !== '' ? __('Search: :query', ['query' => $query]) : __('Search'))
@section('container', 'container-narrow')

@php
    $tabs = [
        'all' => __('All'),
        'movies' => __('Movies'),
        'people' => __('People'),
        'members' => __('Members'),
        'lists' => __('Lists'),
        'rooms' => __('Rooms'),
    ];
    $headings = [
        'movies' => [__('Movies'), 'film'],
        'people' => [__('People'), 'user'],
        'members' => [__('Members'), 'users'],
        'lists' => [__('Public lists'), 'list'],
        'rooms' => [__('Discussion rooms'), 'message'],
    ];
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('Search') }}</h1>
            <p class="page-sub">{{ __('Find movies, people, members, public lists and discussion rooms.') }}</p>
        </div>
    </div>

    <form class="search-page-form" method="GET" action="{{ route('search.index') }}" role="search">
        <label class="sr-only" for="search-q">{{ __('Search') }}</label>
        <input id="search-q" type="search" name="q" value="{{ $query }}" maxlength="60" autocomplete="off"
               placeholder="{{ __('Search movies, people, members, lists and rooms') }}" autofocus>
        @if($type !== 'all')
            <input type="hidden" name="type" value="{{ $type }}">
        @endif
        <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'search']) {{ __('Search') }}</button>
    </form>

    @if($query === '' || $tooShort)
        <p class="hint">{{ __('Type at least 2 characters to search.') }}</p>
    @else
        <nav class="search-tabs" aria-label="{{ __('Search results') }}">
            @foreach($tabs as $key => $label)
                <a class="chip" href="{{ route('search.index', ['q' => $query] + ($key === 'all' ? [] : ['type' => $key])) }}"
                   @if($type === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @if($unavailable)
            <x-tmdb-unavailable :message="__('Movies are unavailable right now.')" />
        @endif

        @if($type === 'all')
            @foreach($headings as $key => [$heading, $icon])
                @if(! empty($groups[$key]))
                    <section class="search-group" aria-labelledby="group-{{ $key }}">
                        <div class="section-title">
                            <h2 id="group-{{ $key }}">@include('partials.icon', ['name' => $icon]) {{ $heading }}</h2>
                            <a href="{{ route('search.index', ['q' => $query, 'type' => $key]) }}">{{ __('See all') }}</a>
                        </div>
                        @include('search.partials.result-list', ['items' => $groups[$key], 'icon' => $icon, 'query' => $query])
                    </section>
                @endif
            @endforeach

            @if(! $hasResults && ! $unavailable)
                <x-empty-state icon="search" :title="__('No results for :query', ['query' => $query])"
                               :text="__('Try another spelling or fewer letters.')" />
            @endif
        @elseif($paginator)
            @if($paginator->isNotEmpty())
                <p class="hint" role="status">{{ trans_choice(':count result|:count results', $paginator->total()) }}</p>
                @include('search.partials.result-list', ['items' => $paginator->items(), 'icon' => $headings[$type][1], 'query' => $query])
                {{ $paginator->links('partials.simple-pager') }}
            @else
                <x-empty-state icon="search" :title="__('No results for :query', ['query' => $query])"
                               :text="__('Try another spelling or fewer letters.')" />
            @endif
        @endif
    @endif
@endsection
