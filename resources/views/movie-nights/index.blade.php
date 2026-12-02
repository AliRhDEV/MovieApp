@extends('layouts.app')

@section('title', __('Movie nights'))

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'calendar']) {{ __('Movie nights') }}</span>
            <h1>{{ __('Movie nights') }}</h1>
            <p class="page-subtitle">{{ __('Host a night with friends, or see the nights you are invited to.') }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('movie-nights.create') }}">
            @include('partials.icon', ['name' => 'plus']) {{ __('New movie night') }}
        </a>
    </header>

    <nav class="tabs" aria-label="{{ __('Movie nights') }}">
        @foreach(['hosting' => __('Hosting'), 'invited' => __('Invited'), 'past' => __('Past')] as $value => $label)
            <a href="{{ route('movie-nights.index', ['tab' => $value]) }}"
               @if($tab === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if($nights->isEmpty())
        <x-empty-state icon="calendar"
            :title="match($tab) { 'hosting' => __('You are not hosting any movie night yet.'), 'invited' => __('Nobody has invited you yet.'), default => __('No past or cancelled movie nights.') }"
            :text="__('Plan an evening and invite the members you follow.')"
            :action="['label' => __('Create a movie night'), 'url' => route('movie-nights.create')]" />
    @else
        <div class="grid-cards night-grid">
            @foreach($nights as $night)
                @include('movie-nights.partials.night-card', ['night' => $night])
            @endforeach
        </div>

        {{ $nights->links('partials.simple-pager') }}
    @endif
@endsection
