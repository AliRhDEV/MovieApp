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

    <h2>{{ __('Owned by me') }}</h2>
    @if($lists->isEmpty())
        <x-empty-state icon="list" :title="__('You have no lists yet.')"
            :text="__('Group movies into lists to keep or to share.')"
            :action="['label' => __('Create a list'), 'url' => route('lists.create')]" />
    @else
        <div class="grid-cards">
            @foreach($lists as $list)
                <article class="card card-link">
                    <div class="meta">
                        <span class="badge {{ $list->is_public ? 'badge-public' : 'badge-private' }}">
                            @include('partials.icon', ['name' => $list->is_public ? 'globe' : 'lock'])
                            {{ $list->is_public ? __('Public') : __('Private') }}
                        </span>
                        <span>{{ trans_choice(':count movie|:count movies', $list->movies_count) }}</span>
                    </div>
                    <h2 class="card-title"><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></h2>
                    @if($list->description)
                        <p class="muted" style="margin:0;">{{ \Illuminate\Support\Str::limit($list->description, 120) }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $lists->links('partials.simple-pager') }}
    @endif

    {{-- Lists shared with me as an editor (S3-36 FR-5). --}}
    <h2 style="margin-top:36px;">{{ __('Shared with me') }}</h2>
    @if($sharedLists->isEmpty())
        <x-empty-state icon="users" :title="__('No one has shared a list with you yet.')"
            :text="__('Lists that other members share with you appear here.')"
            :action="['label' => __('Browse public lists'), 'url' => route('lists.public')]" />
    @else
        <div class="grid-cards">
            @foreach($sharedLists as $list)
                <article class="card card-link">
                    <div class="meta">
                        <span class="badge {{ $list->is_public ? 'badge-public' : 'badge-private' }}">
                            @include('partials.icon', ['name' => $list->is_public ? 'globe' : 'lock'])
                            {{ $list->is_public ? __('Public') : __('Private') }}
                        </span>
                        <span>{{ trans_choice(':count movie|:count movies', $list->movies_count) }}</span>
                    </div>
                    <h2 class="card-title"><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></h2>
                    <p class="muted" style="margin:0;">{{ __('By :name', ['name' => $list->user->name]) }}</p>
                </article>
            @endforeach
        </div>

        {{ $sharedLists->links('partials.simple-pager') }}
    @endif
@endsection
