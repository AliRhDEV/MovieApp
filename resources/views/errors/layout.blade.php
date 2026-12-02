{{--
    Layout for error pages (403, 404). It does not extend layouts.app, because an
    error can happen before anyone is signed in and the main nav needs a user.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')
    <title>@yield('title') · MovieApplication</title>
    <style>
        .error-page { min-height: 60vh; display: grid; place-items: center; text-align: center; padding: 48px 0; }
        .error-code { font-family: var(--font-display, Outfit, sans-serif); font-size: clamp(72px, 14vw, 140px); line-height: 1; font-weight: 700; color: var(--accent); margin: 0; }
        .error-page h1 { margin: 12px 0 8px; }
        .error-page p { color: var(--text-muted); max-width: 520px; margin: 0 auto; }
        .error-actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
        .error-brand { display: inline-flex; align-items: center; gap: 10px; padding: 20px 0; color: inherit; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @auth
        @include('partials.account-nav')
    @else
        <div class="container">
            <a class="error-brand" href="{{ url('/') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                <span>MovieApplication</span>
            </a>
        </div>
    @endauth

    <main class="page" id="content" tabindex="-1">
        <div class="container">
            <section class="error-page">
                <div>
                    <p class="error-code" aria-hidden="true">@yield('code')</p>
                    <h1>@yield('title')</h1>
                    <p>@yield('message')</p>
                    <div class="error-actions">
                        @auth
                            <a class="btn btn-primary" href="{{ route('movies.index') }}">
                                @include('partials.icon', ['name' => 'film']) {{ __('Browse movies') }}
                            </a>
                            <a class="btn btn-secondary" href="{{ route('lists.public') }}">{{ __('Public lists') }}</a>
                        @else
                            <a class="btn btn-primary" href="{{ route('login') }}">{{ __('Log in') }}</a>
                            <a class="btn btn-secondary" href="{{ url('/') }}">{{ __('Home') }}</a>
                        @endauth
                    </div>
                </div>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>&copy; {{ date('Y') }} MovieApplication</span>
            <span>{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
        </div>
    </footer>
</body>
</html>
