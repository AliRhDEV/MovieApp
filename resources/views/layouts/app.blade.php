<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title', 'MovieApplication') | MovieApplication</title>

    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @include('partials.account-nav')

    <main class="page" id="content" tabindex="-1">
        <div class="container @yield('container')">
            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>&copy; {{ date('Y') }} MovieApplication</span>
            <span>{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
