<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Public Lists | MovieApplication</title>
    @include('lists.partials.styles')
</head>
<body>
<div class="container">
    @include('partials.account-nav')

    <div class="header-row">
        <div>
            <h1>Public lists</h1>
            <p class="subtitle">Movie lists shared by members of the community.</p>
        </div>
        <a class="button secondary" href="{{ route('lists.index') }}">My lists</a>
    </div>

    <form method="GET" action="{{ route('lists.public') }}" class="actions" style="margin-bottom:22px;">
        <input type="text" name="search" value="{{ $search }}" maxlength="100"
               placeholder="Search lists by title" aria-label="Search lists by title"
               style="flex:1; min-width:220px;">
        <button class="button" type="submit">Search</button>
        @if($search !== '')
            <a class="button secondary" href="{{ route('lists.public') }}">Clear</a>
        @endif
    </form>
    @error('search') <div class="message error">{{ $message }}</div> @enderror

    @if($lists->isEmpty())
        <div class="message">
            @if($search !== '')
                No public lists match "{{ $search }}".
            @else
                No public lists yet. Make one of your lists public to share it here.
            @endif
        </div>
    @else
        <div class="grid">
            @foreach($lists as $list)
                <article class="card">
                    <h2><a href="{{ route('lists.show', $list) }}">{{ $list->title }}</a></h2>
                    <p class="meta">
                        By <a href="{{ route('users.show', $list->user) }}" style="color:#fca5a5;">{{ $list->user->name }}</a>
                        &middot; {{ $list->movies_count }} {{ \Illuminate\Support\Str::plural('movie', $list->movies_count) }}
                    </p>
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
