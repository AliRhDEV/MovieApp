<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title', __('Admin')) | MovieApplication</title>

    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    @include('partials.account-nav')

    <main class="page admin-page" id="content" tabindex="-1">
        <div class="container">
            <div class="admin-head">
                <span class="eyebrow">@include('partials.icon', ['name' => 'shield']) {{ __('Administration') }}</span>

                <nav class="tabs admin-tabs" aria-label="{{ __('Administration') }}">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
                    >
                        @include('partials.icon', ['name' => 'grid'])
                        {{ __('Dashboard') }}
                    </a>

                    @foreach ([
                        'admin.users.index' => [__('Users'), 'users'],
                        'admin.reviews.index' => [__('Reviews'), 'star'],
                        'admin.movies.index' => [__('Movies'), 'film'],
                        'admin.discussions.index' => [__('Discussions'), 'message'],
                    ] as $routeName => [$label, $tabIcon])
                        @if (\Illuminate\Support\Facades\Route::has($routeName))
                            <a
                                href="{{ route($routeName) }}"
                                @if(request()->routeIs(str_replace('.index', '.*', $routeName))) aria-current="page" @endif
                            >
                                @include('partials.icon', ['name' => $tabIcon])
                                {{ $label }}
                            </a>
                        @else
                            <span class="faint admin-tab-soon">{{ __(':label (coming soon)', ['label' => $label]) }}</span>
                        @endif
                    @endforeach
                </nav>
            </div>

            @if (session('status'))
                <p class="alert alert-success" role="status">{{ session('status') }}</p>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container site-footer-inner">
            <div class="site-footer-bottom">
                <span>&copy; {{ date('Y') }} MovieApplication &middot; {{ __('Admin') }}</span>
                <span class="site-footer-tmdb">{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
