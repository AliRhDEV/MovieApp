@extends('layouts.app')

@section('title', $profileUser->name . "'s badges")
@section('container', 'container-narrow')

@section('content')
    <header class="page-header">
        <div>
            <a href="{{ route('users.show', ['user' => $profileUser->id]) }}">← Back to profile</a>
            <h1>{{ $profileUser->name }}'s badges</h1>
        </div>
    </header>
    <div class="grid-cards">
        @foreach($catalogue as $badge)
            @php $hasBadge = $earned->has($badge->key); @endphp
            <article class="card" @unless($hasBadge) style="opacity:.6;" @endunless>
                <h2>
                    @include('partials.icon', ['name' => $hasBadge ? $badge->icon : 'lock'])
                    {{ $badge->name }}
                </h2>
                <p>{{ $badge->description }}</p>
                @if($hasBadge)
                    <p>Earned {{ $earned[$badge->key]->pivot->awarded_at->format('Y-m-d') }}</p>
                @elseif($isOwner)
                    <p>Locked · {{ min($progress[$badge->key], config('badges.'.$badge->key.'.target')) }} / {{ config('badges.'.$badge->key.'.target') }}</p>
                @else
                    <p>Locked</p>
                @endif
            </article>
        @endforeach
    </div>
@endsection
