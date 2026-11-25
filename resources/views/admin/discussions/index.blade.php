@extends('layouts.admin')

@section('title', 'Moderate discussions')

@section('content')
    <header class="page-header">
        <h1>Moderate discussions</h1>
    </header>

    <form class="toolbar" method="GET" action="{{ route('admin.discussions.index') }}">
        <label for="discussion-search">Search by room, movie or creator</label>
        <input id="discussion-search" type="search" name="q" value="{{ $search }}" maxlength="255">

        <label for="discussion-visibility">Visibility</label>
        <select id="discussion-visibility" name="visibility">
            @foreach (['all' => 'All', 'public' => 'Public', 'private' => 'Private'] as $key => $label)
                <option value="{{ $key }}" @selected($visibility === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <input type="hidden" name="status" value="{{ $status }}">
        <button class="btn btn-primary" type="submit">Apply filters</button>
    </form>

    <nav class="tabs status-tabs" aria-label="Discussion status">
        @foreach (['all' => 'All', 'open' => 'Open', 'closed' => 'Closed'] as $key => $label)
            <a
                href="{{ route('admin.discussions.index', ['status' => $key, 'visibility' => $visibility, 'q' => $search]) }}"
                @if ($status === $key) aria-current="page" @endif
            >
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Room</th>
                    <th scope="col">Movie</th>
                    <th scope="col">Visibility</th>
                    <th scope="col">Creator</th>
                    <th scope="col">Members</th>
                    <th scope="col">Messages</th>
                    <th scope="col">Hidden messages</th>
                    <th scope="col">Status</th>
                    <th scope="col">Last activity</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td><a href="{{ route('admin.discussions.show', $room) }}">{{ $room->name }}</a></td>
                        <td>{{ $room->movie?->title ?? 'General' }}</td>
                        <td>{{ $room->is_public ? 'Public' : 'Private' }}</td>
                        <td>{{ $room->creator?->name ?? 'Removed member' }}</td>
                        <td>{{ $room->members_count }}</td>
                        <td>{{ $room->messages_count }}</td>
                        <td>{{ $room->hidden_messages_count }}</td>
                        <td>
                            @if ($room->closed_at)
                                <span class="badge badge-danger">
                                    Closed by {{ $room->closer?->name ?? 'a removed admin' }}
                                    on {{ $room->closed_at->format('M j, Y') }}
                                </span>
                            @else
                                <span class="badge badge-success">Open</span>
                            @endif
                        </td>
                        <td>{{ ($room->last_message_at ?? $room->created_at)?->format('M j, Y H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">No discussions match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rooms->links() }}
@endsection
