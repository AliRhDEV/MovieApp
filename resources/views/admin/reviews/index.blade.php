@extends('layouts.admin')

@section('title', 'Moderate reviews')

@section('content')
    <header class="page-header">
        <div>
            <h1>Moderate reviews</h1>
            <p class="page-subtitle">
                Hidden reviews disappear from the movie page, member profiles and the
                average rating. They are kept in the database and can be restored.
            </p>
        </div>
    </header>

    <form
        class="toolbar review-filters"
        method="GET"
        action="{{ route('admin.reviews.index') }}"
    >
        <label for="review-search">Search by review text, movie or member</label>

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

        <button class="btn btn-primary" type="submit">Search</button>

        @if ($search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.reviews.index', array_filter(['status' => $status === 'all' ? null : $status])) }}">
                Clear search
            </a>
        @endif
    </form>

    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
        <nav class="tabs status-tabs" aria-label="Review status">
            @foreach (['all' => 'All', 'visible' => 'Visible', 'hidden' => 'Hidden'] as $key => $label)
                <a
                    href="{{ route('admin.reviews.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                    @if ($status === $key) aria-current="page" @endif
                >
                    {{ $label }} ({{ $counts[$key] }})
                </a>
            @endforeach
        </nav>

        <p class="muted text-sm">{{ $reviews->total() }} matching review(s).</p>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Review</th>
                    <th scope="col">Member</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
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
                        <td class="muted" style="white-space:nowrap;">{{ $review->created_at->format('M j, Y') }}</td>
                        <td>
                            @if ($review->is_hidden)
                                <span class="badge badge-danger review-hidden">Hidden</span>

                                @if ($review->moderated_at)
                                    <span class="moderation-note">
                                        by {{ $review->moderator?->name ?? 'a removed admin' }}
                                        on {{ $review->moderated_at->format('M j, Y') }}
                                    </span>
                                @endif
                            @else
                                <span class="badge badge-success review-visible">Visible</span>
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

                                    <button class="btn btn-secondary btn-sm" type="submit">Restore</button>
                                </form>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('admin.reviews.hide', ['review' => $review->id]) }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn btn-danger btn-sm" type="submit">
                                        Hide
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">No reviews found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $reviews])
@endsection
