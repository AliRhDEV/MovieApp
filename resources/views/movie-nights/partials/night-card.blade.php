{{-- One movie night in a list (S3-02). --}}
<article class="card card-link night-card">
    <div class="meta">
        @include('movie-nights.partials.status', ['night' => $night])
        <span>
            @include('partials.icon', ['name' => 'calendar'])
            <time datetime="{{ $night->starts_at->toIso8601String() }}">
                {{ $night->starts_at->timezone(config('app.timezone'))->format('D j M Y, H:i') }}
            </time>
        </span>
        <span>{{ $night->participants_count }} {{ \Illuminate\Support\Str::plural('participant', $night->participants_count) }}</span>
    </div>
    <h3 class="card-title"><a href="{{ route('movie-nights.show', $night) }}">{{ $night->title }}</a></h3>
    <p class="muted text-sm" style="margin:0;">
        Hosted by {{ $night->host?->name ?? 'a former member' }}
        @if($night->location) · {{ $night->location }} @elseif($night->meeting_url) · Online @endif
        @if($night->selectedMovie) · Watching {{ $night->selectedMovie->title }} @endif
    </p>
</article>
