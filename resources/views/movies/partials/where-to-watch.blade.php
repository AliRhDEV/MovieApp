{{-- Where to watch (S3-37): stream/rent/buy providers for $region, from TMDB's
     watch/providers data already folded into the movie details response (NFR-1). --}}
@php
    $regionName = $regions[$region] ?? $region;
    $hasAnyProvider = !empty($whereToWatch['stream']) || !empty($whereToWatch['rent']) || !empty($whereToWatch['buy']);
@endphp

<section class="card where-to-watch" aria-labelledby="where-to-watch">
    <h2 class="card-heading" id="where-to-watch">@include('partials.icon', ['name' => 'play']) {{ __('Where to watch') }}</h2>

    <form class="where-to-watch-region" method="GET" action="{{ route('movies.show', ['id' => $movie['id']]) }}">
        <label for="where-to-watch-region-select">{{ __('Country') }}</label>
        <select id="where-to-watch-region-select" name="region">
            @foreach($regions as $code => $name)
                <option value="{{ $code }}" @selected($code === $region)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">{{ __('Switch') }}</button>
    </form>

    @if(!$hasAnyProvider)
        <p class="muted">
            {{ __('Not available to stream in :region yet.', ['region' => $regionName]) }}
            <a href="#where-to-watch-region-select">{{ __('Choose another country') }}</a>.
        </p>
    @else
        @foreach(['stream' => __('Stream'), 'rent' => __('Rent'), 'buy' => __('Buy')] as $group => $label)
            @if(!empty($whereToWatch[$group]))
                <div class="where-to-watch-row">
                    <span class="where-to-watch-label muted text-sm">{{ $label }}</span>
                    <div class="chips provider-list">
                        @foreach($whereToWatch[$group] as $provider)
                            <a class="chip provider-chip"
                               href="{{ $whereToWatch['link'] ?? '#' }}"
                               target="_blank" rel="noopener">
                                @if(!empty($provider['logo_path']))
                                    <img class="provider-logo"
                                         src="https://image.tmdb.org/t/p/w92{{ $provider['logo_path'] }}"
                                         alt="" loading="lazy">
                                @endif
                                {{ $provider['provider_name'] ?? '' }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif

    <p class="attribution muted text-sm">
        {{ __('Streaming data by') }} <a href="https://www.justwatch.com/" target="_blank" rel="noopener">JustWatch</a>.
    </p>
</section>
