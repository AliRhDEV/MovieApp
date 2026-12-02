{{-- Loads movies.js once per page (preview dialog, trailer player, list dialog). --}}
@once
    @push('scripts')
        <script src="{{ asset('js/movies.js') }}" defer></script>
    @endpush
@endonce
