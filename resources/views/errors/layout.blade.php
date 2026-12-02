{{--
    Layout for error pages (403, 404). It does not extend layouts.app, because an
    error can happen before anyone is signed in and the main nav needs a user.
    Styles: public/css/ui-shell.css ("Error pages").
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')
    <title>@yield('title') | MovieApplication</title>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @auth
        @include('partials.account-nav')
    @else
        <header class="topbar error-bar">
            <div class="container topbar-inner">
                <a class="brand error-brand" href="{{ url('/') }}">
                    <span class="brand-mark">@include('partials.icon', ['name' => 'play'])</span>
                    <span>Movie<em>App</em></span>
                </a>
            </div>
        </header>
    @endauth

    <main class="page error-main" id="content" tabindex="-1">
        <div class="container">
            <section class="error-page">
                <div class="error-stage">
                    <p class="error-code" aria-hidden="true">@yield('code')</p>
                    <h1>@yield('title')</h1>
                    <p class="error-message">@yield('message')</p>
                    <div class="error-actions">
                        @auth
                            <a class="btn btn-primary btn-lg" href="{{ route('movies.index') }}">
                                @include('partials.icon', ['name' => 'film']) {{ __('Browse movies') }}
                            </a>
                            <a class="btn btn-secondary btn-lg" href="{{ route('lists.public') }}">
                                @include('partials.icon', ['name' => 'globe']) {{ __('Public lists') }}
                            </a>
                        @else
                            <a class="btn btn-primary btn-lg" href="{{ route('login') }}">{{ __('Log in') }}</a>
                            <a class="btn btn-secondary btn-lg" href="{{ url('/') }}">
                                @include('partials.icon', ['name' => 'home']) {{ __('Home') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </section>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
