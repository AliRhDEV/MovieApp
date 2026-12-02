@php
    $highest = $candidates->max('votes_count');
    $tied = $candidates->where('votes_count', $highest);
@endphp
<form class="night-close-voting" method="POST" action="{{ route('movie-nights.voting.close', $night) }}">
    @csrf
    @if($tied->count() > 1)
        <label for="winner-candidate-id">
            {{ $highest === 0 ? __('No votes yet. Pick a movie:') : __('Votes are tied. Pick a tied movie:') }}
        </label>
        <select id="winner-candidate-id" name="winner_candidate_id" required>
            <option value="">{{ __('Choose a movie') }}</option>
            @foreach($tied as $candidate)
                <option value="{{ $candidate->id }}" @selected(old('winner_candidate_id') == $candidate->id)>{{ $candidate->movie?->title }}</option>
            @endforeach
        </select>
    @endif
    <button class="btn btn-primary" type="submit">{{ __('Close voting and confirm movie') }}</button>
</form>
