{{-- Comments under a review (S4-01 FR-4): the given comments with their replies, a link to all of them,
     and the form. $comments: top-level comments with "replies" loaded. $total: all comments of the review. --}}
@php
    $shown = $comments->count() + $comments->sum(fn ($comment) => $comment->relationLoaded('replies') ? $comment->replies->count() : 0);
@endphp
<section class="comments" aria-label="{{ __('Comments') }}">
    @if($errors->comment->any() && (int) old('comment_review') === $review->id)
        <p class="field-error" role="alert">{{ $errors->comment->first() }}</p>
    @endif

    @foreach($comments as $comment)
        @include('reviews.partials.comment', ['comment' => $comment, 'review' => $review])
    @endforeach

    @if(($showAllLink ?? false) && $total > $shown)
        <a class="comments-all" href="{{ route('comments.index', $review) }}">{{ __('Show all comments (:count)', ['count' => $total]) }}</a>
    @endif

    <form class="comment-form" method="POST" action="{{ route('comments.store', $review) }}">
        @csrf
        <input type="hidden" name="comment_review" value="{{ $review->id }}">
        <label class="sr-only" for="comment-new-{{ $review->id }}">{{ __('Add a comment') }}</label>
        <textarea id="comment-new-{{ $review->id }}" name="body" rows="1" maxlength="500" required placeholder="{{ __('Add a comment') }}"></textarea>
        <button class="btn btn-sm btn-secondary" type="submit">{{ __('Post comment') }}</button>
    </form>
</section>
