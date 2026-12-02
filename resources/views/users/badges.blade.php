@extends('layouts.app')

@section('title', __(':name\'s badges', ['name' => $profileUser->name]))
@section('container', 'container-narrow')

@section('content')
    <a class="back-link" href="{{ route('users.show', ['user' => $profileUser->id]) }}"><span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to profile') }}</a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'star']) {{ __('Badges') }}</span>
            <h1>{{ __(':name\'s badges', ['name' => $profileUser->name]) }}</h1>
        </div>
    </header>

    @include('users.partials.profile-tabs', ['profileUser' => $profileUser, 'current' => 'badges', 'navLabel' => $profileUser->name])

    <div class="grid-cards badge-grid">
        @foreach($catalogue as $badge)
            @php
                $hasBadge = $earned->has($badge->key);
                $badgeTarget = (int) config('badges.'.$badge->key.'.target');
                $badgeProgress = $isOwner && ! $hasBadge ? min($progress[$badge->key], $badgeTarget) : null;
            @endphp
            <article class="card badge-card {{ $hasBadge ? 'is-earned' : 'is-locked' }}">
                <span class="badge-card-icon" aria-hidden="true">@include('partials.icon', ['name' => $hasBadge ? $badge->icon : 'lock'])</span>
                <div class="badge-card-body">
                    {{-- Badge names and descriptions are stored in English (config/badges.php); each one is a key in lang/*.json. --}}
                    <h2>{{ __($badge->name) }}</h2>
                    <p>{{ __($badge->description) }}</p>
                    @if($hasBadge)
                        <p class="badge-card-state">@include('partials.icon', ['name' => 'check']) {{ __('Earned :date', ['date' => $earned[$badge->key]->pivot->awarded_at->format('Y-m-d')]) }}</p>
                    @elseif($isOwner)
                        <p class="badge-card-state">{{ __('Locked') }} · {{ $badgeProgress }} / {{ $badgeTarget }}</p>
                        <span class="s-meter" aria-hidden="true"><span style="width: {{ $badgeTarget > 0 ? round($badgeProgress / $badgeTarget * 100) : 0 }}%"></span></span>
                    @else
                        <p class="badge-card-state">{{ __('Locked') }}</p>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endsection
