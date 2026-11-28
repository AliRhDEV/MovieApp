<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}">
<head>
    @include('partials.head')

    <title>@yield('title', 'MovieApplication') | MovieApplication</title>

    @stack('styles')
</head>
<body>
    @include('partials.account-nav')

    <main class="page">
        <div class="container @yield('container')">
            @yield('content')
        </div>
    </main>

    @include('partials.footer')

    @stack('scripts')
</body>
</html>
