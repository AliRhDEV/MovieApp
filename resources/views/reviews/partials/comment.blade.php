{{-- One comment or reply (S4-01). Text is escaped, line breaks kept (BR-2). Replies are one level deep (BR-1). --}}
@php
    $viewerIsAdmin = (bool) auth()->user()?->isAdmin();
@endphp
<article class="comment{{ $comment->is_hidden ? ' is-hidden' : '' }}" id="comment-{{ $comment->id }}">
    <p class="comment-meta">
        <a href="{{ route('users.show', ['user' => $comment->user_id]) }}">{{ $comment->authorName() }}</a>
        <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time>
        @if($comment->edited_at)
            <span class="comment-edited">{{ __('edited') }}</span>
        @endif
        @if($comment->is_hidden && $viewerIsAdmin)
            <span class="chip">{{ __('Hidden') }}</span>
        @endif
    </p>

    @if($comment->is_hidden && ! $viewerIsAdmin)
        <p class="comment-body muted">{{ __('Comment hidden by a moderator') }}</p>
    @else
        <p class="comment-body">{!! nl2br(e($comment->body)) !!}</p>
    @endif

    <div class="comment-actions">
        @if(! $comment->isReply() && ! $comment->is_hidden)
            <details class="comment-toggle">
                <summary>{{ __('Reply') }}</summary>
                <form class="comment-form" method="POST" action="{{ route('comments.store', $review) }}">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                    <input type="hidden" name="comment_review" value="{{ $review->id }}">
                    <label class="sr-only" for="reply-{{ $comment->id }}">{{ __('Your reply') }}</label>
                    <textarea id="reply-{{ $comment->id }}" name="body" rows="1" maxlength="500" required></textarea>
                    <button class="btn btn-sm btn-primary" type="submit">{{ __('Post reply') }}</button>
                </form>
            </details>
        @endif

        @can('update', $comment)
            <details class="comment-toggle">
                <summary>{{ __('Edit') }}</summary>
                <form class="comment-form" method="POST" action="{{ route('comments.update', $comment) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="comment_review" value="{{ $review->id }}">
                    <label class="sr-only" for="edit-{{ $comment->id }}">{{ __('Edit your comment') }}</label>
                    <textarea id="edit-{{ $comment->id }}" name="body" rows="1" maxlength="500" required>{{ $comment->body }}</textarea>
                    <button class="btn btn-sm btn-primary" type="submit">{{ __('Save') }}</button>
                </form>
            </details>
        @endcan

        @can('delete', $comment)
            <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-confirm="{{ __('Delete this comment and its replies?') }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-ghost" type="submit">{{ __('Delete') }}</button>
            </form>
        @endcan

        @if($viewerIsAdmin)
            <form method="POST" action="{{ route($comment->is_hidden ? 'admin.comments.restore' : 'admin.comments.hide', $comment) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-sm btn-ghost" type="submit">{{ $comment->is_hidden ? __('Restore') : __('Hide') }}</button>
            </form>
        @endif
    </div>

    @if(! $comment->isReply() && $comment->relationLoaded('replies') && $comment->replies->isNotEmpty())
        <div class="comment-replies">
            @foreach($comment->replies as $reply)
                @include('reviews.partials.comment', ['comment' => $reply, 'review' => $review])
            @endforeach
        </div>
    @endif
</article>
