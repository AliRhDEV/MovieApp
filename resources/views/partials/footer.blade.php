{{-- Shared site footer: copyright, TMDB attribution (required by TMDB) and legal links once they exist (S4-17, S4-19). --}}
<footer class="site-footer">
    <div class="container">
        <span>&copy; {{ date('Y') }} MovieApplication</span>
        @foreach(['legal.about' => __('About'), 'legal.privacy' => __('Privacy policy'), 'legal.terms' => __('Terms of use')] as $legalRoute => $legalLabel)
            @if(Route::has($legalRoute))
                <a href="{{ route($legalRoute) }}">{{ $legalLabel }}</a>
            @endif
        @endforeach
        <span>{{ __('This product uses the TMDB API but is not endorsed or certified by TMDB.') }}</span>
    </div>
</footer>
