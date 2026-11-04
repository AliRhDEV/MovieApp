<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Feed | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 900px; margin: auto; padding: 32px 20px; }
        h1 { margin: 0 0 8px; }
        .subtitle { color: #9ca3af; margin: 0 0 24px; }
        .message { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 20px; color: #d1d5db; line-height: 1.5; }
        .message a, .meta a { color: #fca5a5; }
        .activity { background: #1f2937; border-radius: 12px; padding: 16px; margin-bottom: 14px; }
        .activity h2 { margin: 0 0 6px; font-size: 18px; }
        .activity h2 a { color: #f9fafb; text-decoration: none; }
        .activity h2 a:hover { text-decoration: underline; }
        .meta { color: #9ca3af; margin: 0 0 6px; font-size: 14px; }
        .text { color: #d1d5db; margin: 0; line-height: 1.5; overflow-wrap: anywhere; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <h1>Feed</h1>
    <p class="subtitle">Recent reviews and public lists from the members you follow.</p>

    @if($activities->isEmpty())
        @if($followingCount === 0)
            <p class="message">
                You are not following anyone yet. Open a member's profile and press Follow, for example from the
                <a href="{{ route('lists.public') }}">public lists</a> page, and their activity will appear here.
            </p>
        @else
            <p class="message">
                Nothing to show yet. The members you follow have not shared any public reviews or lists.
            </p>
        @endif
    @else
        @foreach($activities as $activity)
            @php($item = $activity['item'])
            <article class="activity">
                @if($activity['type'] === 'review')
                    <p class="meta">
                        <a href="{{ route('users.show', ['user' => $item->user->id]) }}">{{ $item->user->name }}</a>
                        reviewed &middot; {{ $activity['at']->diffForHumans() }}
                    </p>
                    <h2>
                        <a href="{{ route('movies.show', ['id' => $item->movie->tmdb_id]) }}">{{ $item->movie->title }}</a>
                        &middot; {{ $item->rating }}/5
                    </h2>
                    @if($item->body)
                        <p class="text">{{ \Illuminate\Support\Str::limit($item->body, 300) }}</p>
                    @endif
                @else
                    <p class="meta">
                        <a href="{{ route('users.show', ['user' => $item->user->id]) }}">{{ $item->user->name }}</a>
                        created a public list &middot; {{ $activity['at']->diffForHumans() }}
                    </p>
                    <h2><a href="{{ route('lists.show', ['list' => $item->id]) }}">{{ $item->title }}</a></h2>
                    <p class="meta">{{ $item->movies_count }} {{ \Illuminate\Support\Str::plural('movie', $item->movies_count) }}</p>
                    @if($item->description)
                        <p class="text">{{ \Illuminate\Support\Str::limit($item->description, 300) }}</p>
                    @endif
                @endif
            </article>
        @endforeach

        @include('partials.simple-pager', ['paginator' => $activities])
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>