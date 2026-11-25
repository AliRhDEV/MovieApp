{{--
    One suggested member (S3-24). $suggestion is an array from FollowSuggestionService; $return is 'feed' or 'suggestions'.
    A private profile shows only the name and the reason, never activity or counts (BR-1).
--}}
<article class="person-row suggestion-row">
    @if($suggestion['is_profile_public'] && $suggestion['avatar_path'])
        <img class="avatar" src="{{ asset('storage/'.$suggestion['avatar_path']) }}" alt="">
    @else
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($suggestion['name'], 0, 1)) }}</span>
    @endif

    <div class="suggestion-text">
        <a class="name" href="{{ route('users.show', ['user' => $suggestion['id']]) }}">{{ $suggestion['name'] }}</a>
        <span class="muted text-sm">
            {{ $suggestion['reason'] }}
            @if($suggestion['is_profile_public'])
                · {{ $suggestion['followers_count'] }} {{ $suggestion['followers_count'] === 1 ? 'follower' : 'followers' }}
            @endif
        </span>
    </div>

    <form method="POST" action="{{ route('users.follow', ['user' => $suggestion['id']]) }}">
        @csrf
        <input type="hidden" name="return" value="{{ $return }}">
        <button class="btn btn-primary btn-sm" type="submit" aria-label="Follow {{ $suggestion['name'] }}">
            @include('partials.icon', ['name' => 'plus']) Follow
        </button>
    </form>
</article>
