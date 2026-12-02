<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}"{!! \App\Support\Theme::htmlAttributes() !!}>
<head>
    @include('partials.head')

    <title>@yield('title', __('Admin')) · MovieApplication</title>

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

            <x-flash />

            @yield('content')
        </div>
    </main>

    @include('partials.footer', ['area' => __('Admin')])

    @stack('scripts')
</body>
</html>
