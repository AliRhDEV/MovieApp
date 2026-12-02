{{-- Shared site footer: copyright, legal links and the TMDB attribution required by TMDB (S4-17, S4-19). --}}
<footer class="site-footer">
    <div class="container">
        <span>&copy; {{ date('Y') }} MovieApplication{{ ($area ?? null) ? ' · '.$area : '' }}</span>

        <nav class="footer-links" aria-label="{{ __('About this site') }}">
            <a href="{{ route('pages.about') }}">{{ __('About') }}</a>
            <a href="{{ route('pages.privacy') }}">{{ __('Privacy policy') }}</a>
            <a href="{{ route('pages.terms') }}">{{ __('Terms of use') }}</a>
        </nav>

        <span class="footer-tmdb">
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
</footer>
