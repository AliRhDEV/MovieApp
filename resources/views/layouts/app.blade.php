<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title', 'MovieApplication') · MovieApplication</title>

    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    {{-- A page with a full-bleed hero sets @section('body-class', 'has-hero') and fills @section('hero'):
         the top bar then floats over the artwork until the page scrolls (ui.js). --}}
    <div class="app-shell has-bottom-nav @yield('body-class')">
        @auth
            @include('partials.account-nav')
        @else
            @include('partials.guest-nav')
        @endauth

        <main class="page" id="content" tabindex="-1">
            @yield('hero')
            <div class="container @yield('container')">
                <x-flash />

                @yield('content')
            </div>
        </main>

        @include('partials.footer')
    </div>

    @stack('scripts')
</body>
</html>
