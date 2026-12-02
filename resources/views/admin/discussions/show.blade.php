@extends('layouts.admin')

@section('title', __('Moderate discussion'))

@section('content')
    <header class="page-header">
        <div>
            <a class="back-link" href="{{ route('admin.discussions.index') }}">
                <span class="dir-arrow">@include('partials.icon', ['name' => 'arrow-left'])</span> {{ __('Back to discussions') }}
            </a>
            <h1>{{ $room->name }}</h1>
            <p class="page-subtitle">
                {{ $room->movie?->title ?? __('General') }} · {{ $room->is_public ? __('Public') : __('Private') }}
            </p>

            @if ($room->closed_at)
                <span class="badge badge-danger room-status">
                    {{ __('Closed by :name on :date', ['name' => $room->closer?->name ?? __('a removed admin'), 'date' => $room->closed_at->translatedFormat('M j, Y')]) }}
                </span>
            @else
                <span class="badge badge-success room-status">{{ __('Open') }}</span>
            @endif
        </div>

        <form method="POST" action="{{ route($room->closed_at ? 'admin.discussions.reopen' : 'admin.discussions.close', $room) }}">
            @csrf
            @method('PATCH')
            <button class="btn {{ $room->closed_at ? 'btn-secondary' : 'btn-danger' }}" type="submit">
                {{ $room->closed_at ? __('Reopen room') : __('Close room') }}
            </button>
        </form>
    </header>

    <form class="toolbar admin-toolbar" method="GET" action="{{ route('admin.discussions.show', $room) }}">
        <label for="message-search">{{ __('Search by message text or author') }}</label>
        <input id="message-search" type="search" name="q" value="{{ $search }}" maxlength="255">
        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Message') }}</th>
                    <th scope="col">{{ __('Author') }}</th>
                    <th scope="col">{{ __('Posted') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            @if (\Illuminate\Support\Str::length($message->body) > 300)
                                <p class="review-text">{{ \Illuminate\Support\Str::limit($message->body, 300, '') }}…</p>
                                <details>
                                    <summary>{{ __('Show all') }}</summary>
                                    <p class="review-text">{{ $message->body }}</p>
                                </details>
                            @else
                                <p class="review-text">{{ $message->body }}</p>
                            @endif
                        </td>
                        <td>{{ $message->user?->name ?? __('Removed member') }}</td>
                        <td class="cell-nowrap">{{ $message->created_at->translatedFormat('M j, Y H:i') }}</td>
                        <td>
                            <span class="badge {{ $message->is_hidden ? 'badge-danger' : 'badge-success' }}">
                                {{ $message->is_hidden ? __('Hidden') : __('Visible') }}
                            </span>

                            @if ($message->hidden_at)
                                <p class="moderation-note">
                                    @php
                                        $moderation = [
                                            'name' => $message->hider?->name ?? __('a removed admin'),
                                            'date' => $message->hidden_at->translatedFormat('M j, Y H:i'),
                                        ];
                                    @endphp
                                    {{ $message->is_hidden ? __('Hidden by :name on :date', $moderation) : __('Restored by :name on :date', $moderation) }}
                                </p>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route($message->is_hidden ? 'admin.discussions.messages.restore' : 'admin.discussions.messages.hide', $message) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $message->is_hidden ? 'btn-secondary' : 'btn-danger' }}" type="submit">
                                    {{ $message->is_hidden ? __('Restore') : __('Hide') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="5">
                            <x-empty-state icon="search" :title="__('No messages match your search.')"
                                :action="['label' => __('Clear filters'), 'url' => url()->current()]" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.simple-pager', ['paginator' => $messages])
@endsection
