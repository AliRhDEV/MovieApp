{{-- Top bar for visitors who are not signed in, on pages that use layouts.app (S4-19). --}}
<header class="topbar topbar-guest">
    <nav class="container topbar-inner" aria-label="{{ __('Account') }}">
        <a class="brand" href="{{ url('/') }}">
            <span class="brand-mark">@include('partials.icon', ['name' => 'logo'])</span>
            <span>Movie<em>App</em></span>
        </a>

        <div class="nav-actions">
            @include('partials.locale-switcher')
            @include('partials.theme-switcher')
            <a class="btn btn-primary" href="{{ route('login') }}">{{ __('Log in') }}</a>
        </div>
    </nav>
</header>
