<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title') | MovieApplication</title>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    <div class="auth-shell">
        <aside class="auth-art" aria-hidden="true">
            <div class="poster-wall">
                @for($i = 0; $i < 20; $i++)
                    <span></span>
                @endfor
            </div>

            <a class="brand" href="{{ url('/') }}" tabindex="-1">
                <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                <span>Movie<em>App</em></span>
            </a>

            <div class="art-copy">
                <h2>{{ __('Every film you love, in one place.') }}</h2>
                <p>{{ __('Discover new releases, keep a watchlist, build lists to share, and follow members whose taste you trust.') }}</p>
            </div>
        </aside>

        <main class="auth-main" id="content" tabindex="-1">
            <div class="auth-card">
                <a class="brand" href="{{ url('/') }}">
                    <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
                    <span>Movie<em>App</em></span>
                </a>

                @include('partials.locale-switcher')
                @include('partials.theme-switcher')

                <h1>@yield('title')</h1>
                @hasSection('lead')
                    <p class="auth-lead">@yield('lead')</p>
                @endif

                @if(session('status'))
                    <p class="alert alert-success" role="status">
                        {{ session('status') }}
                    </p>
                @endif

                @if($errors->any())
                    <div class="alert alert-error" role="alert">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
