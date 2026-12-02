@extends('layouts.admin')

@section('title', __('Moderate discussions'))

@section('content')
    <header class="page-header">
        <h1>{{ __('Moderate discussions') }}</h1>
    </header>

    <form class="toolbar admin-toolbar" method="GET" action="{{ route('admin.discussions.index') }}">
        <label for="discussion-search">{{ __('Search by room, movie or creator') }}</label>
        <input id="discussion-search" type="search" name="q" value="{{ $search }}" maxlength="255">

        <label for="discussion-visibility">{{ __('Visibility') }}</label>
        <select id="discussion-visibility" name="visibility">
            @foreach (['all' => __('All'), 'public' => __('Public'), 'private' => __('Private')] as $key => $label)
                <option value="{{ $key }}" @selected($visibility === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <input type="hidden" name="status" value="{{ $status }}">
        <button class="btn btn-primary" type="submit">{{ __('Apply filters') }}</button>
    </form>

    <nav class="tabs status-tabs" aria-label="{{ __('Discussion status') }}">
        @foreach (['all' => __('All'), 'open' => __('Open'), 'closed' => __('Closed')] as $key => $label)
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
                    <th scope="col">{{ __('Room') }}</th>
                    <th scope="col">{{ __('Movie') }}</th>
                    <th scope="col">{{ __('Visibility') }}</th>
                    <th scope="col">{{ __('Creator') }}</th>
                    <th scope="col">{{ __('Members') }}</th>
                    <th scope="col">{{ __('Messages') }}</th>
                    <th scope="col">{{ __('Hidden messages') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Last activity') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td><a href="{{ route('admin.discussions.show', $room) }}">{{ $room->name }}</a></td>
                        <td>{{ $room->movie?->title ?? __('General') }}</td>
                        <td>{{ $room->is_public ? __('Public') : __('Private') }}</td>
                        <td>{{ $room->creator?->name ?? __('Removed member') }}</td>
                        <td>{{ $room->members_count }}</td>
                        <td>{{ $room->messages_count }}</td>
                        <td>{{ $room->hidden_messages_count }}</td>
                        <td>
                            @if ($room->closed_at)
                                <span class="badge badge-danger">
                                    {{ __('Closed by :name on :date', ['name' => $room->closer?->name ?? __('a removed admin'), 'date' => $room->closed_at->translatedFormat('M j, Y')]) }}
                                </span>
                            @else
                                <span class="badge badge-success">{{ __('Open') }}</span>
                            @endif
                        </td>
                        <td class="cell-nowrap">{{ ($room->last_message_at ?? $room->created_at)?->translatedFormat('M j, Y H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="9">
                            <x-empty-state icon="search" :title="__('No discussions match these filters.')"
                                :action="['label' => __('Clear filters'), 'url' => route('admin.discussions.index')]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $rooms])
@endsection
