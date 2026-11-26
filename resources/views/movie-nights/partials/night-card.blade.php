{{-- One movie night in a list (S3-02). --}}
<article class="card card-link night-card">
    <div class="meta">
        @include('movie-nights.partials.status', ['night' => $night])
        <span>
            @include('partials.icon', ['name' => 'calendar'])
            <time datetime="{{ $night->starts_at->toIso8601String() }}">
                {{ $night->starts_at->timezone(config('app.timezone'))->translatedFormat('D j M Y, H:i') }}
            </time>
        </span>
        <span>{{ trans_choice(':count participant|:count participants', $night->participants_count) }}</span>
    </div>
    <h3 class="card-title"><a href="{{ route('movie-nights.show', $night) }}">{{ $night->title }}</a></h3>
    <p class="muted text-sm" style="margin:0;">
        {{ __('Hosted by :name', ['name' => $night->host?->name ?? __('a former member')]) }}
        @if($night->location) · {{ $night->location }} @elseif($night->meeting_url) · {{ __('Online') }} @endif
        @if($night->selectedMovie) · {{ __('Watching :title', ['title' => $night->selectedMovie->title]) }} @endif
    </p>
</article>
