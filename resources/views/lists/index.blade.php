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
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if($lists->isEmpty())
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'list'])</span>
            <p>{{ __('You have no lists yet. Create your first one with "New list".') }}</p>
        </div>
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
@endsection
