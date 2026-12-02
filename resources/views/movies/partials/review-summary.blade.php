{{-- «What members say» (S4-21 FR-6, FR-11, UI-2). Hidden when there is no summary. --}}
@if ($reviewSummary ?? null)
    <section class="card review-summary ai-card" data-feature="review-summary" aria-labelledby="review-summary-title">
        <h3 id="review-summary-title" class="ai-card-title">
            @include('partials.icon', ['name' => 'sparkles'])
            {{ __('What members say') }}
            <span class="badge badge-accent">{{ __('AI') }}</span>
        </h3>
        <p dir="auto">{{ $reviewSummary->summary }}</p>

        @if ($reviewSummary->liked || $reviewSummary->disliked)
            <div class="summary-points">
                @if ($reviewSummary->liked)
                    <div class="is-liked">
                        <h3>{{ __('Liked') }}</h3>
                        <ul>
                            @foreach ($reviewSummary->liked as $point)
                                <li dir="auto">{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($reviewSummary->disliked)
                    <div class="is-disliked">
                        <h3>{{ __('Disliked') }}</h3>
                        <ul>
                            @foreach ($reviewSummary->disliked as $point)
                                <li dir="auto">{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        <p class="hint">
            {{ trans_choice('Based on :count review.|Based on :count reviews.', $reviewSummary->review_count) }}
            {{ __('AI-generated, based on TMDB data and member reviews.') }}
        </p>
    </section>
@endif
