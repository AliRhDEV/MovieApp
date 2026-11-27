@props(['review', 'limit' => null, 'bodyClass' => 'prose'])

@php
    $displayBody = $limit ? \Illuminate\Support\Str::limit($review->body ?? '', $limit) : $review->body;
    $showDirectly = auth()->id() === $review->user_id || auth()->user()?->isAdmin();
@endphp

@if($review->has_spoilers && ! $showDirectly)
    <details class="spoiler-review">
        <summary aria-label="{{ __('Contains spoilers') }}">⚠ {{ __('This review contains spoilers — Show') }}</summary>
        @if($displayBody)
            <p class="{{ $bodyClass }}">{{ $displayBody }}</p>
        @endif
    </details>
@else
    @if($review->has_spoilers)
        <span class="badge badge-warning">⚠ {{ __('Spoilers') }}</span>
    @endif
    @if($displayBody)
        <p class="{{ $bodyClass }}">{{ $displayBody }}</p>
    @endif
@endif
