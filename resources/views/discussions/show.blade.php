@extends('layouts.app')

@section('title', $room->name)

@section('content')
    <a class="back-link" href="{{ $room->movie ? route('movies.show', $room->movie->tmdb_id).'#discussions' : route('discussions.index') }}">
        @include('partials.icon', ['name' => 'arrow-left']) {{ $room->movie?->title ?? 'General' }}
    </a>

    <header class="page-header">
        <div>
            <span class="eyebrow">@include('partials.icon', ['name' => 'message']) Discussion</span>
            <h1>{{ $room->name }}</h1>
            <p class="meta">
                <span class="badge {{ $room->is_public ? 'badge-public' : 'badge-private' }}">
                    @include('partials.icon', ['name' => $room->is_public ? 'globe' : 'lock'])
                    {{ $room->is_public ? 'Public' : 'Private' }}
                </span>
                <span>{{ $room->members_count }} {{ \Illuminate\Support\Str::plural('member', $room->members_count) }}</span>
                @if($room->creator)
                    <span>Started by {{ $room->creator->name }}</span>
                @endif
            </p>
        </div>

        <div class="actions">
            @if(! $isMember && $room->is_public && ! $room->closed_at)
                <form method="POST" action="{{ route('discussions.join', $room) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'plus']) Join room</button>
                </form>
            @endif
            @can('leave', $room)
                <form method="POST" action="{{ route('discussions.leave', $room) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-secondary" type="submit">Leave room</button>
                </form>
            @endcan
        </div>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if($room->closed_at)
        <div class="alert alert-info" role="status">This room was closed by a moderator.</div>
    @endif

    <section class="chat"
             data-discussion-room
             data-poll-url="{{ route('discussions.messages.index', $room) }}"
             data-delete-url="{{ route('discussions.messages.destroy', [$room, '__ID__']) }}"
             data-last-id="{{ $messages->last()?->id ?? 0 }}"
             data-polling="{{ $isLatestPage ? 'on' : 'off' }}">

        @if($hasOlder)
            <p class="chat-older">
                <a class="btn btn-secondary btn-sm" href="{{ route('discussions.show', [$room, 'before' => $messages->first()->id]) }}">Load older</a>
            </p>
        @endif
        @unless($isLatestPage)
            <p class="chat-older"><a href="{{ route('discussions.show', $room) }}">Jump to the newest messages</a></p>
        @endunless

        <ol class="chat-list" data-message-list>
            @foreach($messages as $message)
                @include('discussions.partials.message', ['message' => $message, 'room' => $room])
            @endforeach
        </ol>

        @if($messages->isEmpty())
            <p class="empty-state" data-empty-note>No messages yet. Say hello!</p>
        @endif

        {{-- Screen readers hear new messages here (UI-3). --}}
        <p class="sr-only" aria-live="polite" data-live-region></p>

        @if($canPost)
            <form class="chat-form card" method="POST" action="{{ route('discussions.messages.store', $room) }}" data-message-form>
                @csrf
                <label for="chat-body" class="sr-only">Your message</label>
                <textarea id="chat-body" name="body" rows="3" maxlength="1000" required
                          placeholder="Write a message… (Enter to send, Shift+Enter for a new line)">{{ old('body') }}</textarea>
                @error('body')<p class="field-error">{{ $message }}</p>@enderror
                <p class="field-error" data-form-error hidden></p>
                <div class="chat-form-footer">
                    <span class="muted text-sm" data-counter>0 / 1000</span>
                    <button class="btn btn-primary" type="submit">Send</button>
                </div>
            </form>
        @elseif(! $room->closed_at && ! $isMember)
            <p class="muted">
                @if($room->is_public)
                    You are reading this room. Join it to post messages.
                @endif
            </p>
        @endif
    </section>

    @if($candidates->isNotEmpty())
        <section class="card" style="margin-top:24px;">
            <h2 style="margin-top:0; font-size:18px;">Add members</h2>
            <p class="muted text-sm">You can add members you follow or who follow you.</p>
            <form method="POST" action="{{ route('discussions.members.store', $room) }}">
                @csrf
                <div class="chips" style="margin-bottom:12px;">
                    @foreach($candidates as $candidate)
                        <label class="checkbox">
                            <input type="checkbox" name="user_ids[]" value="{{ $candidate->id }}"> {{ $candidate->name }}
                        </label>
                    @endforeach
                </div>
                @error('user_ids')<p class="field-error">{{ $message }}</p>@enderror
                <button class="btn btn-secondary" type="submit">Add selected members</button>
            </form>
        </section>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/discussions.js') }}" defer></script>
@endpush
