{{-- Messages from favouriting or unfavouriting a person (S3-16). --}}
@if(session('favorite_status'))
    <div class="alert alert-success" role="status">{{ session('favorite_status') }}</div>
@endif
@if(session('favorite_error'))
    <div class="alert alert-error" role="alert">{{ session('favorite_error') }}</div>
@endif
