{{-- Shared site footer: copyright, TMDB attribution (required by TMDB) and legal links once they exist (S4-17, S4-19). --}}
<footer class="site-footer">
    <div class="container site-footer-inner">
        <div class="site-footer-top">
            <a class="brand site-footer-brand" href="{{ url('/') }}">
                <span class="brand-mark">@include('partials.icon', ['name' => 'play'])</span>
                <span>Movie<em>App</em></span>
            </a>
            @foreach(['legal.about' => __('About'), 'legal.privacy' => __('Privacy policy'), 'legal.terms' => __('Terms of use')] as $legalRoute => $legalLabel)
                @if(Route::has($legalRoute))
                    <a href="{{ route($legalRoute) }}">{{ $legalLabel }}</a>
                @endif
            @endforeach
        </div>
        <div class="site-footer-bottom">
            <span>&copy; {{ date('Y') }} MovieApplication</span>
            <span class="site-footer-tmdb">{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
        </div>
    </div>
</footer>
