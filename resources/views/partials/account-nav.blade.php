@php
    $navUser = auth()->user();
    $unreadNotifications = $navUser->unreadNotifications()->count();

    // Primary destinations shown in the top bar (and in the menu on small screens).
    $primaryLinks = [
        ['route' => 'movies.index', 'match' => ['movies.index', 'movies.show', 'reviews.*'], 'label' => 'Movies', 'icon' => 'film'],
        ['route' => 'for-you.index', 'match' => ['for-you.index'], 'label' => 'For you', 'icon' => 'star'],
        ['route' => 'movies.upcoming', 'match' => ['movies.upcoming'], 'label' => 'Upcoming', 'icon' => 'calendar'],
        ['route' => 'watchlist.index', 'match' => ['watchlist.*'], 'label' => 'Watchlist', 'icon' => 'bookmark'],
        ['route' => 'lists.index', 'match' => ['lists.index', 'lists.create'], 'label' => 'My lists', 'icon' => 'list'],
        ['route' => 'lists.public', 'match' => ['lists.public'], 'label' => 'Public lists', 'icon' => 'globe'],
        ['route' => 'feed.index', 'match' => ['feed.*'], 'label' => 'Feed', 'icon' => 'activity'],
    ];
@endphp

<header class="topbar">
    <nav class="container topbar-inner" aria-label="Account">
        <a class="brand" href="{{ route('movies.index') }}">
            <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
            <span>Movie<em>App</em></span>
        </a>

        <div class="nav-links">
            @foreach($primaryLinks as $link)
                <a class="nav-link" href="{{ route($link['route']) }}"
                   @if(request()->routeIs(...$link['match'])) aria-current="page" @endif>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>

        <div class="nav-actions">
            <a href="{{ route('notifications.index') }}" data-feature="notification-bell"
               class="icon-button"
               aria-label="Notifications, {{ $unreadNotifications }} unread"
               title="Notifications"
               @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
                @include('partials.icon', ['name' => 'bell'])
                <span class="sr-only">Notifications</span>
                @if($unreadNotifications > 0)
                    <span class="count-badge" data-unread-count="{{ $unreadNotifications }}">
                        {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                    </span>
                @endif
            </a>

            <details class="menu">
                <summary aria-label="Open account menu">
                    @if($navUser->avatar_path)
                        <img class="avatar avatar-sm" src="{{ asset('storage/'.$navUser->avatar_path) }}" alt="">
                    @else
                        <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($navUser->name, 0, 1)) }}</span>
                    @endif
                    <span class="menu-name">{{ $navUser->name }}</span>
                    @include('partials.icon', ['name' => 'chevron-down', 'class' => 'chevron'])
                </summary>

                <div class="menu-panel">
                    <div class="menu-header">
                        <strong>{{ $navUser->name }}</strong>
                        <span>{{ $navUser->isAdmin() ? 'Administrator' : 'Member' }}</span>
                    </div>

                    <div class="menu-mobile-only">
                        @foreach($primaryLinks as $link)
                            <a class="menu-item" href="{{ route($link['route']) }}">
                                @include('partials.icon', ['name' => $link['icon']])
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                        <div class="menu-divider"></div>
                    </div>

                    <a class="menu-item" href="{{ route('users.show', ['user' => auth()->id()]) }}">
                        @include('partials.icon', ['name' => 'user'])
                        My profile
                    </a>
                    <a class="menu-item" href="{{ route('preferences.edit') }}"
                       @if(request()->routeIs('preferences.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'star'])
                        Preferences
                    </a>
                    <a class="menu-item" href="{{ route('history.index') }}">
                        @include('partials.icon', ['name' => 'history'])
                        History
                    </a>
                                        <a class="menu-item" href="{{ route('stats.year') }}"
                       @if(request()->routeIs('stats.year')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'activity'])
                        My year in movies
                    </a>
                    <a class="menu-item" href="{{ route('movie-nights.index') }}"
                       @if(request()->routeIs('movie-nights.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'calendar'])
                        Movie nights
                    </a>
                    <a class="menu-item" href="{{ route('discussions.index') }}"
                       @if(request()->routeIs('discussions.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'message'])
                        Discussions
                    </a>
                    <a class="menu-item" href="{{ route('leaderboard.index') }}"
                       @if(request()->routeIs('leaderboard.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'star'])
                        Top reviewers
                    </a>
                    @if($navUser->isAdmin())
                        <a class="menu-item" href="{{ route('admin.dashboard') }}">
                            @include('partials.icon', ['name' => 'shield'])
                            Admin dashboard
                        </a>
                    @endif

                    <div class="menu-divider"></div>

                    @include('partials.locale-switcher')

                    <div class="menu-divider"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout">
                            @include('partials.icon', ['name' => 'logout'])
                            Log out
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </nav>
</header>
