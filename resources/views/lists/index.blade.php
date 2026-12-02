@extends('layouts.app')

@section('title', __('My Lists'))

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'list']) {{ __('Collections') }}</span>
            <h1>{{ __('My lists') }}</h1>
            <p class="page-subtitle">{{ __('Group movies your way, for example "Best of 2010" or "Movies to watch with friends".') }}</p>
        </div>
        <a class="btn btn-primary" href="{{ route('lists.create') }}">
            @include('partials.icon', ['name' => 'plus']) {{ __('New list') }}
        </a>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="section-title lists-section-title"><h2>{{ __('Owned by me') }}</h2></div>
    @if($lists->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'list'])</span>
            <p>{{ __('You have no lists yet. Create your first one with "New list".') }}</p>
        </div>
    @else
        <div class="grid-cards list-grid">
            @foreach($lists as $list)
                @include('lists.partials.list-card', ['list' => $list, 'showVisibility' => true])
            @endforeach
        </div>

        {{ $lists->links('partials.simple-pager') }}
    @endif

    {{-- Lists shared with me as an editor (S3-36 FR-5). --}}
    <div class="section-title lists-section-title"><h2>{{ __('Shared with me') }}</h2></div>
    @if($sharedLists->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'users'])</span>
            <p>{{ __('No one has shared a list with you yet.') }}</p>
        </div>
    @else
        <div class="grid-cards list-grid">
            @foreach($sharedLists as $list)
                @include('lists.partials.list-card', ['list' => $list, 'showVisibility' => true, 'owner' => 'text'])
            @endforeach
        </div>

        {{ $sharedLists->links('partials.simple-pager') }}
    @endif
@endsection
