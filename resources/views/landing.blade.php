{{-- Guest landing page (S4-17). Members never see it: LandingController sends them to the app. --}}
@php
    $pageTitle = __('Discover, review and watch movies with your friends');
    $pageDescription = __('Find movies, write reviews, build lists, follow friends and plan movie nights together. Free to join.');
    $features = [
        ['icon' => 'star', 'title' => __('Reviews and ratings'), 'text' => __('Rate what you watch and read honest reviews from other members.')],
        ['icon' => 'list', 'title' => __('Lists and watchlist'), 'text' => __('Keep a watchlist and build lists to share or to make together.')],
        ['icon' => 'users', 'title' => __('Follow and feed'), 'text' => __('Follow members whose taste you trust and see their activity in your feed.')],
        ['icon' => 'calendar', 'title' => __('Movie nights'), 'text' => __('Invite friends, propose movies and vote on what to watch.')],
        ['icon' => 'message', 'title' => __('Discussions'), 'text' => __('Talk about any movie in its own discussion rooms.')],
        ['icon' => 'heart', 'title' => __('Recommendations'), 'text' => __('Get suggestions picked for you from your ratings and favourites.')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>MovieApplication | {{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ route('home') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="MovieApplication">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:title" content="MovieApplication | {{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ asset('images/icons/icon-512.png') }}">
    <meta name="twitter:card" content="summary">
    @if($trending !== [])
        <link rel="preconnect" href="https://image.tmdb.org">
    @endif
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    <header class="landing-top">
        <div class="container landing-top-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                <span>Movie<em>App</em></span>
            </a>
            <div class="landing-top-actions">
                @include('partials.locale-switcher')
                @include('partials.theme-switcher')
                <a class="btn btn-ghost" href="{{ route('login') }}">{{ __('Log in') }}</a>
            </div>
        </div>
    </header>

    <main id="content">
        <section class="landing-hero" aria-labelledby="landing-title">
            <div class="container landing-hero-inner">
                <h1 id="landing-title">{{ $pageTitle }}</h1>
                <p class="landing-pitch">{{ $pageDescription }}</p>

                <div class="landing-cta">
                    <a class="btn btn-primary btn-lg" href="{{ route('register') }}">{{ __('Create an account') }}</a>
                    <a class="btn btn-secondary btn-lg" href="{{ route('login') }}">{{ __('Log in') }}</a>
                </div>

                <div class="landing-social">
                    <a class="social-btn" href="{{ route('auth.google') }}">
                        @include('partials.icon', ['name' => 'google'])
                        {{ __('Continue with Google') }}
                    </a>
                    <a class="social-btn" href="{{ route('auth.github') }}">
                        @include('partials.icon', ['name' => 'github'])
                        {{ __('Continue with GitHub') }}
                    </a>
                </div>
            </div>
        </section>

        @if($trending !== [])
            <section class="landing-section" aria-labelledby="trending-title" data-feature="landing-trending">
                <div class="container">
                    <h2 id="trending-title">{{ __('Trending this week') }}</h2>
                    <ul class="landing-posters">
                        @foreach($trending as $index => $movie)
                            <li>
                                <img src="https://image.tmdb.org/t/p/w185{{ $movie['poster_path'] }}"
                                     alt="{{ $movie['title'] }}" width="185" height="278"
                                     @if($index >= 3) loading="lazy" @endif decoding="async">
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        <section class="landing-section" aria-labelledby="features-title">
            <div class="container">
                <h2 id="features-title">{{ __('Everything for movie lovers') }}</h2>
                <div class="landing-features">
                    @foreach($features as $feature)
                        <article class="card landing-feature">
                            <span class="landing-feature-icon">@include('partials.icon', ['name' => $feature['icon']])</span>
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        @if($reviews !== [])
            <section class="landing-section" aria-labelledby="community-title" data-feature="landing-community">
                <div class="container">
                    <h2 id="community-title">{{ __('From the community') }}</h2>
                    <div class="landing-reviews">
                        @foreach($reviews as $review)
                            <figure class="card landing-review">
                                @if($review['poster_path'])
                                    <img src="https://image.tmdb.org/t/p/w92{{ $review['poster_path'] }}" alt="" width="60" height="90" loading="lazy" decoding="async">
                                @endif
                                <div>
                                    <p class="landing-review-head">
                                        <span class="stars" aria-label="{{ __(':count out of 5 stars', ['count' => $review['rating']]) }}">{{ str_repeat('★', $review['rating']) }}</span>
                                        <strong dir="auto">{{ $review['movie_title'] }}</strong>
                                    </p>
                                    <blockquote dir="auto">{{ $review['excerpt'] }}</blockquote>
                                    <figcaption dir="auto">{{ $review['author'] }}</figcaption>
                                </div>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="landing-section landing-final">
            <div class="container">
                <h2>{{ __('Ready for your next movie?') }}</h2>
                <a class="btn btn-primary btn-lg" href="{{ route('register') }}">{{ __('Create an account') }}</a>
            </div>
        </section>
    </main>

    @include('partials.footer')
</body>
</html>
