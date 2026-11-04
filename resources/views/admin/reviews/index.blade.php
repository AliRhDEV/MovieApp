@extends('layouts.admin')

@section('title', 'Moderate reviews')

@push('styles')
    <style>
        .review-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .review-filters input[type="search"] {
            padding: 10px;
            border: 1px solid #6b7280;
            border-radius: 6px;
            font: inherit;
        }

        .status-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .status-tabs a {
            padding: 8px 14px;
            border: 1px solid #374151;
            border-radius: 999px;
            color: #fca5a5;
            text-decoration: none;
        }

        .status-tabs a[aria-current="page"] {
            background: #374151;
            color: white;
            font-weight: bold;
        }

        .reviews-table-wrapper {
            overflow-x: auto;
        }

        .reviews-table {
            width: 100%;
            border-collapse: collapse;
        }

        .reviews-table th,
        .reviews-table td {
            padding: 14px;
            border-bottom: 1px solid #374151;
            text-align: left;
            vertical-align: top;
        }

        .reviews-table th {
            background: #1f2937;
        }

        .reviews-table a {
            color: #fca5a5;
        }

        .review-text {
            margin: 6px 0 0;
            color: #d1d5db;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .review-visible {
            color: #a7f3d0;
        }

        .review-hidden {
            color: #fca5a5;
        }

        .moderation-note {
            display: block;
            margin-top: 4px;
            color: #9ca3af;
            font-size: 13px;
        }

        .admin-button {
            padding: 9px 12px;
            border: 0;
            border-radius: 6px;
            background: #374151;
            color: white;
            font: inherit;
            cursor: pointer;
        }

        .admin-button-danger {
            background: #b91c1c;
        }
    </style>
@endpush

@section('content')
    <h1>Moderate reviews</h1>

    <p>
        Hidden reviews disappear from the movie page, member profiles and the
        average rating. They are kept in the database and can be restored.
    </p>

    <form
        class="review-filters"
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

        <button class="admin-button" type="submit">Search</button>

        @if ($search !== '')
            <a href="{{ route('admin.reviews.index', array_filter(['status' => $status === 'all' ? null : $status])) }}">
                Clear search
            </a>
        @endif
    </form>

    <nav class="status-tabs" aria-label="Review status">
        @foreach (['all' => 'All', 'visible' => 'Visible', 'hidden' => 'Hidden'] as $key => $label)
            <a
                href="{{ route('admin.reviews.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                @if ($status === $key) aria-current="page" @endif
            >
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </nav>

    <p>{{ $reviews->total() }} matching review(s).</p>

    <div class="reviews-table-wrapper">
        <table class="reviews-table">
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
                        <td>
                            <a href="{{ route('movies.show', ['id' => $review->movie->tmdb_id]) }}">
                                {{ $review->movie->title }}
                            </a>
                            &middot; {{ $review->rating }}/5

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
                        <td>{{ $review->created_at->format('M j, Y') }}</td>
                        <td>
                            @if ($review->is_hidden)
                                <span class="review-hidden">Hidden</span>

                                @if ($review->moderated_at)
                                    <span class="moderation-note">
                                        by {{ $review->moderator?->name ?? 'a removed admin' }}
                                        on {{ $review->moderated_at->format('M j, Y') }}
                                    </span>
                                @endif
                            @else
                                <span class="review-visible">Visible</span>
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

                                    <button class="admin-button" type="submit">Restore</button>
                                </form>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('admin.reviews.hide', ['review' => $review->id]) }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button class="admin-button admin-button-danger" type="submit">
                                        Hide
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No reviews found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $reviews])
@endsection