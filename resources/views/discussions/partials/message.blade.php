{{-- One chat bubble (S3-11). discussions.js builds the same markup for messages that arrive by polling. --}}
@php
    $isMine = (int) $message->user_id === auth()->id();
    $hiddenForMe = $message->is_hidden && ! auth()->user()->isAdmin();
@endphp
<li class="chat-message {{ $isMine ? 'is-mine' : '' }}" id="message-{{ $message->id }}" data-message-id="{{ $message->id }}">
    @unless($isMine)
        @if($message->user->avatar_path)
            <img class="avatar avatar-sm" src="{{ asset('storage/'.$message->user->avatar_path) }}" alt="">
        @else
            <span class="avatar avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($message->user->name, 0, 1)) }}</span>
        @endif
    @endunless

    <div class="chat-bubble">
        <p class="chat-meta">
            <a href="{{ route('users.show', $message->user_id) }}">{{ $isMine ? __('You') : $message->user->name }}</a>
            <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->diffForHumans() }}</time>
            @if($message->is_hidden && ! $hiddenForMe)
                <span class="badge badge-danger">{{ __('Hidden') }}</span>
            @endif
        </p>

        @if($hiddenForMe)
            <p class="chat-body muted"><em>{{ __('Message hidden by a moderator') }}</em></p>
        @else
            {{-- Plain text: e() escapes it, nl2br keeps the line breaks. --}}
            <p class="chat-body">{!! nl2br(e($message->body)) !!}</p>
        @endif

        @if($isMine)
            <form method="POST" action="{{ route('discussions.messages.destroy', [$room, $message]) }}" class="chat-delete">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost btn-sm" aria-label="{{ __('Delete your message') }}">
                    @include('partials.icon', ['name' => 'trash'])
                </button>
            </form>
        @endif
    </div>
</li>
