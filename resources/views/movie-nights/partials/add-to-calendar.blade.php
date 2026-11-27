{{-- "Add to calendar" menu on the movie night page (S3-19 UI-1): .ics download or Google Calendar. --}}
@push('styles')
<style>
.add-to-calendar { position: relative; display: inline-block; }
.add-to-calendar > summary { list-style: none; }
.add-to-calendar > summary::-webkit-details-marker { display: none; }
.add-to-calendar .menu-panel { position: absolute; inset-inline-start: 0; top: calc(100% + 8px); width: 230px; z-index: 20; }
</style>
@endpush

<details class="add-to-calendar">
    <summary class="btn btn-secondary">
        @include('partials.icon', ['name' => 'calendar']) {{ __('Add to calendar') }}
    </summary>
    <div class="menu-panel">
        <a class="menu-item" href="{{ route('movie-nights.calendar.ics', $night) }}">
            @include('partials.icon', ['name' => 'calendar']) {{ __('Download .ics (Apple, Outlook)') }}
        </a>
        <a class="menu-item" href="{{ route('movie-nights.calendar.google', $night) }}" target="_blank" rel="noopener noreferrer">
            @include('partials.icon', ['name' => 'google']) Google Calendar
        </a>
    </div>
</details>
