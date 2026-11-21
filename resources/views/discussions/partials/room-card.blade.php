{{-- One room in a list (S3-11): used on the Discussions page and on the movie page. --}}
<article class="card card-link room-card">
    <div class="meta">
        <span class="badge {{ $room->is_public ? 'badge-public' : 'badge-private' }}">
            @include('partials.icon', ['name' => $room->is_public ? 'globe' : 'lock'])
            {{ $room->is_public ? 'Public' : 'Private' }}
        </span>
        <span>{{ $room->members_count }} {{ \Illuminate\Support\Str::plural('member', $room->members_count) }}</span>
        <span>{{ $room->messages_count }} {{ \Illuminate\Support\Str::plural('message', $room->messages_count) }}</span>
        @if($room->closed_at)
            <span class="badge badge-danger">Closed</span>
        @endif
    </div>
    <h3 class="card-title"><a href="{{ route('discussions.show', $room) }}">{{ $room->name }}</a></h3>
    <p class="muted text-sm" style="margin:0;">
        @if($showMovie ?? false)
            {{ $room->movie?->title ?? 'General' }} ·
        @endif
        {{ $room->last_message_at ? 'Last message '.$room->last_message_at->diffForHumans() : 'No messages yet' }}
    </p>
</article>
