@extends('layouts.app')

@section('title', __('My :year in movies', ['year' => $year]))

@section('container', 'container-social')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'activity']) {{ __('My year in movies') }}</span>
            <h1>{{ __('My :year in movies', ['year' => $year]) }}</h1>
            <p class="page-subtitle">{{ __('Built from your watch history and your reviews. Only you can see this page.') }}</p>
        </div>
    </header>

    {{-- Year switcher (FR-8). --}}
    <nav class="tabs" aria-label="{{ __('Choose a year') }}">
        @foreach($stats['years'] as $option)
            <a href="{{ route('stats.year', ['year' => $option]) }}"
               @if($option === $year) aria-current="page" @endif>{{ $option }}</a>
        @endforeach
    </nav>

    @if($stats['watches'] === 0 && $stats['reviewCount'] === 0)
        <div class="empty-state">
            <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
            <p>{{ __('Nothing logged in :year yet.', ['year' => $year]) }} <a href="{{ route('movies.index') }}">{{ __('Find a movie to watch') }}</a> {{ __('and mark it as watched.') }}</p>
        </div>
    @else
        {{-- Big number tiles (UI-1). --}}
        <section class="stat-tiles s-kpis year-kpis" aria-label="{{ __('Totals') }}">
            <div class="stat-tile s-kpi card">
                <span class="s-kpi-icon" aria-hidden="true">@include('partials.icon', ['name' => 'film'])</span>
                <span class="stat-value">{{ $stats['movies'] }}</span>
                <span class="stat-label">{{ trans_choice('movie|movies', $stats['movies']) }}</span>
                @if($stats['watches'] > $stats['movies'])
                    <span class="stat-note">{{ trans_choice(':count watch with rewatches|:count watches with rewatches', $stats['watches']) }}</span>
                @endif
            </div>
            <div class="stat-tile s-kpi card">
                <span class="s-kpi-icon" aria-hidden="true">@include('partials.icon', ['name' => 'history'])</span>
                <span class="stat-value">{{ rtrim(rtrim(number_format($stats['hours'], 1), '0'), '.') }}</span>
                <span class="stat-label">{{ __('hours') }}</span>
                @if($stats['unknownRuntime'] > 0)
                    <span class="stat-note">{{ trans_choice(':count watch with unknown runtime counted as 0 h|:count watches with unknown runtime counted as 0 h', $stats['unknownRuntime']) }}</span>
                @endif
            </div>
            <div class="stat-tile s-kpi card">
                <span class="s-kpi-icon" aria-hidden="true">@include('partials.icon', ['name' => 'star'])</span>
                <span class="stat-value">{{ $stats['averageRating'] !== null ? number_format($stats['averageRating'], 1).'★' : '–' }}</span>
                <span class="stat-label">{{ __('average rating') }}</span>
                <span class="stat-note">{{ trans_choice(':count review|:count reviews', $stats['reviewCount']) }}</span>
            </div>
            <div class="stat-tile s-kpi card">
                <span class="s-kpi-icon" aria-hidden="true">@include('partials.icon', ['name' => 'activity'])</span>
                <span class="stat-value">{{ $stats['streak']['days'] }}</span>
                <span class="stat-label">{{ trans_choice('day in a row|days in a row', $stats['streak']['days']) }}</span>
                @if($stats['streak']['days'] > 1)
                    <span class="stat-note">
                        {{ \Carbon\Carbon::parse($stats['streak']['from'])->translatedFormat('j M') }} – {{ \Carbon\Carbon::parse($stats['streak']['to'])->translatedFormat('j M') }}
                    </span>
                @endif
            </div>
        </section>

        @php $yearHasAside = $stats['topActor'] || $stats['topDirector'] || $stats['first']; @endphp
        <div class="year-grid {{ $yearHasAside ? 'has-aside' : '' }}">
            <div class="year-main">
                @include('stats.partials.bar-chart', [
                    'chartKey' => 'watches-per-month',
                    'title' => __('Watches per month'),
                    'bars' => collect($stats['months'])->mapWithKeys(fn ($total, $month) => [\Carbon\Carbon::create(null, $month, 1)->translatedFormat('M') => $total])->all(),
                    'labelHeading' => __('Month'),
                    'unit' => __('Watches'),
                ])

                <div class="stats-columns">
                    <section class="card year-genres">
                        <h2>{{ __('Top genres') }}</h2>
                        @if($stats['genres'] === [])
                            <p class="muted">{{ __('No genre data for these movies.') }}</p>
                        @else
                            @php $topGenre = max($stats['genres']); @endphp
                            <ol class="ranked-bars s-meters">
                                @foreach($stats['genres'] as $genre => $total)
                                    <li>
                                        {{-- Genre names are stored in English; each one is a key in lang/*.json. --}}
                                        <span class="ranked-label">{{ __($genre) }}</span>
                                        <span class="ranked-track"><span class="ranked-fill" style="width: {{ round($total / $topGenre * 100) }}%"></span></span>
                                        <span class="ranked-value">{{ $total }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </section>

                    @include('stats.partials.bar-chart', [
                        'chartKey' => 'ratings-you-gave',
                        'title' => __('Ratings you gave'),
                        'bars' => collect($stats['ratingDistribution'])->mapWithKeys(fn ($total, $stars) => [$stars.'★' => $total])->all(),
                        'labelHeading' => __('Stars'),
                        'unit' => __('Reviews'),
                    ])
                </div>
            </div>

            @if($yearHasAside)
                <aside class="year-aside">
                    {{-- People only when credit data exists (FR-6). --}}
                    @if($stats['topActor'] || $stats['topDirector'])
                        <section class="card people-card year-facts">
                            <h2>{{ __('Your people') }}</h2>
                            <div class="fact-grid facts">
                                @foreach(['topActor' => __('Most-watched actor'), 'topDirector' => __('Most-watched director')] as $key => $label)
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
                        <section class="card year-facts">
                            <h2>{{ __('First and last') }}</h2>
                            <div class="fact-grid facts">
                                <p class="fact"><strong>{{ __('First movie:') }}</strong>
                                    <a href="{{ route('movies.show', $stats['first']['tmdb_id']) }}">{{ $stats['first']['title'] }}</a>
                                    ({{ \Carbon\Carbon::parse($stats['first']['date'])->translatedFormat('j M') }})</p>
                                <p class="fact"><strong>{{ __('Latest movie:') }}</strong>
                                    <a href="{{ route('movies.show', $stats['last']['tmdb_id']) }}">{{ $stats['last']['title'] }}</a>
                                    ({{ \Carbon\Carbon::parse($stats['last']['date'])->translatedFormat('j M') }})</p>
                            </div>
                        </section>
                    @endif
                </aside>
            @endif
        </div>
    @endif
@endsection
