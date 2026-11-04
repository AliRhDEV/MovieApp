<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 900px; margin: auto; padding: 32px 20px; }
        .header-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
        h1 { margin: 0; }
        .subtitle { color: #9ca3af; margin: 6px 0 0; }
        .message { background: #1f2937; padding: 16px; border-radius: 8px; margin-bottom: 18px; }
        .message.success { color: #bbf7d0; }
        .button { padding: 10px 16px; border: 0; border-radius: 6px; background: #dc2626; color: #fff; font-weight: bold; cursor: pointer; font-size: 15px; }
        .button:hover { background: #b91c1c; }
        .list { list-style: none; padding: 0; margin: 0; display: grid; gap: 12px; }
        .item { background: #1f2937; border-radius: 10px; padding: 14px 16px; border-left: 4px solid transparent; }
        .item.unread { border-left-color: #dc2626; background: #232f42; }
        .item a { color: #fca5a5; }
        .item .time { color: #9ca3af; font-size: 13px; margin-top: 4px; }
        .new { display: inline-block; background: #dc2626; color: #fff; font-size: 11px; font-weight: bold; border-radius: 999px; padding: 1px 7px; margin-left: 6px; vertical-align: middle; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <div class="header-row">
        <div>
            <h1>Notifications</h1>
            <p class="subtitle">{{ $unreadCount }} unread</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="button" type="submit">Mark all as read</button>
            </form>
        @endif
    </div>

    @if(session('status'))
        <div class="message success">{{ session('status') }}</div>
    @endif

    @if($notifications->isEmpty())
        <div class="message">No notifications yet. You will see new followers and likes on your reviews here.</div>
    @else
        <ul class="list">
            @foreach($notifications as $notification)
                @php $data = $notification->data; @endphp
                <li class="item {{ $notification->read_at ? '' : 'unread' }}">
                    @if(($data['kind'] ?? null) === 'new_follower')
                        <a href="{{ route('users.show', ['user' => $data['actor_id']]) }}">{{ $data['actor_name'] }}</a>
                        followed you.
                    @elseif(($data['kind'] ?? null) === 'review_liked')
                        <a href="{{ route('users.show', ['user' => $data['actor_id']]) }}">{{ $data['actor_name'] }}</a>
                        liked your review of
                        @if(!empty($data['movie_tmdb_id']))
                            <a href="{{ route('movies.show', ['id' => $data['movie_tmdb_id']]) }}">{{ $data['movie_title'] ?? 'a movie' }}</a>.
                        @else
                            {{ $data['movie_title'] ?? 'a movie' }}.
                        @endif
                    @elseif(!empty($data['message']))
                        {{-- Notifications saved with only a message, e.g. the demo seeder's sample. --}}
                        {{ $data['message'] }}
                    @else
                        You have a new notification.
                    @endif

                    @unless($notification->read_at)
                        <span class="new">New</span>
                    @endunless
                    <div class="time">{{ $notification->created_at->diffForHumans() }}</div>
                </li>
            @endforeach
        </ul>

        {{ $notifications->links() }}
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
