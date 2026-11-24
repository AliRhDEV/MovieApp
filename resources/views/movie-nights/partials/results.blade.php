@php $totalVotes = $candidates->sum('votes_count'); @endphp
@forelse($candidates as $candidate)
    @php $percent = $totalVotes ? (int) round($candidate->votes_count / $totalVotes * 100) : 0; @endphp
    <article class="panel">
        <div class="actions">
            @if($candidate->movie?->poster_path)
                <img class="night-candidate-poster" width="80" loading="lazy"
                     src="https://image.tmdb.org/t/p/w154{{ $candidate->movie->poster_path }}"
                     alt="Poster for {{ $candidate->movie->title }}">
            @endif
            <div>
                @if($candidate->movie)
                    <h3><a href="{{ route('movies.show', $candidate->movie->tmdb_id) }}">{{ $candidate->movie->title }}</a></h3>
                @else
                    <h3>Movie removed</h3>
                @endif
                <p>Proposed by {{ $candidate->proposer?->name ?? 'Former member' }}</p>
                @if($night->status !== \App\Support\MovieNightStatus::PLANNING)
                    <label for="candidate-progress-{{ $candidate->id }}">{{ $candidate->votes_count }} votes ({{ $percent }}%)</label>
                    <progress id="candidate-progress-{{ $candidate->id }}" max="{{ max(1, $totalVotes) }}" value="{{ $candidate->votes_count }}">{{ $percent }}%</progress>
                @endif
                @if($myVote === $candidate->id)
                    <span class="badge badge-accent">Your vote</span>
                @endif
            </div>
        </div>
        @can('propose', $night)
            @if($canVoteNow)
                <form method="POST" action="{{ route('movie-nights.votes.store', $night) }}">
                    @csrf
                    <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
                    <button class="btn {{ $myVote === $candidate->id ? 'btn-primary' : 'btn-secondary' }} btn-sm"
                            type="submit" aria-pressed="{{ $myVote === $candidate->id ? 'true' : 'false' }}">Vote</button>
                </form>
            @endif
        @endcan
        @if($isPlanning && (auth()->id() === $candidate->proposed_by || auth()->id() === $night->host_user_id))
            <form method="POST" action="{{ route('movie-nights.candidates.destroy', [$night, $candidate]) }}">
                @csrf @method('DELETE')
                <button class="btn btn-secondary btn-sm" type="submit">Remove candidate</button>
            </form>
        @endif
    </article>
@empty
    <p>No movies proposed yet.</p>
@endforelse
