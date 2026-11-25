@extends('layouts.admin')

@section('title', 'Moderate discussion')

@section('content')
    <header class="page-header">
        <div>
            <a href="{{ route('admin.discussions.index') }}">Back to discussions</a>
            <h1>{{ $room->name }}</h1>
            <p class="page-subtitle">
                {{ $room->movie?->title ?? 'General' }} · {{ $room->is_public ? 'Public' : 'Private' }}
            </p>

            @if ($room->closed_at)
                <span class="badge badge-danger">
                    Closed by {{ $room->closer?->name ?? 'a removed admin' }}
                    on {{ $room->closed_at->format('M j, Y') }}
                </span>
            @else
                <span class="badge badge-success">Open</span>
            @endif
        </div>

        <form method="POST" action="{{ route($room->closed_at ? 'admin.discussions.reopen' : 'admin.discussions.close', $room) }}">
            @csrf
            @method('PATCH')
            <button class="btn {{ $room->closed_at ? 'btn-secondary' : 'btn-danger' }}" type="submit">
                {{ $room->closed_at ? 'Reopen room' : 'Close room' }}
            </button>
        </form>
    </header>

    <form class="toolbar" method="GET" action="{{ route('admin.discussions.show', $room) }}">
        <label for="message-search">Search by message text or author</label>
        <input id="message-search" type="search" name="q" value="{{ $search }}" maxlength="255">
        <button class="btn btn-primary" type="submit">Search</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Message</th>
                    <th scope="col">Author</th>
                    <th scope="col">Posted</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            @if (\Illuminate\Support\Str::length($message->body) > 300)
                                <p class="review-text">{{ \Illuminate\Support\Str::limit($message->body, 300, '') }}…</p>
                                <details>
                                    <summary>Show all</summary>
                                    <p class="review-text">{{ $message->body }}</p>
                                </details>
                            @else
                                <p class="review-text">{{ $message->body }}</p>
                            @endif
                        </td>
                        <td>{{ $message->user?->name ?? 'Removed member' }}</td>
                        <td>{{ $message->created_at->format('M j, Y H:i') }}</td>
                        <td>
                            <span class="badge {{ $message->is_hidden ? 'badge-danger' : 'badge-success' }}">
                                {{ $message->is_hidden ? 'Hidden' : 'Visible' }}
                            </span>

                            @if ($message->hidden_at)
                                <p class="moderation-note">
                                    {{ $message->is_hidden ? 'Hidden' : 'Restored' }}
                                    by {{ $message->hider?->name ?? 'a removed admin' }}
                                    on {{ $message->hidden_at->format('M j, Y H:i') }}
                                </p>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route($message->is_hidden ? 'admin.discussions.messages.restore' : 'admin.discussions.messages.hide', $message) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn {{ $message->is_hidden ? 'btn-secondary' : 'btn-danger' }}" type="submit">
                                    {{ $message->is_hidden ? 'Restore' : 'Hide' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No messages match your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $messages->links() }}
@endsection
