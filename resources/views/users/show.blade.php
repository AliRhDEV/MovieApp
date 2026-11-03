<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $profileUser->name }} | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 900px; margin: auto; padding: 32px 20px; }
        .header { display: flex; align-items: center; gap: 20px; margin-bottom: 24px; }
        .avatar { width: 84px; height: 84px; flex: none; display: grid; place-items: center; border-radius: 50%; background: #374151; font-size: 34px; font-weight: bold; }
        h1 { margin: 0 0 6px; }
        .bio { color: #d1d5db; margin: 0 0 10px; line-height: 1.5; }
        .counts { display: flex; gap: 20px; color: #9ca3af; font-size: 14px; }
        .counts strong { color: #f9fafb; }
        .counts a { color: inherit; text-decoration: none; }
        .counts a:hover { color: #f9fafb; text-decoration: underline; }
        .note { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 20px; color: #d1d5db; }
        .note.success { color: #bbf7d0; }
        .note.error { color: #fecaca; }
        .follow-form { margin: 12px 0 0; }
        .follow-button { padding: 9px 18px; border: 0; border-radius: 6px; background: #dc2626; color: white; cursor: pointer; font-size: 14px; }
        .follow-button.following { background: #4b5563; }
        h2 { margin: 32px 0 12px; font-size: 22px; }
        .card { background: #1f2937; border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .card h3 { margin: 0 0 6px; font-size: 18px; }
        .card a { color: #f9fafb; text-decoration: none; }
        .card a:hover { text-decoration: underline; }
        .meta { color: #9ca3af; margin: 0 0 6px; font-size: 14px; }
        .text { color: #d1d5db; margin: 0; line-height: 1.5; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    @if(session('status'))
        <p class="note success" role="status">{{ session('status') }}</p>
    @endif

    @if(session('error'))
        <p class="note error" role="alert">{{ session('error') }}</p>
    @endif

    <div class="header">
        @if (! $isRestricted && $profileUser->avatar_path)
            <img
                class="avatar"
                src="{{ asset('storage/'.$profileUser->avatar_path) }}"
                alt="{{ $profileUser->name }}'s avatar"
                style="object-fit:cover;"
            >
        @else
            <div class="avatar" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($profileUser->name, 0, 1)) }}
            </div>
        @endif
        <div>
            <h1>{{ $profileUser->name }}</h1>

            @unless($isRestricted)
                @if($profileUser->bio)
                    <p class="bio">{{ $profileUser->bio }}</p>
                @endif

                <div class="counts">
                    <a href="{{ route('users.followers', ['user' => $profileUser->id]) }}"><strong>{{ $followersCount }}</strong> followers</a>
                    <a href="{{ route('users.following', ['user' => $profileUser->id]) }}"><strong>{{ $followingCount }}</strong> following</a>
                </div>
            @endunless

            @unless($isOwner)
                <form class="follow-form" method="POST"
                      action="{{ $isFollowing ? route('users.unfollow', ['user' => $profileUser->id]) : route('users.follow', ['user' => $profileUser->id]) }}">
                    @csrf
                    @if($isFollowing)
                        @method('DELETE')
                    @endif
                    <button type="submit" class="follow-button {{ $isFollowing ? 'following' : '' }}">
                        {{ $isFollowing ? 'Unfollow' : 'Follow' }}
                    </button>
                </form>
            @endunless
        </div>
    </div>

    @if($isOwner)
        <p class="note">
            This is how other members see your profile.

            <a href="{{ route('profile.edit') }}" style="color:#fca5a5;">
                Edit my profile
            </a>
        </p>
    @endif

    @if($isRestricted)
        <p class="note">This profile is private.</p>
    @elseif(! $showActivity)
        <p class="note">This member keeps their activity private.</p>
    @else
        <h2>Recent reviews</h2>
        @forelse($reviews as $review)
            <article class="card">
                <h3><a href="{{ route('movies.show', ['id' => $review->movie->tmdb_id]) }}">{{ $review->movie->title }}</a></h3>
                <p class="meta">Rating: {{ $review->rating }} &middot; {{ $review->created_at->diffForHumans() }}</p>
                @if($review->body)
                    <p class="text">{{ \Illuminate\Support\Str::limit($review->body, 300) }}</p>
                @endif
            </article>
        @empty
            <p class="note">No reviews yet.</p>
        @endforelse

        <h2>Public lists</h2>
        @forelse($lists as $list)
            <article class="card">
                <h3><a href="{{ route('lists.show', $list) }}" style="color:inherit;">{{ $list->title }}</a></h3>
                <p class="meta">{{ $list->movies_count }} {{ \Illuminate\Support\Str::plural('movie', $list->movies_count) }}</p>
                @if($list->description)
                    <p class="text">{{ $list->description }}</p>
                @endif
            </article>
        @empty
            <p class="note">No public lists yet.</p>
        @endforelse
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
