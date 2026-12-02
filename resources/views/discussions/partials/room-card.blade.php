{{-- One room in a list (S3-11): used on the Discussions page and on the movie page. --}}
<article class="card card-link room-card {{ $room->closed_at ? 'is-closed' : '' }}">
    <span class="room-card-icon" aria-hidden="true">@include('partials.icon', ['name' => $room->is_public ? 'message' : 'lock'])</span>
    <div class="room-card-body">
        <h3 class="card-title"><a href="{{ route('discussions.show', $room) }}">{{ $room->name }}</a></h3>
        <div class="meta">
            <span class="badge {{ $room->is_public ? 'badge-public' : 'badge-private' }}">
                @include('partials.icon', ['name' => $room->is_public ? 'globe' : 'lock'])
                {{ $room->is_public ? __('Public') : __('Private') }}
            </span>
            <span>{{ trans_choice(':count member|:count members', $room->members_count) }}</span>
            <span>{{ trans_choice(':count message|:count messages', $room->messages_count) }}</span>
            @if($room->closed_at)
                <span class="badge badge-danger">{{ __('Closed') }}</span>
            @endif
        </div>
        <p class="muted text-sm" style="margin:0;">
            @if($showMovie ?? false)
                <span class="room-card-movie">@include('partials.icon', ['name' => 'film']) {{ $room->movie?->title ?? __('General') }}</span> ·
            @endif
            {{ $room->last_message_at ? __('Last message :time', ['time' => $room->last_message_at->diffForHumans()]) : __('No messages yet') }}
        </p>
    </div>
</article>
