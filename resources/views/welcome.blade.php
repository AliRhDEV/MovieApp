<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>MovieApplication</title>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    <div class="container">
        <header class="landing-nav">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                <span>Movie<em>App</em></span>
            </a>

            {{-- Visitors can pick their language on the landing page too (S3-31 UI-1). --}}
            @include('partials.locale-switcher')
            @include('partials.theme-switcher')

            @if (Route::has('login'))
                <nav class="btn-group">
                    @auth
                        <a class="btn btn-primary" href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'movies.index') }}">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a class="btn btn-ghost" href="{{ route('login') }}">{{ __('Log in') }}</a>

                        @if (Route::has('register'))
                            <a class="btn btn-primary" href="{{ route('register') }}">{{ __('Register') }}</a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>

        <main id="content" tabindex="-1">
            <section class="landing-hero">
                <div>
                    <span class="eyebrow">@include('partials.icon', ['name' => 'film']) {{ __('Your personal cinema') }}</span>
                    {{-- The highlighted words are a placeholder so each language keeps its own word order. --}}
                    <h1>{!! __('Discover, track and share the :highlight.', ['highlight' => '<em>'.e(__('movies you love')).'</em>']) !!}</h1>
                    <p class="lead">
                        {{ __('Search the full TMDB catalogue, keep a watchlist, write reviews, curate lists and follow members whose taste you trust.') }}
                    </p>
                    <div class="btn-group">
                        @auth
                            <a class="btn btn-primary btn-lg" href="{{ route('movies.index') }}">
                                {{ __('Start exploring') }} <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-right'])</span>
                            </a>
                        @else
                            <a class="btn btn-primary btn-lg" href="{{ Route::has('register') ? route('register') : route('login') }}">
                                {{ __('Get started free') }} <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-right'])</span>
                            </a>
                            <a class="btn btn-secondary btn-lg" href="{{ route('login') }}">{{ __('I have an account') }}</a>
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
                    ['icon' => 'search', 'title' => __('Discover'), 'text' => __('Search by title or filter by genre, year, rating and language.')],
                    ['icon' => 'bookmark', 'title' => __('Watchlist'), 'text' => __('Save films for later and keep a history of everything you have watched.')],
                    ['icon' => 'star', 'title' => __('Review'), 'text' => __('Rate movies, write reviews and see what the community found helpful.')],
                    ['icon' => 'users', 'title' => __('Follow'), 'text' => __('Follow members and see their latest reviews and lists in your feed.')],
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
            <span>{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
        </div>
    </footer>
</body>
</html>
