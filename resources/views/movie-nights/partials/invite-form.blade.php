<section class="panel night-invite" aria-labelledby="invite-members">
    <h2 id="invite-members">{{ __('Invite members') }}</h2>
    <form class="inline-search" method="GET" action="{{ route('movie-nights.show', $night) }}">
        <label for="invite-q">{{ __('Search people you follow or who follow you') }}</label>
        <div class="actions">
            <input id="invite-q" type="search" name="invite_q" maxlength="50" value="{{ $search }}" @error('invite_q') aria-invalid="true" aria-describedby="error-invite-q" @enderror>
            <button class="btn btn-secondary" type="submit">{{ __('Search') }}</button>
        </div>
    </form>
    @error('invite_q') <div class="field-error" id="error-invite-q">{{ $message }}</div> @enderror
    <form method="POST" action="{{ route('movie-nights.invitations.store', $night) }}">
        @csrf
        @error('user_ids') <div class="field-error" role="alert">{{ $message }}</div> @enderror
        @if($invitees->isEmpty())
            <p class="meta">{{ __('No eligible members found.') }}</p>
        @else
            <ul class="participant-list person-picks">
                @foreach($invitees as $member)
                    <li>
                        <label class="checkbox person-pick">
                            <input type="checkbox" name="user_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, old('user_ids', [])))>
                            @if($member->avatar_path)
                                <img class="avatar avatar-sm" src="{{ asset('storage/'.$member->avatar_path) }}" alt="">
                            @else
                                <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                            @endif
                            {{ $member->name }}
                        </label>
                    </li>
                @endforeach
            </ul>
            <button class="btn btn-primary" type="submit">{{ __('Invite selected') }}</button>
        @endif
    </form>
</section>
