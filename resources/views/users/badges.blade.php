@extends('layouts.app')

@section('title', __(':name\'s badges', ['name' => $profileUser->name]))
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <a href="{{ route('users.show', ['user' => $profileUser->id]) }}"><span class="dir-arrow" aria-hidden="true">←</span> {{ __('Back to profile') }}</a>
            <h1>{{ __(':name\'s badges', ['name' => $profileUser->name]) }}</h1>
        </div>
    </header>
    <div class="grid-cards">
        @foreach($catalogue as $badge)
            @php $hasBadge = $earned->has($badge->key); @endphp
            <article class="card" @unless($hasBadge) style="opacity:.6;" @endunless>
                <h2>
                    @include('partials.icon', ['name' => $hasBadge ? $badge->icon : 'lock'])
                    {{-- Badge names and descriptions are stored in English (config/badges.php); each one is a key in lang/*.json. --}}
                    {{ __($badge->name) }}
                </h2>
                <p>{{ __($badge->description) }}</p>
                @if($hasBadge)
                    <p>{{ __('Earned :date', ['date' => $earned[$badge->key]->pivot->awarded_at->format('Y-m-d')]) }}</p>
                @elseif($isOwner)
                    <p>{{ __('Locked') }} · {{ min($progress[$badge->key], config('badges.'.$badge->key.'.target')) }} / {{ config('badges.'.$badge->key.'.target') }}</p>
                @else
                    <p>{{ __('Locked') }}</p>
                @endif
            </article>
        @endforeach
    </div>
@endsection
