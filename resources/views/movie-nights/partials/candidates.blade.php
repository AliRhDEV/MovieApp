@php
    $isPlanning = $night->status === \App\Support\MovieNightStatus::PLANNING && ! $night->hasStarted();
    $isVoting = $night->status === \App\Support\MovieNightStatus::VOTING && ! $night->hasStarted();
    $canVoteNow = $isVoting && (! $night->voting_closes_at || $night->voting_closes_at->isFuture());
@endphp

<section class="panel night-vote" id="vote" aria-labelledby="night-candidates">
    <div class="s-card-head">
        <h2 id="night-candidates">{{ __('Movie candidates (:count)', ['count' => $candidates->count()]) }}</h2>
        @if($isVoting)
            <span class="badge badge-accent">@include('partials.icon', ['name' => 'sparkles']) {{ __('Voting') }}</span>
        @endif
    </div>
    @error('tmdb_id') <div class="field-error" role="alert">{{ $message }}</div> @enderror
    @error('candidate_id') <div class="field-error" role="alert">{{ $message }}</div> @enderror
    @error('winner_candidate_id') <div class="field-error" role="alert">{{ $message }}</div> @enderror
    @if($night->voting_closes_at && $night->status === \App\Support\MovieNightStatus::VOTING)
        <p class="night-vote-closes">@include('partials.icon', ['name' => 'calendar']) {{ __('Voting closes') }} <time datetime="{{ $night->voting_closes_at->toIso8601String() }}">{{ $night->voting_closes_at->timezone(config('app.timezone'))->translatedFormat('j M Y H:i') }}</time>.</p>
    @endif

    @include('movie-nights.partials.results')

    @can('propose', $night)
        @if($isPlanning)
            <h3 class="night-propose-title">{{ __('Find a movie to propose') }}</h3>
            <form class="inline-search" method="GET" action="{{ route('movie-nights.show', $night) }}">
                <label for="movie-q">{{ __('Search TMDB') }}</label>
                <div class="actions">
                    <input id="movie-q" type="search" maxlength="100" name="movie_q" value="{{ $movieSearch }}">
                    <button class="btn btn-secondary" type="submit">{{ __('Search movies') }}</button>
                </div>
            </form>
            @if($movieSearchError)
                <div class="alert alert-error" role="alert">{{ $movieSearchError }}</div>
            @endif
            @if($movieSearch !== '' && ! $movieSearchError && ! $movieResults)
                <p>{{ __('No movies found.') }}</p>
            @endif
            @if($movieResults)
                <div class="movie-grid propose-grid">
                    @foreach($movieResults as $movie)
                        <div class="propose-item">
                            @include('movies.partials.movie-card')
                            <form method="POST" action="{{ route('movie-nights.candidates.store', $night) }}">
                                @csrf
                                <input type="hidden" name="tmdb_id" value="{{ $movie['id'] }}">
                                <button class="btn btn-primary btn-sm" type="submit">{{ __('Propose :title', ['title' => $movie['title']]) }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        @elseif($canVoteNow)
            @if($myVote)
                <form method="POST" action="{{ route('movie-nights.votes.destroy', $night) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-secondary btn-sm" type="submit">{{ __('Remove my vote') }}</button>
                </form>
            @endif
        @endif
    @endcan

    @can('manageVoting', $night)
        @if($isPlanning)
            <form class="night-open-voting" method="POST" action="{{ route('movie-nights.voting.open', $night) }}">
                @csrf
                <label for="voting-closes-at">{{ __('Voting closes (optional)') }}</label>
                <input id="voting-closes-at" type="datetime-local" name="voting_closes_at" value="{{ old('voting_closes_at') }}" @error('voting_closes_at') aria-invalid="true" aria-describedby="error-voting-closes-at" @enderror>
                @error('voting_closes_at') <div class="field-error" id="error-voting-closes-at">{{ $message }}</div> @enderror
                <button class="btn btn-primary" type="submit">{{ __('Open voting') }}</button>
            </form>
        @elseif($isVoting)
            @include('movie-nights.partials.tie-break')
        @endif
    @endcan
</section>
