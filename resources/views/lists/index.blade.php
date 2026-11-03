<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Lists | MovieApplication</title>
    @include('lists.partials.styles')
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <div class="header-row">
        <div>
            <h1>My lists</h1>
            <p class="subtitle">Group movies your way, for example "Best of 2010" or "Movies to watch with friends".</p>
        </div>
        <a class="button" href="{{ route('lists.create') }}">+ New list</a>
    </div>

    @if(session('status'))
        <div class="message success">{{ session('status') }}</div>
    @endif

    @if($lists->isEmpty())
        <div class="message">You have no lists yet. Create your first one with "New list".</div>
    @else
        <div class="grid">
            @foreach($lists as $list)
                <article class="card">
                    <h2>
                        <a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a>
                        <span class="badge {{ $list->is_public ? 'public' : 'private' }}">{{ $list->is_public ? 'Public' : 'Private' }}</span>
                    </h2>
                    <p class="meta">{{ $list->movies_count }} {{ \Illuminate\Support\Str::plural('movie', $list->movies_count) }}</p>
                    @if($list->description)
                        <p>{{ \Illuminate\Support\Str::limit($list->description, 120) }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $lists->links() }}
    @endif

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
