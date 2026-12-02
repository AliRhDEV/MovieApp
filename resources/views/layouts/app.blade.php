<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title', 'MovieApplication') · MovieApplication</title>

    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @auth
        @include('partials.account-nav')
    @else
        @include('partials.guest-nav')
    @endauth

    <main class="page" id="content" tabindex="-1">
        <div class="container @yield('container')">
            <x-flash />

            @yield('content')
        </div>
    </main>

    @include('partials.footer')

    @stack('scripts')
</body>
</html>
