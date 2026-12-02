@forelse($reviews ?? [] as $review)
    <article class="review-card">
        <div class="review-head">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($review->user->name, 0, 1)) }}</span>
            <p class="review-meta">
                <a href="{{ route('users.show', $review->user) }}">{{ $review->user->name }}</a>
                <span class="stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}<span class="off">{{ str_repeat('★', max(0, 5 - (int) $review->rating)) }}</span></span>
                <span>{{ $review->rating }}/5</span>
                @if(isset(\App\Support\Sentiment::LABELS[$review->sentiment]))
                    {{-- The stored value stays English (S3-31 BR-2); only the label is translated. --}}
                    <span class="chip">{{ \App\Support\Sentiment::ICONS[$review->sentiment] }} {{ __(\App\Support\Sentiment::LABELS[$review->sentiment]) }}</span>
                @endif
                <span class="dot"></span>
                <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->translatedFormat('M j, Y') }}</time>
            </p>
        </div>
        <x-review-body :review="$review" body-class="review-body" />
        <div class="helpful-action">
            <span>{{ __(':count helpful', ['count' => $review->likes_count]) }}</span>
            <span>{{ __('Comments: :count', ['count' => $review->comments_count]) }}</span>
            @if($review->user_id !== auth()->id())
                <form action="{{ route($review->liked_by_me ? 'reviews.unlike' : 'reviews.like', $review) }}" method="POST">
                    @csrf
                    @if($review->liked_by_me)
                        @method('DELETE')
                    @endif
                    <input type="hidden" name="sort" value="{{ $reviewSort }}">
                    <button class="btn btn-sm {{ $review->liked_by_me ? 'btn-secondary' : 'btn-ghost' }}" type="submit">
                        @include('partials.icon', ['name' => 'thumbs-up'])
                        {{ $review->liked_by_me ? __('Unlike') : __('Mark helpful') }}
                    </button>
                </form>
            @endif
        </div>
        @include('reviews.partials.comments', [
            'review' => $review,
            'comments' => $review->relationLoaded('previewComments') ? $review->previewComments : collect(),
            'total' => (int) $review->comments_count,
            'showAllLink' => true,
        ])
    </article>
@empty
    <div class="empty-state">
        <span class="empty-icon">@include('partials.icon', ['name' => 'message'])</span>
        <p>{{ __('No reviews yet.') }}</p>
    </div>
@endforelse

@if($reviews)
    {{ $reviews->links('partials.simple-pager') }}
@endif
