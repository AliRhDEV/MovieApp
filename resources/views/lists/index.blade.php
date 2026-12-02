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

    <div class="section-title lists-section-title"><h2>{{ __('Owned by me') }}</h2></div>
    @if($lists->isEmpty())
        <x-empty-state icon="list" :title="__('You have no lists yet.')"
            :text="__('Group movies into lists to keep or to share.')"
            :action="['label' => __('Create a list'), 'url' => route('lists.create')]" />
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
        <x-empty-state icon="users" :title="__('No one has shared a list with you yet.')"
            :text="__('Lists that other members share with you appear here.')"
            :action="['label' => __('Browse public lists'), 'url' => route('lists.public')]" />
    @else
        <div class="grid-cards list-grid">
            @foreach($sharedLists as $list)
                @include('lists.partials.list-card', ['list' => $list, 'showVisibility' => true, 'owner' => 'text'])
            @endforeach
        </div>

        {{ $sharedLists->links('partials.simple-pager') }}
    @endif
@endsection
