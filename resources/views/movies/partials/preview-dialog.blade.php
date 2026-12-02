{{-- Quick preview of a movie tile. Include once on any page that shows movie cards: every card's
     info button opens it, and movies.js copies that card's title, year, rating, overview and image in. --}}
<dialog class="ui-dialog movie-preview" id="movie-preview" aria-labelledby="movie-preview-title">
    <button class="dialog-close" type="button" data-dialog-close aria-label="{{ __('Close') }}">
        @include('partials.icon', ['name' => 'x'])
    </button>
    <div class="preview-hero">
        <img class="preview-art" data-preview-image alt="" hidden>
        <div class="preview-hero-text">
            <h2 id="movie-preview-title" data-preview-title></h2>
            <div class="art-actions">
                <a class="btn btn-light" href="{{ route('movies.index') }}" data-preview-link>
                    @include('partials.icon', ['name' => 'film']) {{ __('Open movie') }}
                </a>
            </div>
        </div>
    </div>
    <div class="preview-body">
        <p class="preview-meta">
            <span data-preview-year></span>
            <span class="preview-score">@include('partials.icon', ['name' => 'star']) <span data-preview-rating></span><span class="faint">/10</span></span>
        </p>
        <p class="preview-overview" data-preview-overview></p>
    </div>
</dialog>

@include('movies.partials.movies-script')
