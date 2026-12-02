@extends('layouts.admin')

@section('title', __('Moderate reviews'))

@section('content')
    <header class="page-header">
        <div>
            <h1>{{ __('Moderate reviews') }}</h1>
            <p class="page-subtitle">
                {{ __('Hidden reviews disappear from the movie page, member profiles and the average rating. They are kept in the database and can be restored.') }}
            </p>
        </div>
    </header>

    <form
        class="toolbar review-filters"
        method="GET"
        action="{{ route('admin.reviews.index') }}"
    >
        <label for="review-search">{{ __('Search by review text, movie or member') }}</label>

        <input
            id="review-search"
            type="search"
            name="q"
            value="{{ $search }}"
            maxlength="255"
        >

        @if ($status !== 'all')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif

        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.reviews.index', array_filter(['status' => $status === 'all' ? null : $status])) }}">
                {{ __('Clear search') }}
            </a>
        @endif
    </form>

    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
        <nav class="tabs status-tabs" aria-label="{{ __('Review status') }}">
            @foreach (['all' => __('All'), 'visible' => __('Visible'), 'hidden' => __('Hidden')] as $key => $label)
                <a
                    href="{{ route('admin.reviews.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                    @if ($status === $key) aria-current="page" @endif
                >
                    {{ $label }} ({{ $counts[$key] }})
                </a>
            @endforeach
        </nav>

        <p class="muted text-sm">{{ __(':count matching review(s).', ['count' => $reviews->total()]) }}</p>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Review') }}</th>
                    <th scope="col">{{ __('Member') }}</th>
                    <th scope="col">{{ __('Date') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td style="min-width:260px;">
                            <a href="{{ route('movies.show', ['id' => $review->movie->tmdb_id]) }}">
                                {{ $review->movie->title }}
                            </a>
                            <span class="badge badge-accent">{{ $review->rating }}/5</span>

                            @if ($review->body)
                                <p class="review-text">
                                    {{ \Illuminate\Support\Str::limit($review->body, 250) }}
                                </p>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('users.show', ['user' => $review->user->id]) }}">
                                {{ $review->user->name }}
                            </a>
                        </td>
                        <td class="muted" style="white-space:nowrap;">{{ $review->created_at->translatedFormat('M j, Y') }}</td>
                        <td>
                            @if ($review->is_hidden)
                                <span class="badge badge-danger review-hidden">{{ __('Hidden') }}</span>

                                @if ($review->moderated_at)
                                    <span class="moderation-note">
                                        {{ __('by :name on :date', ['name' => $review->moderator?->name ?? __('a removed admin'), 'date' => $review->moderated_at->translatedFormat('M j, Y')]) }}
                                    </span>
                                @endif
                            @else
                                <span class="badge badge-success review-visible">{{ __('Visible') }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($review->is_hidden)
                                <form
                                    method="POST"
                                    action="{{ route('admin.reviews.restore', ['review' => $review->id]) }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn btn-secondary btn-sm" type="submit">{{ __('Restore') }}</button>
                                </form>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('admin.reviews.hide', ['review' => $review->id]) }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn btn-danger btn-sm" type="submit">
                                        {{ __('Hide') }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">
                            <x-empty-state icon="search" :title="__('No reviews found.')"
                                :action="['label' => __('Clear filters'), 'url' => route('admin.reviews.index')]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $reviews])
@endsection
