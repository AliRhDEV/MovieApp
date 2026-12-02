@props(['message' => null])

{{-- Calm notice for pages that cannot reach TMDB (S4-18 FR-1, FR-5). --}}
<div {{ $attributes->class(['empty-state', 'tmdb-unavailable']) }} role="alert">
    <span class="empty-icon">@include('partials.icon', ['name' => 'film'])</span>
    <p class="empty-title">{{ $message ?? __('Movie data is temporarily unavailable. Please try again later.') }}</p>
    <p>{{ __('This is usually temporary. The rest of the site still works.') }}</p>
    <a class="btn btn-primary empty-action" href="{{ request()->fullUrl() }}">{{ __('Try again') }}</a>
</div>
