{{-- One movie night in a list (S3-02): a calendar tile for the date, then status, title and details. --}}
@php $cardStart = $night->starts_at->timezone(config('app.timezone')); @endphp
<article class="card card-link night-card">
    <span class="night-date" aria-hidden="true">
        <span class="night-date-month">{{ $cardStart->translatedFormat('M') }}</span>
        <strong>{{ $cardStart->format('j') }}</strong>
        <span class="night-date-day">{{ $cardStart->translatedFormat('D') }}</span>
    </span>
    <div class="night-card-body">
        <div class="meta">
            @include('movie-nights.partials.status', ['night' => $night])
            <span>
                @include('partials.icon', ['name' => 'calendar'])
                <time datetime="{{ $night->starts_at->toIso8601String() }}">
                    {{ $cardStart->translatedFormat('D j M Y, H:i') }}
                </time>
            </span>
        </div>
        <h3 class="card-title"><a href="{{ route('movie-nights.show', $night) }}">{{ $night->title }}</a></h3>
        <p class="muted text-sm" style="margin:0;">
            {{ __('Hosted by :name', ['name' => $night->host?->name ?? __('a former member')]) }}
            @if($night->location) · {{ $night->location }} @elseif($night->meeting_url) · {{ __('Online') }} @endif
            @if($night->selectedMovie) · {{ __('Watching :title', ['title' => $night->selectedMovie->title]) }} @endif
        </p>
        <p class="night-card-people text-sm">
            @include('partials.icon', ['name' => 'users'])
            {{ trans_choice(':count participant|:count participants', $night->participants_count) }}
        </p>
    </div>
</article>
