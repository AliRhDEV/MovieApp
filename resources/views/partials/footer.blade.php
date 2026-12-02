{{-- Shared site footer: copyright, legal links and the TMDB attribution required by TMDB (S4-17, S4-19). --}}
<footer class="site-footer">
    <div class="container site-footer-inner">
        <div class="site-footer-top">
            <a class="brand site-footer-brand" href="{{ url('/') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'play'])</span>
                <span>Movie<em>App</em></span>
            </a>
            @foreach(['pages.about' => __('About'), 'pages.privacy' => __('Privacy policy'), 'pages.terms' => __('Terms of use')] as $legalRoute => $legalLabel)
                @if(Route::has($legalRoute))
                    <a href="{{ route($legalRoute) }}">{{ $legalLabel }}</a>
                @endif
            @endforeach
        </div>
        <div class="site-footer-bottom">
            <span>&copy; {{ date('Y') }} MovieApplication{{ ($area ?? null) ? ' · '.$area : '' }}</span>
            <span class="site-footer-tmdb footer-tmdb">
                <a href="https://www.themoviedb.org/" rel="noopener noreferrer">
                    {{-- The official logo from TMDB's attribution page; plain text until the file is added. --}}
                    @if(file_exists(public_path('images/tmdb-logo.svg')))
                        <img src="{{ asset('images/tmdb-logo.svg') }}" alt="TMDB" height="14">
                    @else
                        TMDB
                    @endif
                </a>
                <span>{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
            </span>
        </div>
    </div>
</footer>
