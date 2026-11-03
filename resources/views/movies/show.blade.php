<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $movie['title'] ?? 'Movie Details' }} | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 1100px; margin: auto; padding: 32px 20px; }
        .back { color: #fca5a5; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .movie-layout { display: flex; align-items: flex-start; flex-wrap: wrap; gap: 36px; margin-top: 30px; }
        .poster { width: min(320px, 100%); border-radius: 12px; }
        .no-poster { width: 300px; max-width: 100%; min-height: 400px; display: grid; place-items: center; background: #374151; border-radius: 12px; }
        .information { flex: 1; min-width: 250px; line-height: 1.55; }
        .information h1 { font-size: 32px; margin: 0 0 15px; }
        .information p { color: #d1d5db; }
        h2 { margin-top: 30px; }
        .facts p { margin: 6px 0; }
        .error { background: #1f2937; color: #fecaca; padding: 20px; border-radius: 8px; margin-top: 25px; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 22px; }
        .placeholder { background: #1f2937; color: #9ca3af; border: 1px dashed #4b5563; border-radius: 8px; padding: 10px 14px; font-size: 14px; }
        .cast-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 16px; padding: 0; list-style: none; }
        .cast-card { background: #1f2937; border-radius: 10px; overflow: hidden; }
        .cast-card img, .cast-card .no-photo { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; display: block; }
        .cast-card .no-photo { display: grid; place-items: center; background: #374151; color: #9ca3af; font-size: 28px; font-weight: bold; }
        .cast-card .names { padding: 8px 10px 10px; font-size: 14px; }
        .cast-card .actor { color: #f9fafb; font-weight: bold; }
        .cast-card .character { color: #9ca3af; }
        .section-box { background: #1f2937; border-radius: 10px; padding: 18px; color: #9ca3af; }
        .review-form { background: #1f2937; border-radius: 10px; padding: 18px; margin: 16px 0; }
        .review-form label { display: block; margin: 12px 0 6px; }
        .review-form select, .review-form textarea { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #6b7280; background: #111827; color: #f9fafb; font: inherit; }
        .review-form button { margin-top: 14px; padding: 10px 18px; border: 0; border-radius: 6px; background: #dc2626; color: white; cursor: pointer; }
        .review-message { background: #1f2937; border-radius: 8px; padding: 12px 16px; margin: 16px 0; }
        .review-message.success { color: #bbf7d0; }
        .review-message.error { color: #fecaca; }
        .review-actions { display: flex; align-items: center; gap: 16px; margin-top: 12px; }
        .review-actions a { color: #fca5a5; }
        .review-actions button { border: 0; border-radius: 6px; padding: 8px 12px; background: #dc2626; color: white; cursor: pointer; }
        .review-card { background: #1f2937; border-radius: 10px; padding: 18px; margin: 12px 0; }
        .review-card .review-meta { color: #9ca3af; font-size: 14px; margin: 0 0 10px; }
        .review-card .review-meta a { color: #fca5a5; }
        .review-card .review-body { white-space: pre-wrap; overflow-wrap: anywhere; margin: 0; line-height: 1.5; }
        .review-sort { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin: 18px 0; }
        .review-sort select, .review-sort button { padding: 8px 12px; border-radius: 6px; font: inherit; }
        .review-sort select { background: #111827; color: #f9fafb; border: 1px solid #6b7280; }
        .review-sort button, .helpful-action button { background: #dc2626; color: white; border: 0; cursor: pointer; }
        .helpful-action { display: flex; align-items: center; gap: 12px; margin-top: 12px; }
        .helpful-action button { padding: 8px 12px; border-radius: 6px; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <a class="back" href="{{ route('movies.index') }}">&larr; Back to movies</a>

    @if($error)
        <div class="error">{{ $error }}</div>
    @elseif($movie)
        @php
            $director = $director ?? null;
            $runtime = $runtime ?? null;
            $cast = $cast ?? [];
            $genres = collect($movie['genres'] ?? [])->pluck('name')->implode(', ');
        @endphp

        <div class="movie-layout">
            <div>
                @if(!empty($movie['poster_path']))
                    <img class="poster"
                         src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                         alt="Poster for {{ $movie['title'] ?? 'movie' }}">
                @else
                    <div class="no-poster">No poster available</div>
                @endif
            </div>

            <div class="information">
                <h1>{{ $movie['title'] ?? 'Untitled' }}</h1>

                <div class="facts">
                    <p><strong>Director:</strong> {{ $director ?? 'Not available' }}</p>
                    <p><strong>Runtime:</strong> {{ $runtime ?? 'Not available' }}</p>
                    <p><strong>Release date:</strong> {{ ($movie['release_date'] ?? '') ?: 'Not available' }}</p>
                    <p><strong>Rating:</strong> {{ number_format((float) ($movie['vote_average'] ?? 0), 1) }}/10</p>
                    <p><strong>Genres:</strong> {{ $genres ?: 'Not available' }}</p>
                    <p><strong>Original language:</strong> {{ strtoupper(($movie['original_language'] ?? '') ?: 'Not available') }}</p>
                </div>

                {{-- Action buttons. Teammates add their own partial file; this page does not need to change. --}}
                <div class="actions">
                    @if(view()->exists('movies.partials.watchlist-button'))
                        @include('movies.partials.watchlist-button', ['movie' => $movie])
                    @else
                        <div class="placeholder" data-placeholder="watchlist">Watchlist button coming soon</div>
                    @endif

                    @if(view()->exists('movies.partials.add-to-list'))
                        @include('movies.partials.add-to-list', ['movie' => $movie])
                    @else
                        <div class="placeholder" data-placeholder="lists">Add to list coming soon</div>
                    @endif
                </div>

                <h2>Overview</h2>
                <p>{{ ($movie['overview'] ?? '') ?: 'Not available' }}</p>
            </div>
        </div>

        <h2>Top cast</h2>
        @if(count($cast))
            <ul class="cast-grid">
                @foreach($cast as $actor)
                    <li class="cast-card">
                        @if(!empty($actor['profile_path']))
                            <img src="https://image.tmdb.org/t/p/w185{{ $actor['profile_path'] }}"
                                 alt="Photo of {{ $actor['name'] ?? 'actor' }}" loading="lazy">
                        @else
                            <div class="no-photo">{{ mb_strtoupper(mb_substr($actor['name'] ?? '?', 0, 1)) }}</div>
                        @endif
                        <div class="names">
                            <div class="actor">{{ $actor['name'] ?? 'Unknown actor' }}</div>
                            @if(!empty($actor['character']))
                                <div class="character">as {{ $actor['character'] }}</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="section-box">Not available</p>
        @endif

        <h2 id="reviews">Reviews</h2>
        @if($ratingCount)
            <p>Average user rating: {{ number_format($averageRating, 1) }}/5 ({{ $ratingCount }} {{ \Illuminate\Support\Str::plural('rating', $ratingCount) }})</p>
        @else
            <p>No user ratings yet.</p>
        @endif
        @include('movies.partials.review-form', ['movie' => $movie, 'hasReviewed' => $hasReviewed, 'userReview' => $userReview])
        <form class="review-sort" method="GET" action="{{ route('movies.show', ['id' => $movie['id']]) }}">
            <label for="review-sort">Sort reviews:</label>
            <select id="review-sort" name="sort">
                <option value="newest" @selected($reviewSort === 'newest')>Newest</option>
                <option value="helpful" @selected($reviewSort === 'helpful')>Most helpful</option>
            </select>
            <button type="submit">Apply</button>
        </form>
        @include('movies.partials.reviews', ['reviews' => $reviews, 'reviewSort' => $reviewSort])
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
