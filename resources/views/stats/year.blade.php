@extends('layouts.app')

@section('title', 'My '.$year.' in movies')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'activity']) My year in movies</span>
            <h1>My {{ $year }} in movies</h1>
            <p class="page-subtitle">Built from your watch history and your reviews. Only you can see this page.</p>
        </div>
    </header>

    {{-- Year switcher (FR-8). --}}
    <nav class="tabs" aria-label="Choose a year">
        @foreach($stats['years'] as $option)
            <a href="{{ route('stats.year', ['year' => $option]) }}"
               @if($option === $year) aria-current="page" @endif>{{ $option }}</a>
        @endforeach
    </nav>

    @if($stats['watches'] === 0 && $stats['reviewCount'] === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
            <p>Nothing logged in {{ $year }} yet. <a href="{{ route('movies.index') }}">Find a movie to watch</a> and mark it as watched.</p>
        </div>
    @else
        {{-- Big number tiles (UI-1). --}}
        <section class="stat-tiles" aria-label="Totals">
            <div class="stat-tile card">
                <span class="stat-value">{{ $stats['movies'] }}</span>
                <span class="stat-label">{{ \Illuminate\Support\Str::plural('movie', $stats['movies']) }}</span>
                @if($stats['watches'] > $stats['movies'])
                    <span class="stat-note">{{ $stats['watches'] }} watches with rewatches</span>
                @endif
            </div>
            <div class="stat-tile card">
                <span class="stat-value">{{ rtrim(rtrim(number_format($stats['hours'], 1), '0'), '.') }}</span>
                <span class="stat-label">hours</span>
                @if($stats['unknownRuntime'] > 0)
                    <span class="stat-note">{{ $stats['unknownRuntime'] }} {{ \Illuminate\Support\Str::plural('watch', $stats['unknownRuntime']) }} with unknown runtime counted as 0 h</span>
                @endif
            </div>
            <div class="stat-tile card">
                <span class="stat-value">{{ $stats['averageRating'] !== null ? number_format($stats['averageRating'], 1).'★' : '–' }}</span>
                <span class="stat-label">average rating</span>
                <span class="stat-note">{{ $stats['reviewCount'] }} {{ \Illuminate\Support\Str::plural('review', $stats['reviewCount']) }}</span>
            </div>
            <div class="stat-tile card">
                <span class="stat-value">{{ $stats['streak']['days'] }}</span>
                <span class="stat-label">{{ $stats['streak']['days'] === 1 ? 'day' : 'days' }} in a row</span>
                @if($stats['streak']['days'] > 1)
                    <span class="stat-note">
                        {{ \Carbon\Carbon::parse($stats['streak']['from'])->format('j M') }} – {{ \Carbon\Carbon::parse($stats['streak']['to'])->format('j M') }}
                    </span>
                @endif
            </div>
        </section>

        @include('stats.partials.bar-chart', [
            'title' => 'Watches per month',
            'bars' => collect($stats['months'])->mapWithKeys(fn ($total, $month) => [\Carbon\Carbon::create(null, $month, 1)->format('M') => $total])->all(),
            'labelHeading' => 'Month',
            'unit' => 'Watches',
        ])

        <div class="stats-columns">
            <section class="card">
                <h2>Top genres</h2>
                @if($stats['genres'] === [])
                    <p class="muted">No genre data for these movies.</p>
                @else
                    @php $topGenre = max($stats['genres']); @endphp
                    <ol class="ranked-bars">
                        @foreach($stats['genres'] as $genre => $total)
                            <li>
                                <span class="ranked-label">{{ $genre }}</span>
                                <span class="ranked-track"><span class="ranked-fill" style="width: {{ round($total / $topGenre * 100) }}%"></span></span>
                                <span class="ranked-value">{{ $total }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            @include('stats.partials.bar-chart', [
                'title' => 'Ratings you gave',
                'bars' => collect($stats['ratingDistribution'])->mapWithKeys(fn ($total, $stars) => [$stars.'★' => $total])->all(),
                'labelHeading' => 'Stars',
                'unit' => 'Reviews',
            ])
        </div>

        {{-- People only when credit data exists (FR-6). --}}
        @if($stats['topActor'] || $stats['topDirector'])
            <section class="card people-card">
                <h2>Your people</h2>
                <div class="fact-grid facts">
                    @foreach(['topActor' => 'Most-watched actor', 'topDirector' => 'Most-watched director'] as $key => $label)
                        @if($stats[$key])
                            <p class="fact"><strong>{{ $label }}:</strong>
                                {{-- The person page takes a TMDB id; without one the name is shown without a link. --}}
                                @if($stats[$key]['tmdb_id'])
                                    <a href="{{ route('people.show', $stats[$key]['tmdb_id']) }}">{{ $stats[$key]['name'] }}</a>
                                @else
                                    {{ $stats[$key]['name'] }}
                                @endif
                                ({{ $stats[$key]['watches'] }})</p>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if($stats['first'])
            <section class="card">
                <h2>First and last</h2>
                <div class="fact-grid facts">
                    <p class="fact"><strong>First movie:</strong>
                        <a href="{{ route('movies.show', $stats['first']['tmdb_id']) }}">{{ $stats['first']['title'] }}</a>
                        ({{ \Carbon\Carbon::parse($stats['first']['date'])->format('j M') }})</p>
                    <p class="fact"><strong>Latest movie:</strong>
                        <a href="{{ route('movies.show', $stats['last']['tmdb_id']) }}">{{ $stats['last']['title'] }}</a>
                        ({{ \Carbon\Carbon::parse($stats['last']['date'])->format('j M') }})</p>
                </div>
            </section>
        @endif
    @endif
@endsection
