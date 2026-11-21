{{-- Messages from adding or removing a watchlist movie (S3-01). --}}
@if(session('watchlist_status'))
    <div class="alert alert-success" role="status">{{ session('watchlist_status') }}</div>
@endif
@if(session('watchlist_error'))
    <div class="alert alert-error" role="alert">{{ session('watchlist_error') }}</div>
@endif