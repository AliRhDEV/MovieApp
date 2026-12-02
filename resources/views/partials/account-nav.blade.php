@php
    $navUser = auth()->user();
    $unreadNotifications = $navUser->unreadNotificationsCount();

    // Primary destinations shown in the top bar (and in the menu on small screens).
    // "Ask" is not in this list: it has its own pill on the right (Ctrl+K, ui.js).
    $primaryLinks = [
        ['route' => 'movies.index', 'match' => ['movies.index', 'movies.show', 'reviews.*'], 'label' => __('Movies'), 'icon' => 'film'],
        ['route' => 'for-you.index', 'match' => ['for-you.index'], 'label' => __('For you'), 'icon' => 'star'],
        ['route' => 'movies.upcoming', 'match' => ['movies.upcoming'], 'label' => __('Upcoming'), 'icon' => 'calendar'],
        ['route' => 'watchlist.index', 'match' => ['watchlist.*'], 'label' => __('Watchlist'), 'icon' => 'bookmark'],
        ['route' => 'lists.index', 'match' => ['lists.index', 'lists.create'], 'label' => __('My lists'), 'icon' => 'list'],
        ['route' => 'lists.public', 'match' => ['lists.public'], 'label' => __('Public lists'), 'icon' => 'globe'],
        ['route' => 'feed.index', 'match' => ['feed.*'], 'label' => __('Feed'), 'icon' => 'activity'],
    ];

    // Bottom bar on phones: the five most used destinations.
    $bottomLinks = [
        ['route' => 'movies.index', 'match' => ['movies.index', 'movies.show', 'reviews.*'], 'label' => __('Movies'), 'icon' => 'film'],
        ['route' => 'for-you.index', 'match' => ['for-you.index'], 'label' => __('For you'), 'icon' => 'star'],
        ['route' => 'assistant.index', 'match' => ['assistant.*'], 'label' => __('Ask'), 'icon' => 'sparkles'],
        ['route' => 'watchlist.index', 'match' => ['watchlist.*'], 'label' => __('Watchlist'), 'icon' => 'bookmark'],
        ['route' => 'feed.index', 'match' => ['feed.*'], 'label' => __('Feed'), 'icon' => 'activity'],
    ];
@endphp

<header class="topbar" data-topbar>
    <nav class="container topbar-inner" aria-label="{{ __('Account') }}">
        <a class="brand" href="{{ route('movies.index') }}">
            <span class="brand-mark">@include('partials.icon', ['name' => 'play'])</span>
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
            {{-- Search opens inside the bar and sends a normal GET to the movies page. --}}
            <form class="nav-search" method="GET" action="{{ route('movies.index') }}" role="search" data-nav-search>
                <button class="icon-button" type="submit" aria-label="{{ __('Open search') }}" aria-expanded="false" data-nav-search-toggle>
                    @include('partials.icon', ['name' => 'search'])
                </button>
                <input type="search" name="query" maxlength="100" autocomplete="off"
                       placeholder="{{ __('Titles, people, genres') }}" aria-label="{{ __('Search movies') }}">
            </form>

            <a class="ask-pill" href="{{ route('assistant.index') }}" data-ask-shortcut
               title="{{ __('Ask MovieApp (Ctrl+K)') }}"
               @if(request()->routeIs('assistant.*')) aria-current="page" @endif>
                @include('partials.icon', ['name' => 'sparkles'])
                <span>{{ __('Ask') }}</span>
                <kbd aria-hidden="true">{{ __('Ctrl K') }}</kbd>
            </a>

            <a href="{{ route('notifications.index') }}" data-feature="notification-bell"
               class="icon-button"
               aria-label="{{ __('Notifications, :count unread', ['count' => $unreadNotifications]) }}"
               title="{{ __('Notifications') }}"
               @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
                @include('partials.icon', ['name' => 'bell'])
                <span class="sr-only">{{ __('Notifications') }}</span>
                @if($unreadNotifications > 0)
                    <span class="count-badge" data-unread-count="{{ $unreadNotifications }}">
                        {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                    </span>
                @endif
            </a>

            <details class="menu">
                <summary aria-label="{{ __('Open account menu') }}">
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
                        @if($navUser->avatar_path)
                            <img class="avatar" src="{{ asset('storage/'.$navUser->avatar_path) }}" alt="">
                        @else
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($navUser->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <strong>{{ $navUser->name }}</strong>
                            <span>{{ $navUser->isAdmin() ? __('Administrator') : __('Member') }}</span>
                        </div>
                    </div>

                    <div class="menu-mobile-only">
                        @foreach($primaryLinks as $link)
                            <a class="menu-item" href="{{ route($link['route']) }}">
                                @include('partials.icon', ['name' => $link['icon']])
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                        <a class="menu-item" href="{{ route('assistant.index') }}">
                            @include('partials.icon', ['name' => 'sparkles'])
                            {{ __('Ask') }}
                        </a>
                        <div class="menu-divider"></div>
                    </div>

                    <a class="menu-item" href="{{ route('users.show', ['user' => auth()->id()]) }}">
                        @include('partials.icon', ['name' => 'user'])
                        {{ __('My profile') }}
                    </a>
                    <a class="menu-item" href="{{ route('preferences.edit') }}"
                       @if(request()->routeIs('preferences.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'star'])
                        {{ __('Preferences') }}
                    </a>
                    <a class="menu-item" href="{{ route('history.index') }}">
                        @include('partials.icon', ['name' => 'history'])
                        {{ __('History') }}
                    </a>
                    <a class="menu-item" href="{{ route('stats.year') }}"
                       @if(request()->routeIs('stats.year')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'activity'])
                        {{ __('My year in movies') }}
                    </a>
                    <a class="menu-item" href="{{ route('movie-nights.index') }}"
                       @if(request()->routeIs('movie-nights.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'calendar'])
                        {{ __('Movie nights') }}
                    </a>
                    <a class="menu-item" href="{{ route('discussions.index') }}"
                       @if(request()->routeIs('discussions.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'message'])
                        {{ __('Discussions') }}
                    </a>
                    <a class="menu-item" href="{{ route('leaderboard.index') }}"
                       @if(request()->routeIs('leaderboard.*')) aria-current="page" @endif>
                        @include('partials.icon', ['name' => 'star'])
                        {{ __('Top reviewers') }}
                    </a>
                    @if($navUser->isAdmin())
                        <a class="menu-item" href="{{ route('admin.dashboard') }}">
                            @include('partials.icon', ['name' => 'shield'])
                            {{ __('Admin dashboard') }}
                        </a>
                    @endif

                    <div class="menu-divider"></div>

                    @include('partials.locale-switcher')
                    @include('partials.theme-switcher')

                    <div class="menu-divider"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout">
                            @include('partials.icon', ['name' => 'logout'])
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </nav>
</header>

<nav class="bottom-nav" aria-label="{{ __('Quick links') }}">
    @foreach($bottomLinks as $link)
        <a href="{{ route($link['route']) }}" @if(request()->routeIs(...$link['match'])) aria-current="page" @endif>
            @include('partials.icon', ['name' => $link['icon']])
            <span>{{ $link['label'] }}</span>
        </a>
    @endforeach
</nav>
