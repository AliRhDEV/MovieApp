<nav
    aria-label="Account"
    style="display:flex; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:24px;"
>
    <span>{{ auth()->user()->name }}</span>

    <a href="{{ route('movies.index') }}" style="color:#fca5a5;">
        Movies
    </a>

    <a href="{{ route('movies.upcoming') }}" style="color:#fca5a5;">
        Upcoming
    </a>

    <a href="{{ route('watchlist.index') }}" style="color:#fca5a5;">
        Watchlist
    </a>
    
    <a href="{{ route('lists.index') }}" style="color:#fca5a5;">
        My lists
    </a>

    <a href="{{ route('lists.public') }}" style="color:#fca5a5;">
        Public lists
    </a>

    <a href="{{ route('users.show', ['user' => auth()->id()]) }}" style="color:#fca5a5;">
        My profile
    </a>
    
    <a href="{{ route('history.index') }}" style="color:#fca5a5;">
        History
    </a>
        <a href="{{ route('feed.index') }}" style="color:#fca5a5;">
        Feed
    </a>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}" style="color:#fca5a5;">
            Admin dashboard
        </a>
    @endif

    <form
        method="POST"
        action="{{ route('logout') }}"
        style="margin-left:auto;"
    >
        @csrf

        <button
            type="submit"
            style="padding:10px 16px; border:0; border-radius:6px; background:#dc2626; color:white; cursor:pointer;"
        >
            Log out
        </button>
    </form>
</nav>