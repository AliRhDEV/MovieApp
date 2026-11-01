<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ucfirst($kind) }} | {{ $profileUser->name }} | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 900px; margin: auto; padding: 32px 20px; }
        h1 { margin: 24px 0 8px; }
        .meta { color: #9ca3af; margin: 0 0 24px; }
        .links { display: flex; gap: 20px; margin-bottom: 20px; }
        a { color: #fca5a5; }
        .card { background: #1f2937; border-radius: 12px; padding: 16px; margin-bottom: 12px; }
        .card a { color: #f9fafb; font-size: 18px; font-weight: bold; }
        .empty { background: #1f2937; border-radius: 8px; padding: 16px; color: #d1d5db; }
        footer { color: #9ca3af; font-size: 12px; margin-top: 45px; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <h1>{{ $kind === 'followers' ? 'Followers of '.$profileUser->name : $profileUser->name.' is following' }}</h1>
    <p class="meta">{{ $users->total() }} {{ $kind === 'followers' ? 'followers' : 'following' }}</p>

    <nav class="links" aria-label="Profile connections">
        <a href="{{ route('users.show', ['user' => $profileUser->id]) }}">Back to profile</a>
        <a href="{{ route($kind === 'followers' ? 'users.following' : 'users.followers', ['user' => $profileUser->id]) }}">
            View {{ $kind === 'followers' ? 'following' : 'followers' }}
        </a>
    </nav>

    @forelse ($users as $member)
        <article class="card">
            <a href="{{ route('users.show', ['user' => $member->id]) }}">{{ $member->name }}</a>
        </article>
    @empty
        <p class="empty">{{ $kind === 'followers' ? 'No followers yet.' : 'Not following anyone yet.' }}</p>
    @endforelse

    {{ $users->links('partials.simple-pager') }}

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
