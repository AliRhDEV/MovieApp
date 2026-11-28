<section class="card" aria-labelledby="taste-match-heading" style="margin: 1.5rem 0;">
    <h2 id="taste-match-heading">{{ __('Taste match') }}</h2>

    @if($match['percent'] === null)
        <p>{{ __('Not enough data yet — review a few movies in common.') }}</p>
    @else
        @php
            $matchColor = $match['percent'] < 40 ? 'var(--chart-low)' : ($match['percent'] <= 70 ? 'var(--chart-mid)' : 'var(--chart-high)');
            $matchLabel = $match['percent'] < 40 ? __('Low match') : ($match['percent'] <= 70 ? __('Moderate match') : __('High match'));
        @endphp
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
            <svg width="100" height="100" viewBox="0 0 120 120" role="img" aria-label="{{ __('Taste match: :percent percent, :label', ['percent' => $match['percent'], 'label' => $matchLabel]) }}">
                <circle cx="60" cy="60" r="50" fill="none" style="stroke: var(--chart-track)" stroke-width="10" />
                <circle cx="60" cy="60" r="50" fill="none" style="stroke: {{ $matchColor }}" stroke-width="10"
                    stroke-dasharray="{{ $match['percent'] * 3.1416 }} 314.16" transform="rotate(-90 60 60)" />
                <text x="60" y="67" text-anchor="middle" fill="currentColor" font-size="24" font-weight="bold">{{ $match['percent'] }}%</text>
            </svg>
            <p>{{ __('Taste match:') }} <strong>{{ $match['percent'] }}%</strong> · {{ $matchLabel }}</p>
        </div>
    @endif

    @if($match['loved'] !== [])
        <h3>{{ __('Movies you both loved') }}</h3>
        <ul>
            @foreach($match['loved'] as $movie)
                <li><a href="{{ route('movies.show', ['id' => $movie['tmdb_id']]) }}">{{ $movie['title'] }}</a></li>
            @endforeach
        </ul>
    @endif

    @if($match['disagree'] !== [])
        <h3>{{ __('Where you disagree') }}</h3>
        <ul>
            @foreach($match['disagree'] as $movie)
                <li><a href="{{ route('movies.show', ['id' => $movie['tmdb_id']]) }}">{{ $movie['title'] }}</a></li>
            @endforeach
        </ul>
    @endif
</section>
