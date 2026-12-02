@php
    $totalVotes = $candidates->sum('votes_count');
    $mostVotes = (int) $candidates->max('votes_count');
@endphp
<div class="vote-options">
@forelse($candidates as $candidate)
    @php $percent = $totalVotes ? (int) round($candidate->votes_count / $totalVotes * 100) : 0; @endphp
    <article class="panel vote-option {{ $myVote === $candidate->id ? 'is-mine' : '' }} {{ $mostVotes > 0 && (int) $candidate->votes_count === $mostVotes ? 'is-leading' : '' }}">
        <div class="actions vote-option-main">
            @if($candidate->movie?->poster_path)
                <img class="night-candidate-poster" width="80" loading="lazy"
                     src="https://image.tmdb.org/t/p/w154{{ $candidate->movie->poster_path }}"
                     alt="{{ __('Poster for :title', ['title' => $candidate->movie->title]) }}">
            @else
                <span class="night-candidate-poster" aria-hidden="true">@include('users.partials.poster', ['movie' => $candidate->movie])</span>
            @endif
            <div class="vote-option-body">
                @if($candidate->movie)
                    <h3><a href="{{ route('movies.show', $candidate->movie->tmdb_id) }}">{{ $candidate->movie->title }}</a></h3>
                @else
                    <h3>{{ __('Movie removed') }}</h3>
                @endif
                <p>{{ __('Proposed by :name', ['name' => $candidate->proposer?->name ?? __('Former member')]) }}</p>
                @if($night->status !== \App\Support\MovieNightStatus::PLANNING)
                    <label for="candidate-progress-{{ $candidate->id }}">{{ trans_choice(':count vote (:percent%)|:count votes (:percent%)', $candidate->votes_count, ['percent' => $percent]) }}</label>
                    <progress id="candidate-progress-{{ $candidate->id }}" max="{{ max(1, $totalVotes) }}" value="{{ $candidate->votes_count }}">{{ $percent }}%</progress>
                @endif
                @if($myVote === $candidate->id)
                    <span class="badge badge-accent">@include('partials.icon', ['name' => 'check']) {{ __('Your vote') }}</span>
                @endif
            </div>
        </div>
        <div class="vote-option-actions">
            @can('propose', $night)
                @if($canVoteNow)
                    <form method="POST" action="{{ route('movie-nights.votes.store', $night) }}">
                        @csrf
                        <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
                        <button class="btn {{ $myVote === $candidate->id ? 'btn-primary' : 'btn-secondary' }} btn-sm"
                                type="submit" aria-pressed="{{ $myVote === $candidate->id ? 'true' : 'false' }}">{{ __('Vote') }}</button>
                    </form>
                @endif
            @endcan
            @if($isPlanning && (auth()->id() === $candidate->proposed_by || auth()->id() === $night->host_user_id))
                <form method="POST" action="{{ route('movie-nights.candidates.destroy', [$night, $candidate]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-secondary btn-sm" type="submit">@include('partials.icon', ['name' => 'trash']) {{ __('Remove candidate') }}</button>
                </form>
            @endif
        </div>
    </article>
@empty
    <p class="muted vote-empty">{{ __('No movies proposed yet.') }}</p>
@endforelse
</div>
