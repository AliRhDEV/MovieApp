<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')

    <title>MovieApplication</title>
</head>
<body>
    <div class="container">
        <header class="landing-nav">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                <span>Movie<em>App</em></span>
            </a>

            @if (Route::has('login'))
                <nav class="btn-group">
                    @auth
                        <a class="btn btn-primary" href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'movies.index') }}">
                            Dashboard
                        </a>
                    @else
                        <a class="btn btn-ghost" href="{{ route('login') }}">Log in</a>

                        @if (Route::has('register'))
                            <a class="btn btn-primary" href="{{ route('register') }}">Register</a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>

        <main>
            <section class="landing-hero">
                <div>
                    <span class="eyebrow">@include('partials.icon', ['name' => 'film']) Your personal cinema</span>
                    <h1>Discover, track and share the <em>movies you love</em>.</h1>
                    <p class="lead">
                        Search the full TMDB catalogue, keep a watchlist, write reviews, curate lists
                        and follow members whose taste you trust.
                    </p>
                    <div class="btn-group">
                        @auth
                            <a class="btn btn-primary btn-lg" href="{{ route('movies.index') }}">
                                Start exploring @include('partials.icon', ['name' => 'arrow-right'])
                            </a>
                        @else
                            <a class="btn btn-primary btn-lg" href="{{ Route::has('register') ? route('register') : route('login') }}">
                                Get started free @include('partials.icon', ['name' => 'arrow-right'])
                            </a>
                            <a class="btn btn-secondary btn-lg" href="{{ route('login') }}">I have an account</a>
                        @endauth
                    </div>
                </div>

                <div class="poster-stack" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </section>

            <section class="feature-grid">
                @foreach ([
                    ['icon' => 'search', 'title' => 'Discover', 'text' => 'Search by title or filter by genre, year, rating and language.'],
                    ['icon' => 'bookmark', 'title' => 'Watchlist', 'text' => 'Save films for later and keep a history of everything you have watched.'],
                    ['icon' => 'star', 'title' => 'Review', 'text' => 'Rate movies, write reviews and see what the community found helpful.'],
                    ['icon' => 'users', 'title' => 'Follow', 'text' => 'Follow members and see their latest reviews and lists in your feed.'],
                ] as $feature)
                    <article class="card">
                        <span class="activity-icon">@include('partials.icon', ['name' => $feature['icon']])</span>
                        <h3>{{ $feature['title'] }}</h3>
                        <p>{{ $feature['text'] }}</p>
                    </article>
                @endforeach
            </section>
        </main>
    </div>

    <footer class="site-footer" style="margin-top:0;">
        <div class="container">
            <span>&copy; {{ date('Y') }} MovieApplication</span>
            <span>This product uses the TMDB API but is not endorsed or certified by TMDB.</span>
        </div>
    </footer>
</body>
</html>
