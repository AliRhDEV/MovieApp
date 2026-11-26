{{-- "Add to calendar" for an upcoming release (S3-19 FR-5, FR-8). Expects $tmdbId. --}}
<a class="btn btn-secondary btn-sm" href="{{ route('movies.calendar.ics', $tmdbId) }}">
    @include('partials.icon', ['name' => 'calendar']) {{ __('Add to calendar') }}
</a>
